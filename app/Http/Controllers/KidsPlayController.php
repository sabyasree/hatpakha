<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\KidsHub;
use App\Support\KidsPlay;
use App\Support\KidsPreviews;
use App\Support\Printables;
use App\Support\Url;

/**
 * The print-and-play pages for children in English (App\Support\KidsPlay, D483): dice mats, the one-sheet mini-book,
 * clip cards, dot marker pages, report frames, I-spy sheets, the paper fortune teller, mystery pictures and the board
 * game. The sheets are drawn in the reader's browser; the server sends the page's words and controls. Nothing typed on
 * these pages comes back to the server: there is no form and no POST.
 */
class KidsPlayController extends Controller
{
    public function show(string $slug)
    {
        abort_unless(in_array($slug, KidsPlay::slugs(), true), 404);
        $p = KidsPlay::load($slug);
        $url = KidsPlay::url($slug);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], [$p['short'], $url]];
        // the choices the page lists under the tool, each a section of the page with its own address
        $choices = array_map(fn ($t) => ['name' => $t['h'], 'url' => $url.'#'.$t['id']], $p['topics']);
        $seo = new Seo(title: $p['title'], description: $p['description'], canonical: $url, usa: true,
            image: KidsPreviews::share($slug) ?? asset('images/og/card-english.jpg'),   // the picture of this page's own sheet, when it has been made
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($p['h1'], $url, $p['description'], '', 'en'), JsonLd::listPage($p['topicsTitle'], $url, $p['topicsLead'], $choices), JsonLd::faq($p['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => 'Activity sheet', 'name' => $p['h1']]);   // D488: trust line, facts, LearningResource

        return view('learn-sheets.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $slug, 'catalogue' => KidsPlay::class]);
    }
}
