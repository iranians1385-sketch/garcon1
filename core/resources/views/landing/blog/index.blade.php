{{--
    Blog index — Garcon landing theme + SEO
--}}
@extends('landing.garcon.layouts.page')

@php
    $pageTitle = $title ?? 'مجله';
    $isSearch = ($seoType ?? null) === 'search' || request()->filled('search');
    $isFiltered = !empty($title) || $isSearch;
    $metaDescription = $metaDescription
        ?? 'مجله گارسون؛ راهنماها و نکات مدیریت کافه و رستوران، منوی دیجیتال، سفارش‌گیری و رشد مجموعه.';
    $metaKeywords = $metaKeywords ?? '';
    $canonicalUrl = $canonicalUrl ?? localized_route('blog.index');
    $robots = $robots ?? ($isSearch ? 'noindex, follow' : 'index, follow');
    $seoType = $seoType ?? ($isSearch ? 'search' : 'index');
    $filterLabel = $filterLabel ?? ($isFiltered ? $pageTitle : null);
    $siteName = 'گارسون';
    $blogsList = $blogs->getCollection();
    $featured = (!$isFiltered && $blogs->currentPage() === 1) ? $blogsList->first() : null;
    $rest = $featured ? $blogsList->slice(1)->values() : $blogsList;

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => localized_route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'مجله', 'item' => localized_route('blog.index')],
    ];
    if ($seoType === 'category' || $seoType === 'tag') {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $filterLabel ?? $pageTitle,
            'item' => $canonicalUrl,
        ];
    }

    $itemListElements = [];
    $listPosition = 1;
    foreach (($featured ? collect([$featured])->concat($rest) : $rest) as $listBlog) {
        $itemListElements[] = [
            '@type' => 'ListItem',
            'position' => $listPosition++,
            'url' => localized_route('blog.single', [$listBlog->id, $listBlog->slug]),
            'name' => $listBlog->title,
        ];
    }

    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => $pageTitle . ' | ' . $siteName,
                'description' => $metaDescription,
                'inLanguage' => 'fa',
                'isPartOf' => [
                    '@type' => 'WebSite',
                    'name' => $siteName,
                    'url' => localized_route('home'),
                ],
                'breadcrumb' => ['@id' => $canonicalUrl . '#breadcrumb'],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $itemListElements,
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => $breadcrumbItems,
            ],
        ],
    ];
@endphp

@section('title', $pageTitle . ' | گارسون')
@section('description', $metaDescription)
@section('keywords', $metaKeywords)
@section('canonical', $canonicalUrl)
@section('robots', $robots)
@section('og_type', 'website')

@push('head')
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-blog.css') }}?v=20260914c">
@endpush

@push('jsonld')
    @if(!$isSearch)
        <script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
@endpush

