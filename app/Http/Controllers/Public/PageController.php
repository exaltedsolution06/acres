<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Cms;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $page = Page::published()->where('slug', $slug)->first();

        // An old address of a renamed page: apply the saved redirect, else 404.
        if (! $page) {
            return app(FallbackController::class)($request);
        }

        $html = Cms::markdown($page->body);

        return view('cms.page', [
            'page' => $page, 'html' => $html,
            'seo' => [
                'title' => ($page->meta_title ?: $page->title).' | '.config('app.name'),
                'description' => $page->meta_description ?: Str::limit(trim(strip_tags($html)), 155),
                'canonical' => route('pages.show', $page->slug),
            ],
            'crumbs' => [['Home', url('/')], [$page->title, null]],
        ]);
    }
}
