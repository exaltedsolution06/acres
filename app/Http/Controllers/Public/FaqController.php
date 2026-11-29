<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Support\Cms;
use Illuminate\Support\Str;

class FaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        return view('cms.faq', [
            'groups' => $faqs->groupBy('category'),
            'seo' => ['title' => 'Frequently asked questions | '.config('app.name'), 'description' => 'Answers to common questions about listing, searching, plans and payments.', 'canonical' => route('faq.index')],
            'jsonLd' => $faqs->isEmpty() ? null : [
                '@context' => 'https://schema.org', '@type' => 'FAQPage',
                'mainEntity' => $faqs->map(fn ($f) => [
                    '@type' => 'Question', 'name' => $f->question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => Str::limit(trim(strip_tags(Cms::markdown($f->answer))), 1000)],
                ])->values()->all(),
            ],
            'crumbs' => [['Home', url('/')], ['FAQ', null]],
        ]);
    }
}
