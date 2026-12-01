<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

class MenuTemplateController extends Controller
{
    private const PRIVATE_TEMPLATES = [
        'private-modern-theme',
        'gozar',
        'kaf',
        'dejavu',
        'kohan',
        'hame',
        'private-qahvechi',
    ];

    public function index()
    {
        $templates = $this->discoverTemplates();

        return view('admin.menu-templates.index', compact('templates'));
    }

    public function updatePreview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'folder' => ['required', 'string', 'regex:/^[a-z0-9\-]+$/i'],
            'preview' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        if ($validator->fails()) {
            quick_alert_error($validator->errors()->first());
            return back();
        }

        $folder = $request->input('folder');
        $templates = collect($this->discoverTemplates())->keyBy('folder');

        if (!$templates->has($folder)) {
            quick_alert_error(___('Template not found'));
            return back();
        }

        $directory = public_path('assets/post_templates/' . $folder);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            quick_alert_error(___('Unable to upload the image, please try again.'));
            return back();
        }

        try {
            $target = $directory . '/preview.png';
            if (is_file($target)) {
                @unlink($target);
            }

            Image::make($request->file('preview'))->encode('png')->save($target);
        } catch (\Throwable $e) {
            quick_alert_error(___('Unable to upload the image, please try again.'));
            return back();
        }

        quick_alert_success(___('Updated successfully'));
        return back();
    }

    public function deletePreview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'folder' => ['required', 'string', 'regex:/^[a-z0-9\-]+$/i'],
        ]);

        if ($validator->fails()) {
            quick_alert_error($validator->errors()->first());
            return back();
        }

        $folder = $request->input('folder');
        $templates = collect($this->discoverTemplates())->keyBy('folder');

        if (!$templates->has($folder)) {
            quick_alert_error(___('Template not found'));
            return back();
        }

        $target = public_path('assets/post_templates/' . $folder . '/preview.png');
        if (is_file($target)) {
            File::delete($target);
        }

        quick_alert_success(___('Updated successfully'));
        return back();
    }

    private function discoverTemplates(): array
    {
        $templates = [];
        $temPaths = array_filter(glob(base_path() . '/resources/views/post_templates/*'), 'is_dir');

        foreach ($temPaths as $temp) {
            $folder = basename($temp);
            $infoPath = public_path('assets/post_templates/' . $folder . '/theme-info.txt');
            if (!is_file($infoPath)) {
                continue;
            }

            $themeinfo = $this->parseThemeInfo($infoPath);
            $previewPath = public_path('assets/post_templates/' . $folder . '/preview.png');
            $hasPreview = is_file($previewPath);

            $templates[] = [
                'folder' => $folder,
                'name' => $themeinfo['Theme Name'] ?? $folder,
                'description' => $themeinfo['Description'] ?? '',
                'is_private' => in_array($folder, self::PRIVATE_TEMPLATES, true),
                'has_preview' => $hasPreview,
                'image' => $hasPreview
                    ? asset('assets/post_templates/' . $folder . '/preview.png') . '?v=' . filemtime($previewPath)
                    : null,
            ];
        }

        usort($templates, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $templates;
    }

    private function parseThemeInfo(string $filepath): array
    {
        $themeinfo = [];
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            return $themeinfo;
        }

        while (!feof($handle)) {
            $lineRead = fgets($handle);
            if ($lineRead === false || strpos($lineRead, ':') === false) {
                continue;
            }
            $line = explode(':', $lineRead, 2);
            $themeinfo[trim($line[0])] = trim($line[1] ?? '');
        }

        fclose($handle);

        return $themeinfo;
    }
}
