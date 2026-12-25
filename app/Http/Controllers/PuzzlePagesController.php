<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Printables;
use App\Support\PuzzlePages;
use App\Support\Url;

/**
 * The stand-alone puzzle pages in English (App\Support\PuzzlePages): printable mazes, color by number and the word
 * scramble maker. The sheets are drawn in the reader's browser; the server sends the page's words and, for the color
 * page, the pictures. Nothing typed on these pages comes back to the server: there is no form and no POST.
 */
class PuzzlePagesController extends Controller
{
    public function show(string $slug)
    {
        abort_unless(in_array($slug, PuzzlePages::SLUGS, true), 404);
        $t = Printables::LIST[$slug];
        $c = Printables::content($slug);
        $w = $c['words'];
        $url = PuzzlePages::url($slug);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', \App\Support\KidsHub::url()], [$t['short'], $url]];   // the bar lights Kids here, so the trail says so too
        $seo = new Seo(title: $w['title'], description: $w['description'], canonical: $url, usa: true,
            image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($t['name'], $url, $t['what'], '', 'en'), JsonLd::faq($c['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => 'Puzzle', 'name' => $t['name']]);   // D488: trust line, facts, LearningResource

        return view('puzzles.'.$slug, ['seo' => $seo, 'slug' => $slug, 'tool' => $t, 'crumbs' => $crumbs, 'w' => $w] + $c);
    }
}
