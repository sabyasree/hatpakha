<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\KidsDoor;
use App\Support\Printables;

/**
 * D488: /about-these-printables/, "About these printables": who makes the English printables, how they may be used
 * (home, classroom, daycare; no resale, no re-hosting of the files), where the ads are, and how the optional e-mail
 * list works. Plain English, true statements only (the page's words: resources/kids/terms.php). The trust line under
 * every printable's intro links here, and each sheet's structured data names this page as its license.
 * No ads on this page: it is a page of terms, not a tool.
 */
class PrintableTermsController extends Controller
{
    public function __invoke()
    {
        $w = require resource_path('kids/terms.php');
        $url = KidsDoor::termsUrl();
        $crumbs = [KidsDoor::root(), ['Free Printables', Printables::url()], ['About these printables', $url]];
        $seo = new Seo(title: $w['title'], description: $w['description'], canonical: $url, usa: true, image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::faq($w['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        request()->attributes->set(KidsDoor::MARK, ['kind' => 'terms', 'facts' => [], 'quiet' => true]);   // a page of the kids door (its footer and doors), without the line that links here

        return view('kids.terms', ['seo' => $seo, 'crumbs' => $crumbs, 'w' => $w]);
    }
}
