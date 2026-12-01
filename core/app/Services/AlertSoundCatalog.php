<?php

namespace App\Services;

/**
 * Preset alert sounds for new orders and counter calls.
 *
 * Keys stay in sync with resources/js/data/alert-sounds.json and the
 * matching files in assets/global/audio/alerts and Android res/raw.
 * "default" keeps the sounds the product already ships.
 */
class AlertSoundCatalog
{
    public const DEFAULT = 'default';

    public const CUSTOM = 'custom';

    public const ORDER_OPTION = 'alert_sound_order';

    public const COUNTER_OPTION = 'alert_sound_counter';

    public const ORDER_FILE_OPTION = 'alert_sound_order_file';

    public const COUNTER_FILE_OPTION = 'alert_sound_counter_file';

    public const ORDER_NAME_OPTION = 'alert_sound_order_name';

    public const COUNTER_NAME_OPTION = 'alert_sound_counter_name';

    public const STORAGE_DIR = 'storage/restaurant/alerts/';

    public const MAX_BYTES = 1572864;

    public const EXTENSIONS = ['mp3', 'wav', 'ogg', 'm4a'];

    public const KIND_ORDER = 'order';

    public const KIND_COUNTER = 'counter';

    public static function catalogPath(): string
    {
        return dirname(__DIR__, 2) . '/resources/js/data/alert-sounds.json';
    }

    public static function sounds(): array
    {
        $decoded = json_decode((string) file_get_contents(self::catalogPath()), true);
        $sounds = is_array($decoded['sounds'] ?? null) ? $decoded['sounds'] : [];

        return array_values(array_filter($sounds, function ($sound) {
            return is_array($sound) && is_string($sound['key'] ?? null) && $sound['key'] !== '';
        }));
    }

    public static function keys(): array
    {
        return array_values(array_map(fn (array $sound) => $sound['key'], self::sounds()));
    }

    public static function normalize(?string $key): string
    {
        $key = trim((string) $key);
        if ($key === self::CUSTOM) {
            return self::CUSTOM;
        }

        return in_array($key, self::keys(), true) ? $key : self::DEFAULT;
    }

    public static function allowedKeys(): array
    {
        return array_values(array_unique(array_merge(self::keys(), [self::CUSTOM])));
    }

    public static function fileOption(string $kind): string
    {
        return $kind === self::KIND_COUNTER ? self::COUNTER_FILE_OPTION : self::ORDER_FILE_OPTION;
    }

    public static function nameOption(string $kind): string
    {
        return $kind === self::KIND_COUNTER ? self::COUNTER_NAME_OPTION : self::ORDER_NAME_OPTION;
    }

    public static function isStoredFilename(?string $filename): bool
    {
        return is_string($filename)
            && preg_match('/^alert-[a-f0-9]{16}\.(mp3|wav|ogg|m4a)$/', $filename) === 1;
    }

    public static function publicUrl(?string $filename): string
    {
        if (!self::isStoredFilename($filename)) {
            return '';
        }

        return asset(self::STORAGE_DIR . $filename);
    }

    public static function absolutePath(string $filename): string
    {
        return public_path(self::STORAGE_DIR . $filename);
    }

    public static function storeUpload($file, ?string $previousFilename): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($extension, self::EXTENSIONS, true)) {
            $extension = 'mp3';
        }

        $filename = 'alert-' . bin2hex(random_bytes(8)) . '.' . $extension;
        $directory = public_path(self::STORAGE_DIR);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create alert sound directory.');
        }

        $file->move($directory, $filename);
        if ($previousFilename && $previousFilename !== $filename) {
            self::deleteStoredFile($previousFilename);
        }

        return $filename;
    }

    public static function deleteStoredFile(?string $filename): void
    {
        if (!self::isStoredFilename($filename)) {
            return;
        }

        $path = self::absolutePath($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @return array{key: string, url: string}
     */
    public static function selection($options, string $kind): array
    {
        $key = self::resolve($options, $kind);
        if ($key !== self::CUSTOM) {
            return ['key' => $key, 'url' => ''];
        }

        $filename = self::optionValue($options, self::fileOption($kind));
        $url = self::publicUrl(is_string($filename) ? $filename : null);
        if ($url === '') {
            return ['key' => self::DEFAULT, 'url' => ''];
        }

        return ['key' => self::CUSTOM, 'url' => $url];
    }

    public static function selectionForRestaurant(int $restaurantId, string $kind): array
    {
        return self::selection(post_options($restaurantId), $kind);
    }

    public static function displayName($options, string $kind): string
    {
        $name = self::optionValue($options, self::nameOption($kind));

        return is_string($name) ? trim($name) : '';
    }

    private static function optionValue($options, string $name)
    {
        if (is_object($options)) {
            return $options->{$name} ?? null;
        }
        if (is_array($options)) {
            return $options[$name] ?? null;
        }

        return null;
    }

    public static function resolve($options, string $kind): string
    {
        $optionName = $kind === self::KIND_COUNTER ? self::COUNTER_OPTION : self::ORDER_OPTION;
        $raw = null;

        if (is_object($options)) {
            $raw = $options->{$optionName} ?? null;
        } elseif (is_array($options)) {
            $raw = $options[$optionName] ?? null;
        }

        return self::normalize(is_string($raw) ? $raw : null);
    }

    public static function resolveForRestaurant(int $restaurantId, string $kind): string
    {
        $optionName = $kind === self::KIND_COUNTER ? self::COUNTER_OPTION : self::ORDER_OPTION;
        $raw = post_options($restaurantId, $optionName);

        return self::normalize(is_string($raw) ? $raw : null);
    }

    public static function forFrontend(): array
    {
        return array_map(function (array $sound) {
            return [
                'key' => $sound['key'],
                'label' => (string) ($sound['label'] ?? $sound['key']),
                'hint' => (string) ($sound['hint'] ?? ''),
                'file' => $sound['file'] ?? null,
            ];
        }, self::sounds());
    }
}