@section('content')
<section class="garcon-blog" aria-labelledby="blog-heading">
    <div class="container position-relative">
        <header class="garcon-blog__hero">
            <div class="garcon-blog__badge">
                <span class="garcon-blog__badge-dot" aria-hidden="true"></span>
                راهنما · رشد مجموعه
            </div>
            <span class="garcon-blog__brand">گارسون</span>
            <h1 id="blog-heading" class="garcon-blog__title">{{ $pageTitle }}</h1>
            <p class="garcon-blog__lead">
                @if($isSearch)
                    نتایج جستجو برای «{{ request('search') }}»
                @elseif(($seoType ?? '') === 'category')
                    مقالات دسته «{{ $filterLabel }}» در مجله گارسون.
                @elseif(($seoType ?? '') === 'tag')
                    مقالات با برچسب «{{ $filterLabel }}» در مجله گارسون.
                @else
                    نکات عملی برای مدیریت کافه و رستوران؛ از منوی دیجیتال تا سفارش، سالن و باشگاه مشتریان.
                @endif
            </p>
            <nav aria-label="مسیر صفحه">
                <ol class="garcon-blog__crumbs" itemscope itemtype="https://schema.org/BreadcrumbList">
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a itemprop="item" href="{{ route('home') }}"><span itemprop="name">خانه</span></a>
                        <meta itemprop="position" content="1">
                    </li>
                    <li class="garcon-blog__crumbs-sep" aria-hidden="true">/</li>
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a itemprop="item" href="{{ route('blog.index') }}"><span itemprop="name">مجله</span></a>
                        <meta itemprop="position" content="2">
                    </li>
                    @if($isFiltered && !$isSearch)
                        <li class="garcon-blog__crumbs-sep" aria-hidden="true">/</li>
                        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">
                            <span itemprop="name">{{ $filterLabel ?? $pageTitle }}</span>
                            <meta itemprop="position" content="3">
                        </li>
                    @endif
                </ol>
            </nav>
        </header>

        <div class="garcon-blog__layout">
            @include('landing.blog.sidebar')

            <div class="garcon-blog__main">
                @if ($blogs->count() > 0)
                    @if($featured)
                        @php
                            $featUrl = route('blog.single', [$featured->id, $featured->slug]);
                            $featCats = $featured->categories->pluck('title')->filter()->implode(' · ');
                        @endphp
                        <a href="{{ $featUrl }}" class="garcon-blog-featured">
                            <div class="garcon-blog-featured__body">
                                <span class="garcon-blog-featured__kicker">{{ $featCats !== '' ? $featCats : 'ویژه' }}</span>
                                <h2 class="garcon-blog-featured__title">{{ $featured->title }}</h2>
                                <p class="garcon-blog-featured__excerpt">{!! text_shorting(strip_tags($featured->description), 140) !!}</p>
                                <div class="garcon-blog-featured__meta">
                                    <span>{{ $featured->user->name ?? '' }}</span>
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $featured->created_at?->toIso8601String() }}">{{ $featured->created_at?->diffForHumans() }}</time>
                                </div>
                            </div>
                            @if($settings->blog_banner && !empty($featured->image))
                                <div class="garcon-blog-featured__media">
                                    <img src="{{ asset('storage/blog/'.$featured->image) }}" alt="{{ $featured->title }}" loading="eager" decoding="async" width="800" height="500">
                                </div>
                            @endif
                        </a>
                    @endif

                    @if($rest->count() > 0)
                        <div class="garcon-blog-grid">
                            @foreach ($rest as $blog)
                                @php
                                    $blogUrl = route('blog.single', [$blog->id, $blog->slug]);
                                    $cats = $blog->categories->pluck('title')->filter()->implode(' · ');
                                @endphp
                                <a href="{{ $blogUrl }}" class="garcon-blog-card">
                                    @if($settings->blog_banner && !empty($blog->image))
                                        <div class="garcon-blog-card__media">
                                            <img src="{{ asset('storage/blog/'.$blog->image) }}" alt="{{ $blog->title }}" loading="lazy" decoding="async" width="640" height="400">
                                        </div>
                                    @endif
                                    <div class="garcon-blog-card__body">
                                        @if($cats !== '')
                                            <span class="garcon-blog-card__cats">{{ $cats }}</span>
                                        @endif
                                        <h2 class="garcon-blog-card__title">{{ $blog->title }}</h2>
                                        <p class="garcon-blog-card__excerpt">{!! text_shorting(strip_tags($blog->description), 100) !!}</p>
                                        <span class="garcon-blog-card__meta">
                                            {{ $blog->user->name ?? '' }}
                                            ·
                                            <time datetime="{{ $blog->created_at?->toIso8601String() }}">{{ $blog->created_at?->diffForHumans() }}</time>
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    {{ $blogs->links('landing.blog.pagination') }}
                @else
                    <div class="garcon-blog-empty">
                        <span class="garcon-blog-empty__mark" aria-hidden="true">به‌زودی</span>
                        <p>{{ ___('Sorry, we could not found the blog you are looking for!') }}</p>
                        <a class="garcon-blog-empty__cta" href="{{ route('home') }}">بازگشت به خانه</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
