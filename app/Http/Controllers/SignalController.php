<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use App\Seo\Seo;
use App\Support\ReaderSignals;
use App\Support\Url;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

/**
 * D438: what readers tell us without a form (App\Support\ReaderSignals). The two beacons sit outside the web group like
 * the read counter (D54): no session, no cookie, nothing about the reader; a one-way hash kept in the cache for a
 * while stops one browser being counted twice. The writers' question is opened from a signed link in the receipt
 * e-mail and saved only when the writer presses the button (mail scanners open links; they do not press buttons).
 */
class SignalController extends Controller
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse/i';

    /** How far this reader got (d: 0–100), or what they met at the sign-in box (g: 1 saw it, 2 pressed a button). */
    public function read(Request $request, int $post): Response
    {
        $gate = (int) $request->input('g');
        $gate = in_array($gate, [1, 2], true) ? $gate : 0;
        $depth = max(0, min(100, (int) $request->input('d')));
        if ($this->counted($request, 'read'.$gate, $post, 1800) && Post::published()->whereKey($post)->exists()) {
            ReaderSignals::read($post, $depth, $gate);
        }

        return response()->noContent();
    }

    /** Why a guest did not sign in at the box: one of the listed answers, and a few words if they wrote any. */
    public function why(Request $request, int $post): Response
    {
        if ($this->counted($request, 'why', $post, 86400) && Post::published()->whereKey($post)->whereNotNull('serial_id')->exists()) {
            ReaderSignals::answer('gate', (string) $request->input('a'), (string) $request->input('note'), $post);
        }

        return response()->noContent();
    }

    /**
     * D439: a visit to a page that is not a piece (s: the kind of source), or how far the reader got on it (d: 0–100).
     * The page carries its address and a short proof that this site drew it; anything else is ignored.
     */
    public function page(Request $request): Response
    {
        $path = $this->provenPath($request);
        $depth = $request->has('d') ? max(0, min(100, (int) $request->input('d'))) : null;
        if ($path !== null && $this->counted($request, $depth === null ? 'pv' : 'pd', $path, 1800)) {
            $src = in_array($request->input('s'), ['search', 'social', 'internal'], true) ? $request->input('s') : null;
            ReaderSignals::pageView($path, $src, $depth);
        }

        return response()->noContent();
    }

    /** D439: "did this page help?": yes or no, and a few words if the reader wrote any. One answer a day per page and browser. */
    public function helpful(Request $request): Response
    {
        $path = $this->provenPath($request);
        if ($path !== null && $this->counted($request, 'help', $path, 86400)) {
            ReaderSignals::answer('page', (string) $request->input('a'), (string) $request->input('note'), null, null, $path);
        }

        return response()->noContent();
    }

    /** D450: a game's step (opened, started, finished, shared), once a day per browser, game and step. Totals only. */
    public function game(Request $request): Response
    {
        $game = (string) $request->input('g');
        $event = (string) $request->input('e');
        if (isset(\App\Support\GameCounts::GAMES[$game]) && in_array($event, \App\Support\GameCounts::EVENTS, true)
            && $this->counted($request, 'gc:'.$event, $game.'|'.now('Asia/Kolkata')->toDateString(), 86400)) {
            \App\Support\GameCounts::add($game, $event, $request->input('m') === '1');
        }

        return response()->noContent();
    }

    /** D494: a খেলাঘর game started, finished or shared: totals only, once a browser, game and day. No person, no cookie. */
    public function arcade(Request $request): Response
    {
        $slug = (string) $request->input('g');
        $event = (string) $request->input('e');
        if (\App\Support\Arcade::find($slug) && in_array($event, \App\Support\ArcadeScores::EVENTS, true)
            && $this->counted($request, 'ac:'.$event, $slug.'|'.now('Asia/Kolkata')->toDateString(), 86400)) {
            \App\Support\ArcadeScores::count($slug, $event);
        }

        return response()->noContent();
    }

    private function provenPath(Request $request): ?string
    {
        $path = ReaderSignals::path((string) $request->input('p'));

        return $path !== null && hash_equals(ReaderSignals::pageKey($path), (string) $request->input('k')) ? $path : null;
    }

    /** The question from the receipt e-mail, with the answer the writer tapped already chosen. Nothing is saved yet. */
    public function writer(Request $request, User $user)
    {
        abort_unless($request->hasValidSignature(), 403);
        $chosen = isset(ReaderSignals::WRITER[$request->query('a')]) ? (string) $request->query('a') : null;

        return response()->view('writer-feedback', [
            'seo' => new Seo(title: 'লেখা পাঠাতে কেমন লাগল?', canonical: Url::to('/lekhok-mot'), noindex: true),
            'chosen' => $chosen, 'action' => $request->fullUrl(), 'done' => false,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function writerSave(Request $request, User $user)
    {
        abort_unless($request->hasValidSignature(), 403);
        $data = $request->validate(['answer' => 'required|string|max:40', 'note' => 'nullable|string|max:'.ReaderSignals::NOTE_MAX]);
        // One answer a day from a writer is enough; a second press changes nothing.
        if (RateLimiter::attempt('writer-feedback:'.$user->id, 1, fn () => true, 86400)) {
            ReaderSignals::answer('writer', $data['answer'], $data['note'] ?? null, null, $user->id);
        }

        return response()->view('writer-feedback', [
            'seo' => new Seo(title: 'ধন্যবাদ', canonical: Url::to('/lekhok-mot'), noindex: true),
            'chosen' => null, 'action' => null, 'done' => true,
        ])->header('Cache-Control', 'no-store, private');
    }

    /** True once per browser, piece and kind within $seconds; never for a program. The key is a one-way hash (no IP is stored). */
    private function counted(Request $request, string $kind, int|string $post, int $seconds): bool
    {
        $ua = (string) $request->userAgent();

        return $ua !== '' && ! preg_match(self::BOTS, $ua)
            && RateLimiter::attempt($kind.':'.hash('sha256', $request->ip().'|'.$ua.'|'.$post), 1, fn () => true, $seconds);
    }
}
