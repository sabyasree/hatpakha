<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\Url;

/**
 * The children's section (App\Support\KidsHub): the landing page /kids/ and its hub pages by age, class and kind. Both
 * are catalogues of printable pages that exist elsewhere on the site; nothing is typed, stored or sent here. They are
 * written for adults (parents, teachers, daycare staff), so they carry the normal ads, between sections only.
 */
class KidsHubController extends Controller
{
    /** The landing page. The seasonal strip follows today's date (New York), which a test fixes with Carbon::setTestNow. */
    public function home()
    {
        $w = require resource_path('kids/home.php');
        $url = KidsHub::url();
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', $url]];
        $ages = KidsHub::ageRow();
        // D484: one list, each page once (App\Support\PrintableCards::landing), and the packs as a row of links
        $cards = \App\Support\PrintableCards::landing();
        $packs = array_values(array_filter(KidsHub::catalogue(), fn ($it) => $it['source'] === 'pack'));
        $hubs = array_map(fn ($s) => ['name' => KidsHub::HUBS[$s][1], 'url' => KidsHub::url($s)], KidsHub::liveHubs());
        // the list for search engines: the hubs first, then every page a card or a pack's link leads to, each once, in the page's order
        $listed = [];
        foreach ([...$hubs, ...array_map(fn ($c) => ['name' => $c['title'], 'url' => $c['url']], $cards), ...array_map(fn ($it) => ['name' => $it['title'], 'url' => $it['url']], $packs)] as $it) {
            if (! str_contains($it['url'], '#')) {   // a card that leads to a place on another page is not a page of its own
                $listed[$it['url']] ??= ['name' => $it['name'], 'url' => $it['url']];
            }
        }
        $seo = new Seo(title: $w['title'], description: $w['description'], canonical: $url, usa: true, image: \App\Support\KidsPreviews::share(KidsHub::HOME) ?? asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::listPage($w['h1'], $url, $w['description'], array_values($listed)), JsonLd::faq($w['faq'])]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line

        return view('kids.home', [
            'seo' => $seo, 'crumbs' => $crumbs, 'w' => $w, 'ages' => $ages, 'season' => KidsHub::seasonal(now('America/New_York')),
            'cards' => $cards, 'packs' => $packs, 'hubs' => $hubs,
        ]);
    }

    /** A hub. One that has fewer than KidsHub::MIN real items today is not a page: 404. */
    public function hub(string $slug)
    {
        $h = KidsHub::hub($slug);
        abort_unless($h !== null, 404);
        // the teachers' hub sits beside Kids, not under it: Free Printables › Teacher printables
        $crumbs = $slug === 'teacher-printables'
            ? [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], [$h['name'], $h['url']]]
            : [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], [$h['name'], $h['url']]];
        $items = array_merge(...array_column($h['groups'], 'items'));
        $seo = new Seo(title: $h['title'], description: $h['description'], canonical: $h['url'], usa: true, image: \App\Support\KidsPreviews::share($h['slug']) ?? asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::listPage($h['h1'], $h['url'], $h['description'], array_map(fn ($it) => ['name' => $it['title'], 'url' => $it['url']], $items), $h['country'] === 'in' ? 'en-IN' : 'en'),
                JsonLd::faq($h['faq'])]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line
        // the other hubs: the same country's first, so an Indian page leads to Indian classes before US grades
        $siblings = [];
        foreach (KidsHub::liveHubs() as $s) {
            if ($s !== $slug) {
                $siblings[] = ['slug' => $s, 'name' => KidsHub::HUBS[$s][1], 'url' => KidsHub::url($s), 'country' => KidsHub::HUBS[$s][2], 'kind' => KidsHub::HUBS[$s][0]];
            }
        }
        usort($siblings, fn ($a, $b) => [$a['kind'] !== 'age', $a['country'] !== $h['country']] <=> [$b['kind'] !== 'age', $b['country'] !== $h['country']]);

        return view('kids.hub', ['seo' => $seo, 'crumbs' => $crumbs, 'h' => $h, 'siblings' => $siblings]);
    }

    /** These pages are in English: English labels, the English footer, ads allowed. */
    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
    }
}
