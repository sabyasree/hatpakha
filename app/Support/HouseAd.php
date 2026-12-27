<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Post;
use App\Models\Serial;
use Illuminate\Support\Facades\Cache;

/**
 * D523 (owner: "I want one page of issues - which will have properly advertise what is there in hatpakha"): the one
 * page every issue carries that says what Hatpakha has beyond this issue: on the issue's page, in the page-turning
 * magazine, in the printed A5 book (one page, black and white) and in the e-book. A magazine's own house page, not a
 * link list. Real content only: the six doors with their names, lines and hubs come from App\Support\Doors (so they
 * match the menu word for word), the numbers are counted when the page is drawn (the same counts as
 * /hatpakhay-ki-ache/ and the খেলাঘর), and a number that is zero is not shown.
 */
final class HouseAd
{
    public const KICKER = 'এই সংখ্যার বাইরেও';

    public const TITLE = 'হাতপাখায় আরও যা আছে';

    /** The line the home page's doors carry (partials/home-doors). */
    public const LINE = 'পড়া, লেখা, খেলা, শেখা, ছাপা। পড়া ও লেখা প্রকাশ বিনামূল্যে, ২০১২ থেকে।';

    /** Published pieces, writers with a published piece, live serials: counted once a day (the cache /hatpakhay-ki-ache/ reads). @return array{0:int,1:int,2:int} */
    public static function counts(): array
    {
        return Cache::remember('hp.features.counts', 86400, fn () => [
            Post::published()->count(),
            Author::where('published_count', '>', 0)->count(),
            Serial::live()->count(),
        ]);
    }

    /** An address as it is printed: always the magazine's own name, whatever server draws the page. */
    public static function addr(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return 'hatpakha.com'.($path !== '' ? '/'.$path : '');
    }

    /**
     * Everything the page shows.
     *
     * @return array{kicker:string,title:string,line:string,facts:list<array{0:string,1:string}>,doors:list<array{key:string,name:string,line:string,url:string,all:string,addr:string,fact:?string}>,submit:array{0:string,1:string,2:string},tour:array{0:string,1:string,2:string},english:array{0:string,1:string,2:string}}
     */
    public static function data(): array
    {
        [$pieces, $writers, $serials] = rescue(fn () => self::counts(), [0, 0, 0], false);
        $games = rescue(fn () => count(Arcade::ready()), 0, false);
        // Bengali digits always (the page is also printed), as on the cover
        $n = fn (int $v) => IssueCover::bn(number_format($v));
        $fact = [
            'read' => $pieces > 0 ? $n($pieces).'টি লেখা'.($serials > 0 ? ' · '.$n($serials).'টি ধারাবাহিক' : '') : null,
            'write' => $writers > 0 ? $n($writers).' জন লেখকের লেখা বেরিয়েছে' : null,
            'play' => $games > 0 ? $n($games).'টি খেলা' : null,
        ];
        $doors = array_map(fn (array $d) => ['key' => $d['key'], 'name' => $d['name'], 'line' => $d['line'], 'url' => $d['url'], 'all' => $d['all'],
            'addr' => self::addr($d['url']), 'fact' => $fact[$d['key']] ?? null], Doors::list('bn'));
        $link = fn (string $label, string $url) => [$label, $url, self::addr($url)];

        return [
            'kicker' => self::KICKER, 'title' => self::TITLE, 'line' => self::LINE,
            // the three numbers a first-time reader can take in at a glance; each only when it is more than nothing
            'facts' => array_values(array_filter([
                $pieces > 0 ? [$n($pieces), 'টি লেখা'] : null,
                $writers > 0 ? [$n($writers), 'জন লেখক'] : null,
                $games > 0 ? [$n($games), 'টি খেলা'] : null,
            ])),
            'doors' => $doors,
            'submit' => $link(Doors::nav('/submit'), Url::to('/submit')),
            'tour' => $link(Doors::nav('/hatpakhay-ki-ache'), Url::to('/hatpakhay-ki-ache')),
            'english' => $link('English pages', EnglishMenu::englishHome()),
        ];
    }
}
