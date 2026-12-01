<li id="li-comment-{{ $blogComment->id }}"
    @if($level > 1) class="children-{{ $level }}" @endif>
    <div class="garcon-blog-comment" id="comment-{{ $blogComment->id }}">
        <div class="garcon-blog-comment__avatar">
            <img
                src="{{ asset('storage/profile/'.($blogComment->user ? $blogComment->user->image : 'default_user.png')) }}"
                alt="{{ $blogComment->name }}"
                width="88"
                height="88"
                loading="lazy"
                decoding="async">
        </div>
        <div class="garcon-blog-comment__body">
            <div class="garcon-blog-comment__head">
                <h4 class="garcon-blog-comment__name">{{ $blogComment->name }}</h4>
                <time class="garcon-blog-comment__date" datetime="{{ $blogComment->created_at?->toDateString() }}">
                    {{ date_formating($blogComment->created_at) }}
                </time>
                @if($level < 3)
                    <button type="button"
                            class="garcon-blog-comment__reply comment-reply-link"
                            data-commentid="{{ $blogComment->id }}"
                            data-postid="{{ $blog_id }}"
                            data-belowelement="comment-{{ $blogComment->id }}"
                            data-respondelement="respond">
                        {{ ___('Reply') }}
                    </button>
                @endif
            </div>
            <p class="garcon-blog-comment__text">{{ $blogComment->comment }}</p>
        </div>
    </div>
</li>
@if($blogComment->replies)
    @foreach($blogComment->replies as $reply)
        @if($reply->active == 1)
            @include('landing.blog.comment', [
                'blog_id' => $blog_id,
                'blogComment' => $reply,
                'level' => $level + 1
            ])
        @endif
    @endforeach
@endif
