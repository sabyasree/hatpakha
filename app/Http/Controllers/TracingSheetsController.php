<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\Tools;
use App\Support\TracingSheets;
use App\Support\Url;

/**
 * The tracing and script practice sheets (App\Support\TracingSheets): the alphabet set and its 26 letter pages, numbers
 * and the ten number pages, pre-writing lines, cutting practice, the Hindi varnamala, and the Bengali alphabet in English and in Bengali. The sheets are drawn in
 * the reader's browser; the server sends the page's words and the letters. There is no form and no POST.
 */
class TracingSheetsController extends Controller
{
    /** The page's own name at the end of the breadcrumb (sentence case, short): Hatpakha › Free Printables › Kids › this. */
    private const CRUMB = [
        'alphabet-tracing-worksheets' => 'Alphabet tracing', 'number-tracing-worksheets' => 'Number tracing', 'pre-writing-worksheets' => 'Pre-writing lines',
        'cutting-practice-worksheets' => 'Cutting practice', 'hindi-varnamala-worksheets' => 'Hindi varnamala', 'bengali-alphabet-worksheets' => 'Bengali alphabet',
    ];

    public function show(string $slug)
    {
        abort_unless(isset(TracingSheets::KIND[$slug]), 404);
        $p = TracingSheets::load($slug);
        $bn = $slug === TracingSheets::BENGALI_BN;
        $url = TracingSheets::url($slug);
        $crumbs = $bn
            ? [['হাতপাখা', Url::to('/')], ['বাংলা টুলস', Tools::url()], ['বর্ণমালা লেখার পাতা', $url]]
            : [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], [self::CRUMB[$slug] ?? $p['h1'], $url]];
        $alternates = match ($slug) {   // the Bengali alphabet page in its two languages
            TracingSheets::BENGALI_EN => ['bn' => TracingSheets::url(TracingSheets::BENGALI_BN)],
            TracingSheets::BENGALI_BN => ['en' => TracingSheets::url(TracingSheets::BENGALI_EN)],
            default => [],
        };

        // D482: the two hubs list their pages (a page per letter, a page per number), in the order shown
        $list = match ($slug) {
            TracingSheets::ALPHABET => array_map(fn ($l) => ['name' => 'Letter '.strtoupper($l).' tracing worksheet', 'url' => TracingSheets::url(TracingSheets::letterSlug($l))], TracingSheets::letters()),
            TracingSheets::NUMBERS => array_map(fn ($n) => ['name' => 'Number '.$n.' worksheet', 'url' => TracingSheets::url(TracingSheets::numberSlug($n))], range(1, 10)),
            default => [],
        };

        return $this->page($p, $url, $crumbs, TracingSheets::forScript($slug), $bn, $alternates, $list);
    }

    public function letter(string $letter)
    {
        abort_unless(in_array($letter, TracingSheets::letters(), true), 404);
        $p = TracingSheets::letterPage($letter);
        $url = TracingSheets::url($p['slug']);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Alphabet tracing', TracingSheets::url(TracingSheets::ALPHABET)], ['Letter '.$p['letter'], $url]];
        $p['teaches'] = 'Writing the capital and small letter '.$p['letter'];

        return $this->page($p, $url, $crumbs, TracingSheets::forScript(TracingSheets::ALPHABET, strtoupper($letter)), false);
    }

    public function number(int $number)
    {
        abort_unless($number >= 1 && $number <= 10, 404);
        $p = TracingSheets::numberPage($number);
        $url = TracingSheets::url($p['slug']);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Number tracing', TracingSheets::url(TracingSheets::NUMBERS)], ['Number '.$number, $url]];

        return $this->page($p, $url, $crumbs, TracingSheets::forScript(TracingSheets::NUMBERS, null, $number), false);
    }

    private function page(array $p, string $url, array $crumbs, array $script, bool $bn, array $alternates = [], array $list = [])
    {
        $seo = new Seo(title: $p['title'], description: $p['description'], canonical: $url, usa: ! $bn, lang: $bn ? 'bn' : 'en',
            image: \App\Support\KidsPreviews::share(trim((string) parse_url($url, PHP_URL_PATH), '/')) ?? asset($bn ? 'images/og/card-learn.jpg' : 'images/og/card-english.jpg'), alternates: $alternates,   // the picture of this page's own sheet, when it has been made
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::learningResource($p['h1'], $url, $p['teaches'], $p['description'], $bn ? 'bn' : 'en'), JsonLd::faq($p['faq']), ...array_filter([JsonLd::itemList($list, $p['h1'])])]);
        if (! $bn) {   // English pages: English labels and the English footer
            app()->setLocale('en');
            request()->attributes->set('hp.usa-footer', true);
            \App\Support\KidsDoor::mark($seo, 'sheet', $p['slug'], ['type' => 'Worksheet', 'name' => $p['h1'], 'teaches' => $p['teaches']]);   // D488: trust line, facts; replaces the plainer LearningResource above
        }
        Ads::allow();

        return view('trace.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $p['slug'], 'script' => $script, 'bn' => $bn]);
    }
}
