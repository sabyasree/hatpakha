<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\NameEnglish;
use App\Support\NamePlan;
use App\Support\Url;

/** US readers plan, item 3: the checked Bengali baby names (D316) in English, by the English first letter (App\Support\NameEnglish). */
class NameEnglishController extends Controller
{
    public function index()
    {
        $pages = NameEnglish::pages();
        abort_if($pages->isEmpty(), 404);
        $url = NameEnglish::url();
        $total = $pages->sum(fn ($e) => count($e['names']));
        $seo = new Seo(title: 'Bengali Baby Names with Meanings: Boys and Girls',
            description: $total.' Bengali names for boys and girls, A to Z, each with its Bengali spelling, English meaning and origin. Every meaning is checked in two dictionaries.',
            image: asset('images/og/card-janun.jpg'), lang: 'en', alternates: ['bn' => Url::to('/janun/names')],
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Bengali baby names', $url]])]);
        Ads::allow();

        return view('names-en.index', compact('pages', 'total', 'seo'));
    }

    public function show(string $page)
    {
        abort_unless(preg_match('/^(boy|girl)-names-([a-z])$/', $page, $m), 404);
        $pages = NameEnglish::pages();
        $e = $pages->get($m[1].'|'.$m[2]);
        abort_unless($e, 404);
        [$gender, $letter, $names, $main] = [$e['gender'], $e['letter'], $e['names'], $e['main']];
        $url = NameEnglish::url($gender, $letter);
        $title = NameEnglish::title($gender, $letter);
        $twin = NameEnglish::twinOf($main, $pages);
        $gEn = strtolower(NamePlan::GENDERS[$gender][1]);
        $seo = new Seo(title: $title,
            description: count($names).' Bengali '.$gEn.' names starting with '.strtoupper($letter).', with Bengali spelling, English meaning and origin: '
                .collect($names)->take(5)->pluck('roman')->implode(', ').'. Every meaning is checked in two dictionaries.',
            image: asset('images/og/card-janun.jpg'), lang: 'en', alternates: $twin && $twin[2] ? ['bn' => $main->url()] : [],
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Bengali baby names', NameEnglish::url()], [$title, $url]]),
                JsonLd::festivalPage($title, $url, collect($names)->max(fn ($n) => $n['from']->checked_at), lang: 'en'),
                JsonLd::nameList($title, $url, $names, 'en')]);
        Ads::allow();
        $sources = collect($names)->pluck('from')->unique('id')->sortBy(fn ($p) => array_search($p->letter, array_keys(NamePlan::LETTERS), true))->values();
        $same = $pages->where('gender', $gender)->values();
        $other = $pages->get(($gender === 'boy' ? 'girl' : 'boy').'|'.$letter);

        return view('names-en.show', compact('gender', 'letter', 'names', 'title', 'sources', 'same', 'other', 'seo'));
    }
}
