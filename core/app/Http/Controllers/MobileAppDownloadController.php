<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileAppDownloadController extends Controller
{
    private function apkPath(): string
    {
        // This project serves from repo root (public_path = ../ relative to core).
        $candidates = [
            public_path('downloads/Garcon.apk'),
            public_path('downloads/callbell-panel.apk'),
            base_path('../downloads/Garcon.apk'),
            base_path('../downloads/callbell-panel.apk'),
            base_path('public/downloads/Garcon.apk'),
            base_path('public/downloads/callbell-panel.apk'),
        ];

        $readable = [];
        foreach ($candidates as $path) {
            $real = realpath($path) ?: $path;
            if (is_readable($real)) {
                $readable[$real] = filemtime($real) ?: 0;
            }
        }

        if ($readable === []) {
            return public_path('downloads/Garcon.apk');
        }

        arsort($readable);

        return (string) array_key_first($readable);
    }

    public function show(): View
    {
        $apkPath = $this->apkPath();
        $apkAvailable = is_readable($apkPath);
        $apkSize = $apkAvailable ? $this->formatBytes((int) filesize($apkPath)) : null;
        $apkVersion = config('app.mobile_apk_version', '1.2');
        $apkUpdatedAt = $apkAvailable ? filemtime($apkPath) : time();

        return view('app-download', [
            'apkAvailable' => $apkAvailable,
            'apkSize' => $apkSize,
            'apkVersion' => $apkVersion,
            'downloadUrl' => route('app.download.file', ['v' => $apkVersion, 't' => $apkUpdatedAt]),
        ]);
    }

    public function file(): BinaryFileResponse|Response
    {
        $apkPath = $this->apkPath();

        if (!is_readable($apkPath)) {
            abort(404, 'فایل اپ در دسترس نیست.');
        }

        $version = config('app.mobile_apk_version', '1.2');

        return response()->download(
            $apkPath,
            'Garcon-' . $version . '.apk',
            [
                'Content-Type' => 'application/vnd.android.package-archive',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]
        );
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        return round($bytes / 1024) . ' KB';
    }
}
