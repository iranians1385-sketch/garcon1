<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url as SitemapUrl;

class QuickCronDaily extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cron:quick-cron-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run QuickCMS Cron Job Daily';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->prepareUrlGeneration();
        $this->writeSitemaps();
        $this->writeRobots();

        return 0;
    }

    /**
     * Ensure CLI sitemap generation uses the same absolute/canonical URL rules as HTTP.
     */
    protected function prepareUrlGeneration(): void
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '') {
            URL::forceRootUrl($appUrl);
            $scheme = parse_url($appUrl, PHP_URL_SCHEME);
            if (is_string($scheme) && $scheme !== '') {
                URL::forceScheme($scheme);
            }
        }

        $locale = (string) config('app.locale', 'fa');
        app()->setLocale($locale);

        try {
            LaravelLocalization::setLocale($locale);
        } catch (\Throwable $e) {
            // Package may be unavailable in some installs.
        }
    }

    /**
     * Build a sitemap index with canonical, indexable URLs only.
     * Intentionally avoids crawling (which pulled in /login and redirect duplicates).
     */
    protected function writeSitemaps(): void
    {
        $pagesSitemap = Sitemap::create();
        $blogSitemap = Sitemap::create();
        $restaurantsSitemap = Sitemap::create();

        $seen = [];

        $addUrl = function (
            Sitemap $sitemap,
            string $loc,
            float $priority = 0.5,
            string $frequency = SitemapUrl::CHANGE_FREQUENCY_WEEKLY,
            $lastmod = null
        ) use (&$seen): void {
            $loc = $this->normalizeSitemapLoc($loc);
            if ($loc === '') {
                return;
            }

            $normalized = strtolower(rtrim($loc, '/'));
            if ($normalized === '' || isset($seen[$normalized])) {
                return;
            }
            $seen[$normalized] = true;

            // Never list locale-prefixed default-locale URLs when they are hidden in live routing.
            if ($this->isHiddenDefaultLocaleUrl($loc)) {
                return;
            }

            $url = SitemapUrl::create($loc)
                ->setChangeFrequency($frequency)
                ->setPriority($priority);

            if ($lastmod) {
                $url->setLastModificationDate($lastmod);
            }

            $sitemap->add($url);
        };

        // Marketing / legal pages — live canonicals (no /fa when hideDefaultLocaleInURL).
        $staticRoutes = [
            ['home', 1.0, SitemapUrl::CHANGE_FREQUENCY_DAILY, true],
            ['digital-menu', 0.9, SitemapUrl::CHANGE_FREQUENCY_WEEKLY, true],
            ['online-ordering', 0.9, SitemapUrl::CHANGE_FREQUENCY_WEEKLY, true],
            ['pricing', 0.8, SitemapUrl::CHANGE_FREQUENCY_WEEKLY, true],
            ['faqs', 0.7, SitemapUrl::CHANGE_FREQUENCY_MONTHLY, (bool) config('settings.enable_faqs')],
            ['contact', 0.7, SitemapUrl::CHANGE_FREQUENCY_MONTHLY, true],
            ['privacy.policy', 0.3, SitemapUrl::CHANGE_FREQUENCY_YEARLY, true],
            ['cookie.policy', 0.3, SitemapUrl::CHANGE_FREQUENCY_YEARLY, true],
        ];

        foreach ($staticRoutes as [$routeName, $priority, $frequency, $enabled]) {
            if (! $enabled) {
                continue;
            }

            try {
                $addUrl($pagesSitemap, $this->canonicalRoute($routeName), $priority, $frequency);
            } catch (\Throwable $e) {
                // Route may be unavailable in some installs.
            }
        }

        // Public CMS pages (type 1 requires auth — never index)
        Page::query()
            ->where('active', 1)
            ->where(function ($query) {
                $query->whereNull('type')->orWhere('type', '!=', 1);
            })
            ->get()
            ->each(function (Page $page) use ($addUrl, $pagesSitemap) {
                $slug = trim((string) $page->slug);
                if ($slug === '') {
                    return;
                }

                try {
                    $addUrl(
                        $pagesSitemap,
                        $this->canonicalRoute('page', $slug),
                        0.5,
                        SitemapUrl::CHANGE_FREQUENCY_MONTHLY,
                        $page->updated_at ?? $page->created_at
                    );
                } catch (\Throwable $e) {
                    // ignore
                }
            });

        // Blog: only published, resolvable content. Skip empty magazine index.
        if (config('settings.blog_enable')) {
            $publishedBlogs = Blog::query()
                ->where('status', 'publish')
                ->orderByDesc('id')
                ->get();

            if ($publishedBlogs->isNotEmpty()) {
                try {
                    $addUrl(
                        $pagesSitemap,
                        $this->canonicalRoute('blog.index'),
                        0.8,
                        SitemapUrl::CHANGE_FREQUENCY_DAILY
                    );
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            $publishedBlogs->each(function (Blog $blog) use ($addUrl, $blogSitemap) {
                $slug = trim((string) ($blog->slug ?? ''));
                if ($slug === '') {
                    return;
                }

                try {
                    $addUrl(
                        $blogSitemap,
                        $this->canonicalRoute('blog.single', [$blog->id, $slug]),
                        0.6,
                        SitemapUrl::CHANGE_FREQUENCY_WEEKLY,
                        $blog->updated_at ?? $blog->created_at
                    );
                } catch (\Throwable $e) {
                    // ignore
                }
            });

            BlogCategory::query()
                ->where('active', 1)
                ->orderBy('position')
                ->get()
                ->each(function (BlogCategory $category) use ($addUrl, $blogSitemap) {
                    $slug = trim((string) $category->slug);
                    if ($slug === '') {
                        return;
                    }

                    $hasPublished = $category->blogs()->where('status', 'publish')->exists();
                    if (! $hasPublished) {
                        return;
                    }

                    try {
                        $addUrl(
                            $blogSitemap,
                            $this->canonicalRoute('blog.category', $slug),
                            0.5,
                            SitemapUrl::CHANGE_FREQUENCY_WEEKLY
                        );
                    } catch (\Throwable $e) {
                        // ignore
                    }
                });
        }

        // Public restaurant digital menus (outside locale prefix; keep as-is)
        Post::query()
            ->with('user')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->get()
            ->each(function (Post $post) use ($restaurantsSitemap, &$seen) {
                if (! $post->user || (int) $post->user->status !== 1) {
                    return;
                }

                $slug = trim((string) $post->slug);
                if ($slug === '') {
                    return;
                }

                try {
                    if (! $post->user->plan()->status) {
                        return;
                    }
                } catch (\Throwable $e) {
                    return;
                }

                try {
                    $loc = route('publicView', $slug);
                } catch (\Throwable $e) {
                    return;
                }

                $loc = $this->normalizeSitemapLoc($loc);
                if ($loc === '') {
                    return;
                }

                $normalized = strtolower(rtrim($loc, '/'));
                if (isset($seen[$normalized])) {
                    return;
                }
                $seen[$normalized] = true;

                $url = SitemapUrl::create($loc)
                    ->setChangeFrequency(SitemapUrl::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.7);

                if (! empty($post->main_image)) {
                    $url->addImage(asset('storage/restaurant/logo/'.$post->main_image));
                }

                $restaurantsSitemap->add($url);
            });

        $pagesSitemap->writeToFile(public_path('sitemap-pages.xml'));
        $blogSitemap->writeToFile(public_path('sitemap-blog.xml'));
        $restaurantsSitemap->writeToFile(public_path('sitemap-restaurants.xml'));

        $appUrl = rtrim((string) config('app.url'), '/');
        SitemapIndex::create()
            ->add($appUrl.'/sitemap-pages.xml')
            ->add($appUrl.'/sitemap-blog.xml')
            ->add($appUrl.'/sitemap-restaurants.xml')
            ->writeToFile(public_path('sitemap.xml'));
    }

    /**
     * Absolute canonical URL for a named route.
     * Prefer plain route() when the default locale is hidden from URLs so CLI
     * generation matches live canonicals (/, /pricing) instead of /fa/*.
     */
    protected function canonicalRoute(string $name, mixed $parameters = []): string
    {
        $url = route($name, $parameters);

        if (! config('settings.include_language_code')) {
            return $url;
        }

        $hideDefault = (bool) config('laravellocalization.hideDefaultLocaleInURL');
        $defaultLocale = (string) (config('app.locale') ?: 'fa');
        $currentLocale = app()->getLocale() ?: $defaultLocale;

        if ($hideDefault && $currentLocale === $defaultLocale) {
            return $url;
        }

        try {
            return LaravelLocalization::getLocalizedURL($currentLocale, $url, [], false) ?: $url;
        } catch (\Throwable $e) {
            return $url;
        }
    }

    /**
     * Normalize sitemap locs: strip trailing slashes except site root.
     */
    protected function normalizeSitemapLoc(string $loc): string
    {
        $loc = trim($loc);
        if ($loc === '') {
            return '';
        }

        $parts = parse_url($loc);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || $path === '/') {
            return $parts['scheme'].'://'.$parts['host'].'/';
        }

        return $parts['scheme'].'://'.$parts['host'].rtrim($path, '/');
    }

    /**
     * Detect /fa or /fa/... when default locale is hidden from public URLs.
     */
    protected function isHiddenDefaultLocaleUrl(string $loc): bool
    {
        if (! config('settings.include_language_code')) {
            return false;
        }

        if (! config('laravellocalization.hideDefaultLocaleInURL')) {
            return false;
        }

        $defaultLocale = strtolower((string) (config('app.locale') ?: 'fa'));
        $path = parse_url($loc, PHP_URL_PATH) ?: '';
        $path = '/'.trim($path, '/');

        return $path === '/'.$defaultLocale
            || str_starts_with($path, '/'.$defaultLocale.'/');
    }

    /**
     * Write robots.txt with sitemap pointer and light crawl hygiene for private areas.
     */
    protected function writeRobots(): void
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl === '') {
            return;
        }

        $adminPath = '/'.trim((string) admin_url(), '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Disallow: /*?*search=',
            'Disallow: /*?search=',
            'Disallow: '.$adminPath,
            'Disallow: /dashboard',
            'Disallow: /fa/dashboard',
            'Disallow: /fa/login',
            'Disallow: /fa/signup',
            'Disallow: /login',
            'Disallow: /signup',
            '',
            'Sitemap: '.$appUrl.'/sitemap.xml',
            '',
        ];

        file_put_contents(public_path('robots.txt'), implode("\n", $lines));
    }
}
