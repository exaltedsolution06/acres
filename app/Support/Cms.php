<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Testimonial;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Small read helpers used by the public views. */
class Cms
{
    public static function setting(string $name): ?string
    {
        return app(SettingsService::class)->get($name);
    }

    /** Markdown to HTML. Raw HTML in the source is stripped and unsafe links are refused. */
    public static function markdown(?string $text): string
    {
        return Str::markdown((string) $text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function footerPages()
    {
        return Cache::remember('cms.footer_pages', 600, fn () => Page::published()->where('show_in_footer', true)->orderBy('sort_order')->get(['title', 'slug']));
    }

    public static function banners(string $placement, int $limit = 1)
    {
        return Banner::active()->where('placement', $placement)->inRandomOrder()->limit($limit)->get();
    }

    public static function testimonials(int $limit = 6)
    {
        return Testimonial::where('is_active', true)->orderBy('sort_order')->limit($limit)->get();
    }

    public static function latestPosts(int $limit = 3)
    {
        return BlogPost::published()->orderByDesc('published_at')->limit($limit)->get();
    }

    public static function forgetCaches(): void
    {
        Cache::forget('cms.footer_pages');
    }
}
