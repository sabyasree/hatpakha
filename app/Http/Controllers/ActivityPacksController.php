<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\ActivityPacks;
use App\Support\Ads;
use App\Support\Printables;
use App\Support\Url;

/**
 * Free printable activity packs in English (App\Support\ActivityPacks): the hub /printable-activities/ and one page per
 * occasion. The sheets are drawn in the reader's browser; the server sends the pack's words and the reading part.
 */
class ActivityPacksController extends Controller
{
    public function hub()
    {
        $url = ActivityPacks::url();
        $packs = array_map(fn ($s) => ActivityPacks::load($s), ActivityPacks::slugs());
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', \App\Support\KidsHub::url()], ['Activity packs', $url]];   // the bar lights Kids here, so the trail says so too
        $seo = new Seo(title: 'Printable Activity Sheets for Kids: Free Packs', usa: true,
            description: 'Free printable activity packs for every season and holiday: word search, maze, color by number, secret code and coloring page. Black and white, no sign-up.',
            canonical: $url, image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs($crumbs),
                ['@type' => 'ItemList', 'itemListElement' => array_map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => ActivityPacks::url($p['slug']), 'name' => $p['h1']], $packs, array_keys($packs))]]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line

        return view('packs.hub', ['seo' => $seo, 'crumbs' => $crumbs, 'packs' => array_column($packs, null, 'slug')]);
    }

    public function show(string $slug)
    {
        abort_unless(in_array($slug, ActivityPacks::slugs(), true), 404);
        $p = ActivityPacks::load($slug);
        $url = ActivityPacks::url($slug);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', \App\Support\KidsHub::url()], ['Activity packs', ActivityPacks::url()], [$p['name'], $url]];
        $seo = new Seo(title: $p['title'], description: $p['description'], canonical: $url, usa: true,
            image: ActivityPacks::shareImage($slug),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($p['h1'], $url, $p['description'], '', 'en'), JsonLd::faq($p['faq'])]);
        $this->english();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => 'Activity pack', 'name' => $p['h1'], 'image' => \App\Support\PinterestPrintables::picture($slug)]);   // D488: trust line, facts, LearningResource

        return view('packs.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $slug]);
    }

    /** These pages are in English, for readers in the USA: English labels, the English footer, ads allowed. */
    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
    }
}
