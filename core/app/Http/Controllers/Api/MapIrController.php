<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class MapIrController extends Controller
{
    private function apiKey(): ?string
    {
        $key = trim((string) config('mapir.api_key', ''));
        return $key !== '' ? $key : null;
    }

    private function headers(): array
    {
        return [
            'x-api-key' => $this->apiKey(),
            'Accept' => 'application/json',
        ];
    }

    private function unavailable(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'سرویس نقشه پیکربندی نشده است.',
        ], 503);
    }

    public function reverse(Request $request): JsonResponse
    {
        if (!$this->apiKey()) {
            return $this->unavailable();
        }

        $validator = Validator::make($request->all(), [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
            'fast' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'مختصات نامعتبر است.'], 422);
        }

        $endpoint = $request->boolean('fast') ? '/fast-reverse' : '/reverse';
        $response = Http::withHeaders($this->headers())
            ->timeout(8)
            ->get(rtrim((string) config('mapir.base_url'), '/') . $endpoint, [
                'lat' => $request->get('lat'),
                'lon' => $request->get('lon'),
            ]);

        if (!$response->ok()) {
            return response()->json(['success' => false, 'message' => 'خطا در دریافت آدرس.'], 502);
        }

        $data = $response->json();
        $address = trim((string) (
            $data['postal_address']
            ?? $data['address_compact']
            ?? $data['address']
            ?? ''
        ));

        return response()->json([
            'success' => true,
            'address' => $address,
            'address_full' => trim((string) ($data['address'] ?? $address)),
            'lat' => (float) $request->get('lat'),
            'lon' => (float) $request->get('lon'),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        if (!$this->apiKey()) {
            return $this->unavailable();
        }

        $validator = Validator::make($request->all(), [
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'results' => []], 422);
        }

        $params = ['text' => $request->get('q')];
        if ($request->filled('lat') && $request->filled('lon')) {
            $params['lat'] = $request->get('lat');
            $params['lon'] = $request->get('lon');
        }

        $response = Http::withHeaders($this->headers())
            ->timeout(8)
            ->get(rtrim((string) config('mapir.base_url'), '/') . '/search/v2/autocomplete', $params);

        if (!$response->ok()) {
            return response()->json(['success' => false, 'results' => []], 502);
        }

        $results = collect($response->json('value', []))
            ->map(function ($row) {
                $coords = $row['geom']['coordinates'] ?? null;
                if (!is_array($coords) || count($coords) < 2) {
                    return null;
                }

                $label = trim((string) ($row['address'] ?? $row['title'] ?? ''));
                if ($label === '') {
                    return null;
                }

                return [
                    'label' => $label,
                    'title' => trim((string) ($row['title'] ?? '')),
                    'lat' => (float) $coords[1],
                    'lon' => (float) $coords[0],
                ];
            })
            ->filter()
            ->values()
            ->all();

        return response()->json(['success' => true, 'results' => $results]);
    }

    public function tile(int $z, int $x, int $y): Response
    {
        if (!$this->apiKey()) {
            return response('Map unavailable', 503);
        }

        $url = str_replace(
            ['{z}', '{x}', '{y}'],
            [(string) $z, (string) $x, (string) $y],
            (string) config('mapir.tile_url')
        );

        $response = Http::withHeaders($this->headers())
            ->timeout(6)
            ->get($url, ['x-api-key' => $this->apiKey()]);

        if (!$response->ok()) {
            return response('Tile unavailable', $response->status());
        }

        return response($response->body(), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
