<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\FirstLines;
use App\Support\Printables;
use App\Support\Url;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * First Lines (/first-lines/): the daily game of opening lines, in English, for readers in the USA (App\Support\FirstLines).
 * The pages are the same for every guest and carry no cookie (GuestPageCache); a player's guesses, streak and statistics
 * stay in their own browser. No account anywhere.
 */
class FirstLinesController extends Controller
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse/i';

    /** /first-lines/: the puzzle of the day (the New York day). */
    public function today()
    {
        return $this->show(FirstLines::today(), true);
    }

    /**
     * /first-lines/{number}/: a puzzle of a past day, to play, with its answer in the page. Today's number is today's page;
     * a number that has not come yet does not exist.
     */
    public function past(string $number)
    {
        $no = $this->number($number);
        $today = FirstLines::today();
        abort_if($no > $today, 404);
        if ($no === $today) {
            return redirect(FirstLines::url(), 302, ['Cache-Control' => 'no-store']);
        }

        return $this->show($no, false);
    }

    /**
     * /first-lines/{number}/data/: one puzzle as the game reads it. A page kept by a cache can be yesterday's for a while
     * after midnight; the game then asks here for the day's puzzle. Never a day that has not come.
     */
    public function data(string $number): JsonResponse
    {
        $no = $this->number($number);
        abort_if($no > FirstLines::today(), 404);
        $p = FirstLines::puzzle($no);

        return response()->json(['no' => $no, 'day' => $p['date']->format('l, F j, Y'), 'line' => $p['line'], 'cut' => ! empty($p['cut']),
            'seal' => FirstLines::seal(FirstLines::answer($p), $no)], 200, ['X-Robots-Tag' => 'noindex']);
    }

    /**
     * POST /first-lines/tally: one finished game is added to its puzzle's totals, and the totals come back. Registered
     * outside the web group (bootstrap/app.php): no session, no cookie. Counted once per browser and puzzle; the key that
     * remembers this for a day is a one-way hash, so no address is stored.
     */
    public function tally(Request $request): JsonResponse
    {
        $data = $request->validate(['n' => ['required', 'integer', 'min:1', 'max:'.FirstLines::today()], 'g' => ['required', 'integer', 'min:1', 'max:'.(FirstLines::GUESSES + 1)]]);
        $no = (int) $data['n'];
        $ua = (string) $request->userAgent();
        if ($ua !== '' && ! preg_match(self::BOTS, $ua)
            && RateLimiter::attempt('fl:'.hash('sha256', $request->ip().'|'.$ua.'|'.$no), 1, fn () => true, 86400)) {
            FirstLines::add($no, (int) $data['g']);
        }
        $counts = FirstLines::tally($no);
        $total = array_sum($counts);

        // below the threshold nothing is told: a handful of results says little, and could point at one player
        return response()->json($total >= FirstLines::TELL_FROM ? ['total' => $total, 'counts' => array_values($counts)] : ['total' => 0], 200, ['Cache-Control' => 'no-store']);
    }

    private function number(string $raw): int
    {
        abort_unless(preg_match('/^[1-9]\d{0,5}$/', $raw) === 1, 404);

        return (int) $raw;
    }

    private function show(int $no, bool $daily)
    {
        $p = FirstLines::puzzle($no);
        $t = Printables::LIST[FirstLines::SLUG];
        $c = Printables::content(FirstLines::SLUG);
        $url = FirstLines::url($daily ? null : $no);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], [$t['short'], FirstLines::url()]];
        if (! $daily) {
            $crumbs[] = ['No. '.$no, $url];
        }
        $flat = trim(preg_replace('/\s+/u', ' ', $p['line']));
        $seo = $daily
            ? new Seo(title: 'First Lines: Guess the Classic Book from Its Opening Line', usa: true, canonical: $url,
                description: 'A free daily game: read the opening line of a classic book and name the book in five guesses. A new line every midnight Eastern. No sign-up.',
                image: asset('images/og/card-english.jpg'),
                jsonLd: array_values(array_filter([JsonLd::breadcrumbs($crumbs), JsonLd::webApp($t['name'], $url, $t['what'], '', 'en', 'GameApplication'),
                    $c['faq'] ? JsonLd::faq($c['faq']) : null])))
            : new Seo(title: 'First Lines No. '.$no.': Which Book Opens with This Line?', usa: true, canonical: $url,
                description: 'Which classic book begins “'.Str::limit($flat, 78, '…').'”? Play First Lines No. '.$no.', then see the answer.',
                image: asset('images/og/card-english.jpg'),
                jsonLd: [JsonLd::breadcrumbs($crumbs)]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();

        return view('printables.first-lines', ['seo' => $seo, 'slug' => FirstLines::SLUG, 'tool' => $t, 'crumbs' => $crumbs, 'p' => $p, 'no' => $no,
            'daily' => $daily, 'today' => FirstLines::today(), 'answer' => FirstLines::answer($p)] + $c);
    }
}
