<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        /* Change the public path */
        app()->usePublicPath(base_path('../'));

        // Rebase before FlasherServiceProvider boots and snapshots flasher.config.
        $this->rebaseFlasherAssetPaths($this->resolvePublicBasePath());
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrapFive();

        if (config('settings.include_language_code')) {
            Config::set('laravellocalization.supportedLocales', get_active_languages());
            // Hide default locale (fa) from URLs so home is / not /fa — matches Google's preferred canonical.
            Config::set('laravellocalization.hideDefaultLocaleInURL', true);
            // Avoid Accept-Language redirects that reintroduce /fa or alternate prefixes.
            Config::set('laravellocalization.useAcceptLanguageHeader', false);
        }

        $parsedUrl = null;

        $shouldForceAppUrl = ! app()->environment('local');

        if ($shouldForceAppUrl && $appUrl = config('app.url')) {
            URL::forceRootUrl($appUrl);

            $parsedUrl = parse_url($appUrl);
            if (!empty($parsedUrl['scheme'])) {
                URL::forceScheme($parsedUrl['scheme']);
            }
        } elseif ($appUrl = config('app.url')) {
            // In local development the app may be opened through localhost,
            // 127.0.0.1, or a LAN IP. Keep request URLs same-origin.
            $parsedUrl = parse_url($appUrl);
        }

        $isLocalHttp = app()->environment('local') && ($parsedUrl['scheme'] ?? null) === 'http';

        if (config('settings.enable_force_ssl') && ! $isLocalHttp) {
            URL::forceScheme('https');
        }

        // Prefer live request base path (APP_URL may differ from the actual mount, e.g. /callbell vs /cb).
        $basePath = $this->resolvePublicBasePath();
        if ($basePath === '' && ! empty($parsedUrl['path'])) {
            $basePath = rtrim((string) $parsedUrl['path'], '/');
        }

        $this->rebaseFlasherAssetPaths($basePath);
        $this->refreshFlasherConfigSnapshot();
    }

    /**
     * Resolve the public subdirectory mount (/cb, /callbell, …).
     */
    private function resolvePublicBasePath(): string
    {
        if (! $this->app->runningInConsole()) {
            try {
                $fromRequest = rtrim((string) request()->getBasePath(), '/');
                if ($fromRequest !== '' && $fromRequest !== '/') {
                    return $fromRequest;
                }
            } catch (\Throwable $e) {
                // Request may be unavailable very early in the lifecycle.
            }
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName !== '' && preg_match('#^(.*?)/index\.php$#', $scriptName, $matches)) {
            $fromScript = rtrim($matches[1], '/');
            if ($fromScript !== '' && $fromScript !== '/') {
                return $fromScript;
            }
        }

        return '';
    }

    /**
     * php-flasher ships root-absolute /vendor/flasher paths; rebase for subdirectory installs.
     */
    private function rebaseFlasherAssetPaths(string $basePath): void
    {
        $flasherBase = ($basePath === '' ? '' : $basePath).'/vendor/flasher';

        Config::set('flasher.use_cdn', false);
        Config::set('flasher.root_script', [
            'cdn' => 'https://cdn.jsdelivr.net/npm/@flasher/flasher@1.3.1/dist/flasher.min.js',
            'local' => $flasherBase.'/flasher.min.js',
        ]);
        Config::set('flasher.styles', [
            'cdn' => 'https://cdn.jsdelivr.net/npm/@flasher/flasher@1.3.1/dist/flasher.min.css',
            'local' => $flasherBase.'/flasher.min.css',
        ]);
    }

    /**
     * Flasher copies Laravel config into an immutable snapshot on first resolve.
     * Forget related singletons so later resolution picks up rebased paths.
     */
    private function refreshFlasherConfigSnapshot(): void
    {
        foreach ([
            'flasher.config',
            'flasher.resource_manager',
            'flasher.response_manager',
            'flasher.storage_manager',
            'flasher.event_dispatcher',
            'flasher',
            'Flasher\Laravel\Middleware\FlasherMiddleware',
            'Flasher\Laravel\Middleware\SessionMiddleware',
        ] as $abstract) {
            if ($this->app->bound($abstract)) {
                $this->app->forgetInstance($abstract);
            }
        }
    }
}
