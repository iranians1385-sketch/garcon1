<?php

namespace App\Console\Commands;

use App\Models\MobileAlertOutbox;
use App\Services\MobileAlertRealtimeService;
use App\Services\MobileRealtimeTokenService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lightweight WebSocket hub for mobile foreground-service alerts.
 * Runs outside php-fpm under supervisor.
 */
class MobileWsHubCommand extends Command
{
    protected $signature = 'mobile:ws-hub';

    protected $description = 'Serve the mobile alert WebSocket hub (no Firebase)';

    /** @var resource|null */
    private $server;

    /** @var array<int, array{socket:resource,user_id:?int,buffer:string,handshake:bool,last_pong:int,last_ping:int}> */
    private array $clients = [];

    private int $cursor = 0;

    private int $lastPruneAt = 0;

    /** Mobile links idle behind carrier NAT; drop only after a long silence. */
    private const IDLE_TIMEOUT_SECONDS = 150;

    /** Replayed on connect so a hub restart or a short outage does not lose alerts. */
    private const REPLAY_WINDOW_SECONDS = 300;

    private const REPLAY_LIMIT = 20;

    public function handle(MobileRealtimeTokenService $tokens, MobileAlertRealtimeService $alerts): int
    {
        $host = (string) config('services.mobile_realtime.host', '127.0.0.1');
        $port = (int) config('services.mobile_realtime.port', 8091);
        $pollMs = max(250, (int) config('services.mobile_realtime.poll_ms', 1000));

        $this->cursor = (int) (MobileAlertOutbox::query()->max('id') ?? 0);
        $this->lastPruneAt = time();

        $this->server = @stream_socket_server("tcp://{$host}:{$port}", $errno, $errstr);
        if (!$this->server) {
            $this->error("Unable to bind {$host}:{$port} — {$errstr} ({$errno})");
            return self::FAILURE;
        }

        stream_set_blocking($this->server, false);
        $this->info("Mobile WS hub listening on {$host}:{$port} (cursor={$this->cursor})");
        Log::channel('single')->info('[mobile-ws] hub started', compact('host', 'port'));

        while (true) {
            $read = [$this->server];
            foreach ($this->clients as $client) {
                $read[] = $client['socket'];
            }

            $write = null;
            $except = null;
            @stream_select($read, $write, $except, 0, $pollMs * 1000);

            if (in_array($this->server, $read, true)) {
                $this->acceptClient();
            }

            foreach ($this->clients as $id => $client) {
                if (!in_array($client['socket'], $read, true)) {
                    continue;
                }
                $this->readClient($id, $tokens);
            }

            try {
                $this->dispatchOutbox();
                $this->maybePrune($alerts);
            } catch (\Throwable $e) {
                // A dropped DB connection must not take the socket layer down with it.
                Log::warning('[mobile-ws] poll failed', ['error' => $e->getMessage()]);
                $this->reconnectDatabase();
            }

            $this->heartbeat();
        }
    }

    private function acceptClient(): void
    {
        $socket = @stream_socket_accept($this->server, 0);
        if (!$socket) {
            return;
        }

        stream_set_blocking($socket, false);
        $id = (int) $socket;
        $this->clients[$id] = [
            'socket' => $socket,
            'user_id' => null,
            'buffer' => '',
            'handshake' => false,
            'last_pong' => time(),
            'last_ping' => 0,
        ];
    }

