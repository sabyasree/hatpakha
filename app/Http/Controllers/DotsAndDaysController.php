<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\DotsAndDays;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\Url;

/**
 * The dot-to-dot page and the two national-day drawing pages of India (App\Support\DotsAndDays). The sheets are drawn in
 * the reader's browser; the server sends the page's words and the pictures. There is no form and no POST: nothing comes
 * back to the server from these pages.
 */
class DotsAndDaysController extends Controller
{
    public function show(string $slug)
    {
        abort_unless(isset(DotsAndDays::PAGES[$slug]), 404);
        $p = DotsAndDays::load($slug);
        $url = DotsAndDays::url($slug);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], [$p['title'], $url]];
        $india = $p['country'] === 'in';   // the two national-day pages are worded for India: English, og:locale en_IN
        $seo = new Seo(title: $p['seoTitle'].($india ? ' | Hatpakha' : ''), description: $p['description'], canonical: $url, lang: 'en', usa: ! $india,
            image: \App\Support\KidsPreviews::share($slug) ?? asset('images/og/card-english.jpg'),   // the picture of this page's own sheet, when it has been made
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($p['h1'], $url, $p['description'], '', 'en'), JsonLd::faq($p['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => 'Activity sheet', 'name' => $p['h1']]);   // D488: trust line, facts, LearningResource

        return view('dots.'.$p['kind'], ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $slug]);
    }
}
