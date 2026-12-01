<aside class="garcon-blog-aside" aria-label="جستجو و دسته‌بندی مجله">
    <div class="garcon-blog-widget">
        <form action="{{ route('blog.index') }}" method="GET" class="garcon-blog-search" role="search">
            <svg class="garcon-blog-search__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.7"/>
                <path d="m16.2 16.2 3.3 3.3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
            </svg>
            <label class="visually-hidden" for="garcon-blog-search">{{ ___('Search') }}</label>
            <input id="garcon-blog-search" type="search" name="search"
                   placeholder="{{ ___('Search') }}"
                   value="{{ request('search') ?? '' }}">
        </form>
    </div>

    <div class="garcon-blog-widget">
        <h2 class="garcon-blog-widget__title">{{ ___('Recent Blog') }}</h2>
        <ul class="garcon-blog-recent-list">
            @forelse ($recentBlogs as $recentBlog)
                <li>
                    <a class="garcon-blog-recent" href="{{ route('blog.single', [$recentBlog->id, $recentBlog->slug]) }}">
                        @if($settings->blog_banner && !empty($recentBlog->image))
                            <span class="garcon-blog-recent__thumb">
                                <img src="{{ asset('storage/blog/'.$recentBlog->image) }}" alt="" loading="lazy" decoding="async" width="128" height="104">
                            </span>
                        @endif
                        <span>
                            <span class="garcon-blog-recent__title">{{ $recentBlog->title }}</span>
                            <span class="garcon-blog-recent__date">{{ $recentBlog->created_at->diffForHumans() }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li><span class="text-muted">{{ ___('No articles found') }}</span></li>
            @endforelse
        </ul>
    </div>

    <div class="garcon-blog-widget">
        <h2 class="garcon-blog-widget__title">{{ ___('Categories') }}</h2>
        <ul class="garcon-blog-cat-list">
            @forelse ($blogCategories as $blogCategory)
                <li>
                    <a href="{{ route('blog.category', $blogCategory->slug) }}">
                        <span>{{ $blogCategory->title }}</span>
                        <span class="garcon-blog-cat-list__count">{{ $blogCategory->blogs_count }}</span>
                    </a>
                </li>
            @empty
                <li><span class="text-muted">{{ ___('No categories found') }}</span></li>
            @endforelse
        </ul>
    </div>

    @if(!empty($blogTags))
        <div class="garcon-blog-widget">
            <h2 class="garcon-blog-widget__title">{{ ___('Tags') }}</h2>
            <div class="garcon-blog-tags">
                @foreach($blogTags as $tag)
                    @if(!empty(trim($tag)))
                        <a href="{{ route('blog.tag', trim($tag)) }}">{{ trim($tag) }}</a>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</aside>