    private function readClient(int $id, MobileRealtimeTokenService $tokens): void
    {
        if (!isset($this->clients[$id])) {
            return;
        }

        $socket = $this->clients[$id]['socket'];
        $chunk = @fread($socket, 8192);
        if ($chunk === false || $chunk === '') {
            if (feof($socket)) {
                $this->dropClient($id);
            }
            return;
        }

        $this->clients[$id]['buffer'] .= $chunk;
        $this->clients[$id]['last_pong'] = time();

        if (!$this->clients[$id]['handshake']) {
            if (!str_contains($this->clients[$id]['buffer'], "\r\n\r\n")) {
                return;
            }

            $request = $this->clients[$id]['buffer'];
            $this->clients[$id]['buffer'] = '';
            if (!$this->completeHandshake($id, $request, $tokens)) {
                $this->dropClient($id);
            }
            return;
        }

        $frames = $this->consumeFrames($id);
        foreach ($frames as $frame) {
            if ($frame['opcode'] === 0x8) {
                $this->dropClient($id);
                return;
            }
            if ($frame['opcode'] === 0x9) {
                $this->sendFrame($this->clients[$id]['socket'], $frame['payload'], 0xA);
                $this->clients[$id]['last_pong'] = time();
                continue;
            }
            if ($frame['opcode'] === 0xA) {
                $this->clients[$id]['last_pong'] = time();
            }
        }
    }

