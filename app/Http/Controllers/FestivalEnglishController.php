<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\FestivalEnglish;
use App\Support\FestivalPlan;
use App\Support\Url;
use Carbon\CarbonImmutable;

/**
 * D359: Bengali festivals in English: /festivals/ (every festival with checked dates) and /festivals/{slug}-{year}/,
 * the English twin of /janun/puja/{slug}-{year}/ (hreflang both ways). Same checked times (D302/D308), English words.
 */
class FestivalEnglishController extends Controller
{
    public function index()
    {
        $pages = FestivalPlan::livePages();
        abort_if($pages->isEmpty(), 404);
        $items = $pages->map(function ($p) {
            $day = FestivalPlan::yearRows($p[0], $p[1])?->pluck('day')->filter()->min();

            return ['key' => $p[0], 'year' => $p[1], 'name' => FestivalPlan::PAGES[$p[0]][1], 'day' => $day ? CarbonImmutable::parse($day->toDateString()) : null,
                'url' => FestivalEnglish::url($p[0], $p[1])];
        })->groupBy('year');
        $url = FestivalEnglish::url();
        $seo = new Seo(title: 'Bengali Festivals: Dates and Puja Times in Your Time Zone',
            description: 'Dates of Durga Puja, Kali Puja, Saraswati Puja, Poila Boishakh and other Bengali festivals, with tithi times for India, Bangladesh, the UK, the US, Canada and Australia.',
            image: asset('images/og/card-puja.jpg'), lang: 'en', alternates: ['bn' => Url::to('/janun/puja')],
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Bengali festivals', $url]])]);
        Ads::allow();

        return view('festivals.index', compact('items', 'seo'));
    }

    public function show(string $festival)
    {
        abort_unless(preg_match('/^([a-z-]+)-(\d{4})$/', $festival, $m), 404);
        $key = collect(FestivalPlan::PAGES)->search(fn ($p) => $p[0] === $m[1]);
        $year = (int) $m[2];
        $rows = $key ? FestivalPlan::yearRows($key, $year) : null;
        abort_unless($rows, 404);
        $en = FestivalPlan::PAGES[$key][1];
        $day = $rows->pluck('day')->filter()->min();
        $day = $day ? CarbonImmutable::parse($day->toDateString()) : null;
        $timed = $rows->filter(fn ($t) => $t->starts_at)->values();
        $first = $timed->first();
        $url = FestivalEnglish::url($key, $year);
        $title = $en.' '.$year;
        $when = $day ? FestivalEnglish::show($day, false) : '';
        $seo = new Seo(title: $title.' Date & Time: When Is '.$en.' in '.$year.'?',
            description: $title.($when ? ' falls on '.$when : '').'. '.($first ? FestivalEnglish::label($first->label).' times for India, Bangladesh, the UK, the US, Canada and Australia. ' : '').'What the festival is and how Bengalis celebrate it.',
            image: asset('images/og/card-puja.jpg'), lang: 'en', alternates: ['bn' => FestivalPlan::pageUrl($key, $year)],
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Bengali festivals', FestivalEnglish::url()], [$title, $url]]),
                JsonLd::festivalPage($title.': date and time', $url, $rows->max('updated_at'), lang: 'en')]);
        Ads::allow();
        $years = FestivalPlan::livePages()->filter(fn ($p) => $p[0] === $key)->pluck(1)->values();
        $others = FestivalPlan::livePages()->filter(fn ($p) => $p[1] === $year && $p[0] !== $key)->values();

        return view('festivals.show', compact('key', 'year', 'rows', 'timed', 'first', 'en', 'title', 'day', 'years', 'others', 'seo'));
    }
}
