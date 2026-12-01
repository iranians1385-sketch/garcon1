<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        abort_if(!config('settings.blog_enable'), 404);
        $this->activeTheme = active_theme();
        $this->blogView = 'landing.blog';
    }

    /**
     * Display the page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $page_limit = config('settings.blog_page_limit', 8);
        $isSearch = filled(request()->input('search'));

        if ($isSearch) {
            $search = request()->input('search');
            $blogs = Blog::with(['user', 'categories'])->where('status', 'publish')
                ->where(function ($query) use ($search) {
                    $query->where('title', 'like', '%' . $search . '%')
                        ->orWhere('tags', 'like', '%' . $search . '%');
                })
                ->orderbyDesc('id')
                ->paginate($page_limit);

            $blogs->appends(['search' => $search]);

            return view($this->blogView . '.index', [
                'blogs' => $blogs,
                'title' => 'جستجو: ' . $search,
                'metaDescription' => 'نتایج جستجو در مجله گارسون برای «' . $search . '».',
                'metaKeywords' => $search,
                'seoType' => 'search',
                'canonicalUrl' => localized_route('blog.index'),
                'robots' => 'noindex, follow',
            ]);
        }

        $blogs = Blog::with(['user', 'categories'])->where('status', 'publish')->orderbyDesc('id')->paginate($page_limit);

        // Empty magazine has no indexable value yet — keep URL live but noindex until content exists.
        $robots = $blogs->total() > 0 ? 'index, follow' : 'noindex, follow';

        return view($this->blogView . '.index', [
            'blogs' => $blogs,
            'seoType' => 'index',
            'metaDescription' => 'مجله گارسون؛ راهنماها و نکات مدیریت کافه و رستوران، منوی دیجیتال، سفارش‌گیری و رشد مجموعه.',
            'metaKeywords' => 'مجله گارسون, منوی دیجیتال, مدیریت رستوران, باشگاه مشتریان',
            'canonicalUrl' => $blogs->currentPage() > 1
                ? $blogs->url($blogs->currentPage())
                : localized_route('blog.index'),
            'robots' => $robots,
        ]);
    }

    /**
     * Display single blog page
     *
     * @param  int  $id
     * @param  string|null  $slug
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function single($id, $slug = null)
    {
        $blog = Blog::with(['user', 'categories'])->where('status', 'publish')->findOrFail($id);

        $expectedSlug = (string) ($blog->slug ?? '');
        if ($expectedSlug !== '' && $slug !== $expectedSlug) {
            return redirect()->route('blog.single', [$blog->id, $expectedSlug], 301);
        }

        $blog->tags = array_values(array_filter(array_map('trim', explode(',', (string) $blog->tags))));

        $blogComments = BlogComment::with(['user', 'replies' => function ($q) {
            $q->with('user')->where('active', '1')
                ->orderbyDesc('created_at');
        }])
            ->where('blog_id', $blog->id)
            ->where('active', '1')
            ->where('parent', 0)
            ->orderbyDesc('created_at')
            ->paginate(20);

        return view($this->blogView . '.single', compact(
            'blog',
            'blogComments',
        ));
    }

    /**
     * Display the tag page
     *
     * @param  string  $slug
     * @return \Illuminate\Contracts\View\View
     */
    public function tag($slug)
    {
        $page_limit = config('settings.blog_page_limit', 8);
        $tag = trim(urldecode($slug));

        $blogs = Blog::with(['user', 'categories'])
            ->where('status', 'publish')
            ->where('tags', 'like', '%' . $tag . '%')
            ->orderbyDesc('id')
            ->paginate($page_limit);

        $title = ___('Tag: :tag_name', ['tag_name' => $tag]);
        $canonicalUrl = $blogs->currentPage() > 1
            ? $blogs->url($blogs->currentPage())
            : localized_route('blog.tag', $tag);

        return view($this->blogView . '.index', [
            'title' => $title,
            'blogs' => $blogs,
            'seoType' => 'tag',
            'filterLabel' => $tag,
            'metaDescription' => 'مقالات مجله گارسون با برچسب «' . $tag . '»؛ راهنما و نکات عملی مدیریت کافه و رستوران.',
            'metaKeywords' => $tag . ', مجله گارسون, مدیریت رستوران',
            'canonicalUrl' => $canonicalUrl,
            'robots' => 'index, follow',
        ]);
    }

    /**
     * Display the category page
     *
     * @param  string  $slug
     * @return \Illuminate\Contracts\View\View
     */
    public function category($slug)
    {
        $page_limit = config('settings.blog_page_limit', 8);
        $category = BlogCategory::where('slug', $slug)->first();
        if (!$category) {
            abort(404);
        }

        $blogs = $category->blogs()->with(['user', 'categories'])->where('status', 'publish')->orderbyDesc('id')->paginate($page_limit);
        $title = ___('Category: :category_name', ['category_name' => $category->title]);
        $canonicalUrl = $blogs->currentPage() > 1
            ? $blogs->url($blogs->currentPage())
            : localized_route('blog.category', $category->slug);

        return view($this->blogView . '.index', [
            'title' => $title,
            'blogs' => $blogs,
            'seoType' => 'category',
            'filterLabel' => $category->title,
            'category' => $category,
            'metaDescription' => 'مقالات دسته «' . $category->title . '» در مجله گارسون؛ راهنماهای عملی برای کافه و رستوران.',
            'metaKeywords' => $category->title . ', مجله گارسون, مدیریت رستوران',
            'canonicalUrl' => $canonicalUrl,
            'robots' => 'index, follow',
        ]);
    }

    /**
     * Handle comment
     *
     * @param Request $request
     * @param  int  $id
     */
    public function comment(Request $request, $id)
    {
        /* Check if comment enabled */
        if (config('settings.blog_comment_enable')) {

            $rules = [
                'comment' => ['required', 'string'],
            ];
            if (!auth()->check()) {
                $rules['user_name'] = ['required', 'string'];
                $rules['user_email'] = ['required', 'email'];
            }

            $request->validate($rules + validate_recaptcha());

            $blog = Blog::where('status', 'publish')->findOrFail($id);

            if (auth()->check()) {
                $user_id = $request->user()->id;
                $name = $request->user()->name;
                $email = $request->user()->email;
            } else {
                $user_id = null;
                $name = $request->user_name;
                $email = $request->user_email;
            }

            if ($user_id && $request->user()->isAdmin()) {
                $approve = '1';
            } else {
                if (config('settings.blog_comment_approval') == 1) {
                    $approve = '0';
                } else if (config('settings.blog_comment_approval') == 2) {
                    if ($user_id) {
                        $approve = '1';
                    } else {
                        $approve = '0';
                    }
                } else {
                    $approve = '1';
                }
            }

            $create = BlogComment::create([
                'blog_id' => $blog->id,
                'user_id' => $user_id,
                'name' => $name,
                'email' => $email,
                'comment' => $request->comment,
                'active' => $approve,
                'parent' => $request->comment_parent
            ]);

            if ($create) {

                /* add admin notification */
                create_notification(___('New comment received'), 'new_comment', route('admin.blog.comments.index'));

                $comment_success = $approve ? ___("Comment is posted.") : ___("Comment is posted, wait for the reviewer to approve.");
                quick_alert_success($comment_success);
                return back();
            }
        }

        quick_alert_error(___('Unexpected error'));
        return back();
    }
}
