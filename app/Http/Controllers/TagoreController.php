<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Gitanjali;
use App\Support\Url;

/**
 * Study pages for Tagore's own English Gitanjali (Song Offerings, 1912), in English: a hub and one page per poem, with the
 * exact text (App\Support\Gitanjali), a summary, line-by-line meaning, themes and devices, and school-style questions.
 * Ads only below the poem and its summary (D111: never on the first screen, never inside a poem).
 */
class TagoreController extends Controller
{
    private static function crumbs(array $more = []): array
    {
        return array_merge([['Hatpakha', Url::to('/')], ['Gitanjali by Tagore', Gitanjali::url()]], $more);
    }

    public function index()
    {
        $url = Gitanjali::url();
        $seo = new Seo(title: 'Tagore Poems in English: Gitanjali Summaries & Meanings', usa: true,
            description: 'Rabindranath Tagore\'s own English Gitanjali (Song Offerings, 1912): the best-known poems in full, with summary, line-by-line meaning, themes and questions.',
            jsonLd: [JsonLd::breadcrumbs(self::crumbs()), JsonLd::learningResource('Gitanjali by Rabindranath Tagore: study notes', $url, 'Gitanjali (Song Offerings) by Rabindranath Tagore', 'Full text, summaries and meanings of poems from Tagore\'s English Gitanjali.', 'en')
                + ['about' => JsonLd::gitanjali()],
                ...array_filter([JsonLd::itemList(array_map(fn ($n) => ['name' => Gitanjali::POEMS[$n]['name'].' (Gitanjali '.$n.')', 'url' => Gitanjali::url(Gitanjali::POEMS[$n]['slug'])], array_keys(Gitanjali::POEMS)), 'Poems from Gitanjali')])]);   // D482
        Ads::allow();

        return view('tagore.index', ['poems' => Gitanjali::POEMS, 'seo' => $seo]);
    }

    public function show(string $slug)
    {
        $n = Gitanjali::number($slug);
        abort_unless($n, 404);
        $p = Gitanjali::POEMS[$n];
        $url = Gitanjali::url($slug);
        $seo = new Seo(title: Gitanjali::title($n), usa: true, type: 'article',
            description: '"'.$p['name'].'", Gitanjali poem '.$n.' by Rabindranath Tagore: full text, summary, line-by-line meaning, themes and questions.',
            jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Poem '.$n, $url]])),
                JsonLd::learningResource($p['name'].' (Gitanjali '.$n.'): summary and meaning', $url, 'Gitanjali poem '.$n.' by Rabindranath Tagore', $p['about'], 'en')
                    + ['about' => JsonLd::gitanjali($n, $p['first'])],
                JsonLd::faq($p['qa'])]);
        Ads::allow();
        [$prev, $next] = Gitanjali::around($n);

        return view('tagore.poem', ['n' => $n, 'p' => $p, 'stanzas' => Gitanjali::stanzas($n), 'prev' => $prev, 'next' => $next, 'seo' => $seo]);
    }
}
