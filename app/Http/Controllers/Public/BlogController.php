<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Support\Cms;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $posts = BlogPost::published()->orderByDesc('published_at')->paginate(9);
        $page = $posts->currentPage();

        return view('cms.blog-index', [
            'posts' => $posts,
            'seo' => [
                'title' => 'Blog'.($page > 1 ? " - Page {$page}" : '').' | '.config('app.name'),
                'description' => 'Guides, market news and tips for buying, renting and selling property.',
                'canonical' => $page > 1 ? route('blog.index', ['page' => $page]) : route('blog.index'),
            ],
            'crumbs' => [['Home', url('/')], ['Blog', null]],
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->first();

        // An old address of a renamed post: apply the saved redirect, else 404.
        if (! $post) {
            return app(FallbackController::class)($request);
        }

        $html = Cms::markdown($post->body);
        $canonical = route('blog.show', $post->slug);
        $description = $post->meta_description ?: ($post->excerpt ?: Str::limit(trim(strip_tags($html)), 155));

        return view('cms.blog-show', [
            'post' => $post, 'html' => $html,
            'related' => BlogPost::published()->where('id', '!=', $post->id)->orderByDesc('published_at')->limit(3)->get(),
            'seo' => ['title' => ($post->meta_title ?: $post->title).' | '.config('app.name'), 'description' => $description, 'canonical' => $canonical, 'og_image' => $post->coverUrl(), 'og_type' => 'article'],
            'jsonLd' => array_filter([
                '@context' => 'https://schema.org', '@type' => 'BlogPosting',
                'headline' => $post->title, 'description' => $description, 'mainEntityOfPage' => $canonical,
                'datePublished' => $post->published_at->toIso8601String(), 'dateModified' => $post->updated_at->toIso8601String(),
                'image' => $post->coverUrl(), 'author' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => url('/')],
                'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/brand/icon-512.png')]],
                'inLanguage' => 'en-IN',
            ]),
            'crumbs' => [['Home', url('/')], ['Blog', route('blog.index')], [$post->title, null]],
        ]);
    }
}
