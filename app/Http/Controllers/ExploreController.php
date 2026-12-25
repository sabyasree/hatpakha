<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\DoorsMenu;
use App\Support\EnglishMenu;
use App\Support\Url;

/**
 * D487: /explore/, "What is on Hatpakha": the six doors of the site in English, each with a few pages that open today
 * (App\Support\DoorsMenu::english). The English header's "All of Hatpakha" and the phone's "All" sheet lead here; before
 * it an English reader had one link, "Bengali magazine", to a home page written in Bengali.
 */
class ExploreController extends Controller
{
    public function __invoke()
    {
        $url = Url::to(EnglishMenu::EXPLORE);
        $doors = DoorsMenu::english();
        $description = 'Everything on Hatpakha in one place: poems and stories in English, sending your own writing, daily word puzzles, Bengali lessons, free printables and pages for kids.';
        $seo = new Seo(
            title: 'What is on Hatpakha: read, write, play, learn Bengali, print',
            description: $description,
            canonical: $url,
            image: asset('images/og/card-english.jpg'),
            usa: true,
            jsonLd: [
                JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['What is on Hatpakha', $url]]),
                JsonLd::listPage('What is on Hatpakha', $url, $description, array_map(fn (array $d) => ['name' => $d['name'], 'url' => $d['url']], $doors), 'en'),
            ],
        );

        return view('explore', compact('seo', 'doors'));
    }
}
