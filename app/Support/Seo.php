<?php

namespace App\Support;

use Illuminate\Support\Str;

class Seo
{
    /** Safe for embedding inside <script type="application/ld+json">. */
    public static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** @param array<int, array{0: string, 1: ?string}> $crumbs */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => array_filter([
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ]))->all(),
        ];
    }

    /** Organization + WebSite (with sitelinks search box) for the homepage. */
    public static function site(): array
    {
        $social = collect(['social_facebook', 'social_instagram', 'social_x', 'social_youtube', 'social_linkedin'])
            ->map(fn ($k) => Cms::setting($k))->filter()->values()->all();

        $org = array_filter([
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => config('app.name'),
            'url' => url('/'),
            'logo' => asset('images/brand/icon-512.png'),
            'description' => 'Online marketplace to find, buy, rent and invest in property in India.',
            'email' => Cms::setting('contact_email'),
            'telephone' => Cms::setting('contact_phone'),
            'sameAs' => $social ?: null,
        ]);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $org,
                [
                    '@type' => 'WebSite',
                    '@id' => url('/').'#website',
                    'url' => url('/'),
                    'name' => config('app.name'),
                    'inLanguage' => 'en-IN',
                    'publisher' => ['@id' => url('/').'#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    }

    /** @param iterable<array{0: string, 1: string}> $pairs question, answer (answers may contain Markdown) */
    public static function faqPage(iterable $pairs): ?array
    {
        $items = collect($pairs)->map(fn ($p) => [
            '@type' => 'Question',
            'name' => trim(strip_tags($p[0])),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags(Cms::markdown($p[1])))],
        ])->values()->all();

        return $items ? ['@type' => 'FAQPage', 'mainEntity' => $items] : null;
    }

    /** @param iterable<string> $urls */
    public static function itemList(iterable $urls): ?array
    {
        $items = collect($urls)->values()->map(fn ($u, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $u])->all();

        return $items ? ['@type' => 'ItemList', 'itemListElement' => $items] : null;
    }

    /** robots.txt body. Private areas are blocked; public pages, CSS and images stay crawlable. */
    public static function robotsTxt(string $sitemapUrl): string
    {
        $disallow = ['/admin', '/dashboard', '/profile', '/listings', '/billing', '/checkout', '/enquiries', '/leads', '/requirements', '/saved', '/notifications',
            '/verification', '/login', '/register', '/password', '/search', '/compare', '/go/'];

        return implode("\n", array_merge(['User-agent: *'], array_map(fn ($p) => "Disallow: {$p}", $disallow),
            ['Allow: /uploads/properties/', 'Allow: /css/', 'Allow: /images/', '', "Sitemap: {$sitemapUrl}", '']));
    }

    /** Plain-text excerpt for meta descriptions. */
    public static function excerpt(?string $text, int $limit = 155): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $text))), $limit);
    }
}
