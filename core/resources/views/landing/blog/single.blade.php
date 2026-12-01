{{--
    Blog single — Garcon landing theme + SEO
--}}
@extends('landing.garcon.layouts.page')

@php
    $siteName = 'گارسون';
    $canonicalUrl = localized_route('blog.single', [$blog->id, $blog->slug]);
    $metaDescription = text_shorting(strip_tags($blog->description), 155);
    $ogImage = !empty($blog->image)
        ? asset('storage/blog/'.$blog->image)
        : (
            !empty($settings->social_share_image)
                ? asset('storage/logo/'.$settings->social_share_image)
                : asset('landing/garcon/assets/imgs/pages/bg-img-2.webp')
        );
    $authorName = $blog->user->name ?? $siteName;
    $tagKeywords = collect($blog->tags ?? [])->filter()->implode(', ');
    $categoryKeywords = $blog->categories->pluck('title')->filter()->implode(', ');
    $metaKeywords = trim(implode(', ', array_filter([$tagKeywords, $categoryKeywords, 'مجله گارسون'])));
    $publishedIso = optional($blog->created_at)->toIso8601String();
    $modifiedIso = optional($blog->updated_at ?? $blog->created_at)->toIso8601String();

    $articleSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BlogPosting',
                '@id' => $canonicalUrl . '#article',
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $canonicalUrl,
                ],
                'headline' => $blog->title,
                'description' => $metaDescription,
                'image' => array_values(array_filter([$ogImage])),
                'datePublished' => $publishedIso,
                'dateModified' => $modifiedIso,
                'author' => [
                    '@type' => 'Person',
                    'name' => $authorName,
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => !empty($settings->site_logo)
                            ? asset('storage/logo/'.$settings->site_logo)
                            : asset('landing/garcon/assets/imgs/template/logo/favicon.svg'),
                    ],
                ],
                'inLanguage' => 'fa',
                'keywords' => $metaKeywords,
                'articleSection' => $blog->categories->pluck('title')->filter()->values()->all(),
                'wordCount' => str_word_count(strip_tags($blog->description ?? '')),
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'خانه',
                        'item' => localized_route('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'مجله',
                        'item' => localized_route('blog.index'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $blog->title,
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
        ],
    ];
@endphp

@section('title', $blog->title . ' | گارسون')
@section('description', $metaDescription)
@section('keywords', $metaKeywords)
@section('canonical', $canonicalUrl)
@section('robots', 'index, follow')
@section('og_type', 'article')
@section('og_image', $ogImage)

@push('og_extra')
    <meta property="article:published_time" content="{{ $publishedIso }}">
    <meta property="article:modified_time" content="{{ $modifiedIso }}">
    <meta property="article:author" content="{{ $authorName }}">
    <meta property="article:section" content="{{ $blog->categories->first()?->title ?? 'مجله' }}">
    @foreach(($blog->tags ?? []) as $tag)
        @if($tag !== '')
            <meta property="article:tag" content="{{ $tag }}">
        @endif
    @endforeach
@endpush

