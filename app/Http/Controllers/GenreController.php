<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Genres;
use App\Support\Url;

/**
 * D435: a genre page (/premer-golpo/, /bhuter-golpo/…): the serials of one kind, their newest episodes and single
 * stories of that kind from the archive. Words and matching live in App\Support\Genres; nothing here is invented.
 */
class GenreController extends Controller
{
    public function __invoke(string $slug)
    {
        abort_unless($genre = Genres::get($slug), 404);

        // running serials first (newest episode first), then paused and finished ones
        $serials = Genres::serials($slug)->withCount(['episodes as live_count' => fn ($q) => $q->published()])->get()
            ->sortBy(fn ($s) => ['active' => 0, 'paused' => 1][$s->status] ?? 2)->values();
        $first = Post::published()->whereIn('serial_id', $serials->pluck('id'))->where('episode_no', 1)->get()->keyBy('serial_id');
        $episodes = $serials->isEmpty() ? collect() : Post::published()->with('serial')->whereIn('serial_id', $serials->pluck('id'))
            ->whereNotNull('episode_no')->latest('published_at')->limit(Genres::EPISODES)->get();
        $stories = Genres::stories($slug)->with(['authors', 'section'])->limit(Genres::STORIES)->get();

        $empty = $serials->isEmpty() && $stories->isEmpty();
        $modified = $episodes->first()?->published_at ?? $stories->max('published_at');
        $faq = Genres::faq($slug);
        $pic = $serials->map->picture()->filter()->first();

        $seo = new Seo(
            title: $genre['title'],
            description: $genre['description'],
            canonical: $genre['url'],
            noindex: $empty,   // a page with nothing to read stays out of Google
            image: $pic ? asset($pic['path']) : null,
            jsonLd: [
                JsonLd::genre($genre, $serials, $modified?->toAtomString()),
                JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['ধারাবাহিক', Url::to('/dharabahik')], [$genre['name'], $genre['url']]]),
                JsonLd::faq($faq),
            ],
            shareTitle: $genre['h1'].' | হাতপাখা',
        );
        if (! $empty) {
            \App\Support\Ads::allow();   // D111: lists with pieces carry ads; an empty page never
        }

        return view('genre', compact('genre', 'serials', 'first', 'episodes', 'stories', 'faq', 'seo', 'empty'));
    }
}
