<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\ChartMakers;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\Url;

/**
 * The printable makers for parents and teachers (App\Support\ChartMakers): charts, a planner, a time table, certificates,
 * first-day signs, name tags, labels and bookmarks. The sheets are drawn in the reader's browser; the server sends the
 * page's words and its fields. Nothing typed on these pages comes back to the server: there is no form and no POST.
 */
class ChartMakersController extends Controller
{
    public function show(string $slug)
    {
        abort_unless(isset(ChartMakers::PAGES[$slug]), 404);
        $p = ChartMakers::load($slug);
        $url = ChartMakers::url($slug);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], [$p['title'], $url]];
        $seo = new Seo(title: $p['seoTitle'], description: $p['description'], canonical: $url, usa: true,
            image: \App\Support\KidsPreviews::share($slug) ?? asset('images/og/card-english.jpg'),   // the picture of this page's own sheet, when it has been made
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($p['h1'], $url, $p['description'], '', 'en'), JsonLd::faq($p['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => 'Printable chart', 'name' => $p['h1']]);   // D488: trust line, facts, LearningResource

        return view('chart.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $slug]);
    }
}