    private function completeHandshake(int $id, string $request, MobileRealtimeTokenService $tokens): bool
    {
        if (!preg_match('/^GET\s+(\S+)/', $request, $m)) {
            return false;
        }

        $path = $m[1];
        $parts = parse_url($path);
        parse_str($parts['query'] ?? '', $query);
        $token = $query['token'] ?? null;
        $userId = $tokens->userIdFromToken(is_string($token) ? $token : null);
        if (!$userId) {
            @fwrite($this->clients[$id]['socket'], "HTTP/1.1 401 Unauthorized\r\nConnection: close\r\n\r\n");
            return false;
        }

        if (!preg_match('/Sec-WebSocket-Key:\s*(\S+)/i', $request, $keyMatch)) {
            return false;
        }

        $accept = base64_encode(sha1($keyMatch[1] . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
        $response = "HTTP/1.1 101 Switching Protocols\r\n"
            . "Upgrade: websocket\r\n"
            . "Connection: Upgrade\r\n"
            . "Sec-WebSocket-Accept: {$accept}\r\n\r\n";

        @fwrite($this->clients[$id]['socket'], $response);
        $this->clients[$id]['handshake'] = true;
        $this->clients[$id]['user_id'] = $userId;
        $this->clients[$id]['last_pong'] = time();

        $this->sendJson($this->clients[$id]['socket'], [
            'type' => 'hello',
            'user_id' => $userId,
            'cursor' => $this->cursor,
        ]);

        Log::channel('single')->info('[mobile-ws] client connected', [
            'user_id' => $userId,
            'clients' => count($this->clients),
        ]);

        $this->replayRecent($id, $userId);

        return true;
    }

    /**
     * Sends the last few minutes of alerts to a freshly connected device; the app
     * de-duplicates by outbox id, so a reconnect never loses or repeats an alert.
     */
    private function replayRecent(int $id, int $userId): void
    {
        try {
            $rows = MobileAlertOutbox::query()
                ->where('user_id', $userId)
                ->where('created_at', '>=', now()->subSeconds(self::REPLAY_WINDOW_SECONDS))
                ->orderByDesc('id')
                ->limit(self::REPLAY_LIMIT)
                ->get()
                ->reverse();
        } catch (\Throwable $e) {
            Log::warning('[mobile-ws] replay failed', ['error' => $e->getMessage()]);
            return;
        }

        foreach ($rows as $row) {
            if (!isset($this->clients[$id])) {
                return;
            }
            $this->sendJson($this->clients[$id]['socket'], $this->messageFor($row));
        }
    }

    private function dispatchOutbox(): void
    {
        $rows = MobileAlertOutbox::query()
            ->where('id', '>', $this->cursor)
            ->orderBy('id')
            ->limit(200)
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        foreach ($rows as $row) {
            $this->cursor = max($this->cursor, (int) $row->id);
            $message = $this->messageFor($row);

            foreach ($this->clients as $client) {
                if (!$client['handshake'] || (int) $client['user_id'] !== (int) $row->user_id) {
                    continue;
                }
                $this->sendJson($client['socket'], $message);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function messageFor(MobileAlertOutbox $row): array
    {
        $payload = is_array($row->payload) ? $row->payload : [];

        return [
            'id' => (int) $row->id,
            'type' => $row->type,
            'title' => $row->title,
            'body' => $row->body,
            'payload' => array_merge($payload, [
                'title' => $row->title,
                'body' => $row->body,
                'type' => $row->type,
            ]),
            'created_at' => optional($row->created_at)->toIso8601String(),
        ];
    }

    private function reconnectDatabase(): void
    {
        try {
            DB::reconnect();
        } catch (\Throwable $e) {
            Log::warning('[mobile-ws] db reconnect failed', ['error' => $e->getMessage()]);
        }
    }

    private function maybePrune(MobileAlertRealtimeService $alerts): void
    {
        if (time() - $this->lastPruneAt < 3600) {
            return;
        }

        $this->lastPruneAt = time();
        $keepDays = (int) config('services.mobile_realtime.keep_days', 7);
        try {
            $alerts->prune($keepDays);
        } catch (\Throwable $e) {
            Log::warning('[mobile-ws] prune failed', ['error' => $e->getMessage()]);
        }
    }

    private function heartbeat(): void
    {
        $now = time();
        foreach ($this->clients as $id => $client) {
            if (!$client['handshake']) {
                continue;
            }
            if ($now - $client['last_pong'] > self::IDLE_TIMEOUT_SECONDS) {
                $this->dropClient($id);
                continue;
            }
            if ($now - $client['last_ping'] >= 25) {
                $this->sendFrame($client['socket'], 'ping', 0x9);
                $this->clients[$id]['last_ping'] = $now;
            }
        }
    }

    private function dropClient(int $id): void
    {
        if (!isset($this->clients[$id])) {
            return;
        }

        $userId = $this->clients[$id]['user_id'];
        @fclose($this->clients[$id]['socket']);
        unset($this->clients[$id]);

        if ($userId !== null) {
            Log::channel('single')->info('[mobile-ws] client dropped', [
                'user_id' => $userId,
                'clients' => count($this->clients),
            ]);
        }
    }

    private function sendJson($socket, array $data): void
    {
        $this->sendFrame($socket, json_encode($data, JSON_UNESCAPED_UNICODE), 0x1);
    }

    private function sendFrame($socket, string $payload, int $opcode): void
    {
        $len = strlen($payload);
        $header = chr(0x80 | ($opcode & 0x0F));
        if ($len < 126) {
            $header .= chr($len);
        } elseif ($len < 65536) {
            $header .= chr(126) . pack('n', $len);
        } else {
            $header .= chr(127) . pack('J', $len);
        }
        @fwrite($socket, $header . $payload);
    }

    /**
     * @return array<int, array{opcode:int,payload:string}>
     */
    private function consumeFrames(int $id): array
    {
        $frames = [];
        $buffer = $this->clients[$id]['buffer'];

        while (strlen($buffer) >= 2) {
            $first = ord($buffer[0]);
            $second = ord($buffer[1]);
            $opcode = $first & 0x0F;
            $masked = ($second & 0x80) !== 0;
            $len = $second & 0x7F;
            $offset = 2;

            if ($len === 126) {
                if (strlen($buffer) < 4) {
                    break;
                }
                $len = unpack('n', substr($buffer, 2, 2))[1];
                $offset = 4;
            } elseif ($len === 127) {
                if (strlen($buffer) < 10) {
                    break;
                }
                $len = (int) unpack('J', substr($buffer, 2, 8))[1];
                $offset = 10;
            }

            $maskLen = $masked ? 4 : 0;
            if (strlen($buffer) < $offset + $maskLen + $len) {
                break;
            }

            $mask = $masked ? substr($buffer, $offset, 4) : '';
            $offset += $maskLen;
            $payload = substr($buffer, $offset, $len);
            $offset += $len;

            if ($masked) {
                $decoded = '';
                for ($i = 0; $i < $len; $i++) {
                    $decoded .= $payload[$i] ^ $mask[$i % 4];
                }
                $payload = $decoded;
            }

            $frames[] = ['opcode' => $opcode, 'payload' => $payload];
            $buffer = substr($buffer, $offset);
        }

        $this->clients[$id]['buffer'] = $buffer;
        return $frames;
    }
}