@push('head')
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-blog.css') }}?v=20260914c">
@endpush

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<section class="garcon-blog garcon-blog--single" aria-labelledby="article-heading">
    <div class="container position-relative">
        <header class="garcon-blog__hero garcon-blog__hero--compact">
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
                    <li class="garcon-blog__crumbs-sep" aria-hidden="true">/</li>
                    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" aria-current="page">
                        <span itemprop="name">{{ \Illuminate\Support\Str::limit($blog->title, 48) }}</span>
                        <meta itemprop="position" content="3">
                    </li>
                </ol>
            </nav>
        </header>

        <div class="garcon-blog__layout">
            @include('landing.blog.sidebar')

            <div class="garcon-blog__main">
                <article class="garcon-blog-article">
                    @if($settings->blog_banner && isset($blog->image))
                        <div class="garcon-blog-article__cover">
                            <img src="{{ asset('storage/blog/'.$blog->image) }}" alt="{{ $blog->title }}" loading="eager" decoding="async" width="1200" height="514">
                        </div>
                    @endif

                    <div class="garcon-blog-article__body">
                        @if($blog->categories->isNotEmpty())
                            <div class="garcon-blog-article__cats">
                                @foreach ($blog->categories as $category)
                                    <a href="{{ route('blog.category', $category->slug) }}">{{ $category->title }}</a>
                                @endforeach
                            </div>
                        @endif

                        <h1 id="article-heading" class="garcon-blog-article__heading">{{ $blog->title }}</h1>

                        <div class="garcon-blog-article__meta">
                            <span>{{ ___('By :author', ['author' => $blog->user->name]) }}</span>
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $blog->created_at?->toIso8601String() }}">{{ date_formating($blog->created_at) }}</time>
                        </div>

                        <div class="garcon-blog-article__content user-html">
                            {!! $blog->description !!}
                        </div>

                        @if(!empty($blog->tags))
                            <div class="garcon-blog-article__tags">
                                <span>{{ ___('Tags') }}:</span>
                                <div class="garcon-blog-tags">
                                    @foreach($blog->tags as $tag)
                                        @if(!empty(trim($tag)))
                                            <a href="{{ route('blog.tag', trim($tag)) }}">{{ trim($tag) }}</a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="garcon-blog-share" aria-label="{{ ___('Share It!') }}">
                            <span class="garcon-blog-share__label">{{ ___('Share It!') }}</span>
                            <a href="mailto:?subject={{ urlencode($blog->title) }}&body={{ urlencode(url()->current()) }}" rel="nofollow" target="_blank" title="{{ ___('Share on Email') }}" aria-label="{{ ___('Share on Email') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5h16v11H4v-11Z" stroke="currentColor" stroke-width="1.6"/><path d="m5 7.5 7 5.5 7-5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <a href="https://facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" rel="nofollow" target="_blank" title="{{ ___('Share on Facebook') }}" aria-label="{{ ___('Share on Facebook') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1Z"/></svg>
                            </a>
                            <a href="https://twitter.com/share?url={{ urlencode(url()->current()) }}&text={{ urlencode($blog->title) }}" rel="nofollow" target="_blank" title="{{ ___('Share on Twitter') }}" aria-label="{{ ___('Share on Twitter') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.2 4H21l-6.5 7.4L22 20h-5.6l-4.4-5.3L7 20H4.2l7-7.9L2 4h5.7l4 4.8L18.2 4Zm-1 14.4h1.6L7.9 5.5H6.2l11 12.9Z"/></svg>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(url()->current()) }}" rel="nofollow" target="_blank" title="{{ ___('Share on LinkedIn') }}" aria-label="{{ ___('Share on LinkedIn') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.5 9.5H3.8V20h2.7V9.5ZM5.1 4A1.6 1.6 0 1 0 5.1 7.2 1.6 1.6 0 0 0 5.1 4ZM20.2 20h-2.7v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V20H10.9V9.5h2.6v1.4h.1c.4-.7 1.3-1.5 2.7-1.5 2.9 0 3.4 1.9 3.4 4.4V20Z"/></svg>
                            </a>
                            <a href="https://web.whatsapp.com/send?text={{ urlencode(url()->current()) }}" rel="nofollow" target="_blank" title="{{ ___('Share on WhatsApp') }}" aria-label="{{ ___('Share on WhatsApp') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3.2A8.3 8.3 0 0 0 5.1 15.4L4 20l4.7-1.2A8.3 8.3 0 1 0 12 3.2Zm4.8 11.8c-.2.6-1.2 1.1-1.7 1.1-.4 0-.9.2-3-.8-2.5-1.2-4.1-3.9-4.2-4.1-.1-.2-1-1.3-1-2.5s.6-1.8.9-2c.2-.2.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2 0 .4-.1.5l-.3.4c-.2.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.2 1.4 2.5 1.5.3.1.5.1.7-.1l.6-.7c.2-.2.4-.2.6-.1l1.8.8c.2.1.4.2.4.4 0 .2 0 1.1-.5 1.6Z"/></svg>
                            </a>
                        </div>
                    </div>
                </article>

                @if($settings->blog_comment_enable)
                    <div class="garcon-blog-comments" id="comments">
                        <h2 class="garcon-blog-comments__title">
                            {{ ___('Comments') }}
                            <span>({{ $blogComments->total() }})</span>
                        </h2>

                        <ul class="garcon-blog-comment-list">
                            @forelse ($blogComments as $blogComment)
                                @include('landing.blog.comment', [
                                    'blog_id' => $blog->id,
                                    'blogComment' => $blogComment,
                                    'level' => 1
                                ])
                            @empty
                                <li><p class="garcon-blog-login-hint">{{ ___('No comments found') }}</p></li>
                            @endforelse
                        </ul>

                        {{ $blogComments->links('landing.blog.pagination') }}

                        @if($settings->blog_comment_user || (!$settings->blog_comment_user && auth()->check()))
                            <div class="garcon-blog-form" id="respond">
                                <h3 class="garcon-blog-form__title">
                                    {{ ___('Post a Comment') }}
                                    <a rel="nofollow" id="cancel-comment-reply-link" class="garcon-blog-form__cancel" href="javascript:void(0)" style="display: none;">
                                        {{ ___('Cancel reply') }}
                                    </a>
                                </h3>

                                <form action="{{ route('blog.comment', [$blog->id, $blog->slug]) }}#respond"
                                      method="post"
                                      id="commentform"
                                      class="blog-comment-form">
                                    @csrf
                                    <div class="garcon-blog-form__grid @if(!auth()->check()) garcon-blog-form__grid--guest @endif">
                                        @if(!auth()->check())
                                            <div>
                                                <label class="visually-hidden" for="user_name">{{ ___('Your Name') }}</label>
                                                <input id="user_name" type="text" name="user_name"
                                                       placeholder="{{ ___('Your Name') }} *"
                                                       value="{{ old('user_name') }}" required>
                                                @error('user_name')
                                                    <span class="garcon-blog-form__error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div>
                                                <label class="visually-hidden" for="user_email">{{ ___('Your Email') }}</label>
                                                <input id="user_email" type="email" name="user_email"
                                                       placeholder="{{ ___('Your Email') }} *"
                                                       value="{{ old('user_email') }}" required>
                                                @error('user_email')
                                                    <span class="garcon-blog-form__error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        @else
                                            <div class="garcon-blog-form__full">
                                                <p class="garcon-blog-login-hint">
                                                    {{ ___('You are commenting as:') }}
                                                    <strong>{{ request()->user()->name }}</strong>
                                                </p>
                                            </div>
                                        @endif

                                        <div class="garcon-blog-form__full">
                                            <label class="visually-hidden" for="comment-field">{{ ___('Your comment...') }}</label>
                                            <textarea rows="5" id="comment-field" name="comment"
                                                      placeholder="{{ ___('Your comment...') }}"
                                                      required>{{ old('comment') }}</textarea>
                                            @error('comment')
                                                <span class="garcon-blog-form__error">{{ $message }}</span>
                                            @enderror

                                            {!! display_captcha() !!}
                                            @error('g-recaptcha-response')
                                                <span class="garcon-blog-form__error">{{ $message }}</span>
                                            @enderror

                                            <button type="submit" class="garcon-blog-form__submit">{{ ___('Submit') }}</button>
                                            <input type="hidden" name="comment_parent" id="comment_parent" value="0">
                                            <input type="hidden" name="comment_post_ID" value="{{ $blog->id }}" id="comment_post_ID">
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @else
                            <p class="garcon-blog-login-hint mt-3">
                                {{ ___('Please login to post a comment.') }}
                                <a href="{{ route('login') }}">ورود</a>
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script>
        (function () {
            var cancel = document.getElementById('cancel-comment-reply-link');
            var parent = document.getElementById('comment_parent');
            var respond = document.getElementById('respond');
            if (!cancel || !parent || !respond) return;

            document.querySelectorAll('.comment-reply-link').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var id = btn.getAttribute('data-commentid');
                    var below = document.getElementById(btn.getAttribute('data-belowelement'));
                    parent.value = id || '0';
                    cancel.style.display = '';
                    if (below && below.parentNode) {
                        below.parentNode.insertBefore(respond, below.nextSibling);
                    }
                    document.getElementById('comment-field')?.focus();
                });
            });

            cancel.addEventListener('click', function () {
                parent.value = '0';
                cancel.style.display = 'none';
                var comments = document.getElementById('comments');
                if (comments) comments.appendChild(respond);
            });
        })();
    </script>
@endpush
