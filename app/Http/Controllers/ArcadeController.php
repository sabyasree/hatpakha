<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Arcade;
use App\Support\ArcadeDaily;
use App\Support\ArcadeDeal;
use App\Support\ArcadeScores;
use App\Support\Bn;
use App\Support\GameScores;
use App\Support\Url;
use App\Support\WeeklyQuiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** D494: the খেলাঘর: a new game's page, the start and the score of a round. The hub stays GameController::hub. */
class ArcadeController extends Controller
{
    /** GET /khela/{slug}/: one game on the shell. A planned game, or any other word, is not found. */
    public function play(Request $request, string $slug)
    {
        $g = Arcade::find($slug);
        if (! $g || $g['classic']) {
            return $this->missing($request, $slug);
        }

        return $this->page($request, $g);
    }

    /**
     * D507: a game's address with no game behind it (a word that is no game, a planned game, one held back): still
     * 404, but the খেলাঘর's own page: a line, the way back to the games home and three games to play. An older game
     * asked for under its registry name (/khela/shobdo/) is shown first with its real address; a game that is planned
     * or held suggests its own shelf.
     */
    private function missing(Request $request, string $slug)
    {
        $known = Arcade::all()[$slug] ?? null;
        $ready = array_filter(Arcade::ready(), fn ($o) => ! $o['kids']);
        if ($known && $known['ready']) {                      // an older game: its own address is elsewhere
            $three = array_merge([$known], Arcade::next($known, 2));
        } elseif ($known) {
            $three = Arcade::next($known, 3);
        } else {
            $bn = array_values(array_filter($ready, fn ($o) => ! $o['classic'] && $o['lang'] !== 'en'));
            $day = ArcadeScores::day();
            usort($bn, fn ($a, $b) => [-(int) $a['fun'], crc32($day.$a['slug'])] <=> [-(int) $b['fun'], crc32($day.$b['slug'])]);
            $three = array_slice($bn, 0, 3);
        }
        $request->attributes->set('hp.no_ads', true);

        return response()->view('arcade.missing', ['three' => $three, 'known' => $known,
            'seo' => new Seo(title: 'এই খেলাটা এখন নেই · খেলাঘর', noindex: true, canonical: null)], 404);
    }

    /**
     * D495: GET /khela/panchmishali/: পাঁচমিশালি, five short rounds from five ready games, the same five for everyone
     * that day, with one combined score and its own weekly board. There is no such page until five games offer a
     * short round.
     */
    public function mix(Request $request)
    {
        $five = ArcadeDaily::mix();
        abort_if(! $five, 404);
        $day = ArcadeScores::day();
        $rounds = array_map(fn ($o, $i) => self::mixRound($o, $i, $day), $five, array_keys($five));
        $g = ArcadeDaily::mixGame();
        $g['how'] = ['পাঁচটা খেলার পাঁচটা ছোট দান পর পর আসবে: আজ '.implode(', ', array_column($five, 'bn')).'।', 'প্রতি দানে ১০০ পর্যন্ত পয়েন্ট; পাঁচটা মিলিয়ে ৫০০।',
            'দিনের প্রথম ফলটাই সপ্তাহের তালিকায় ওঠে; পরের বার খেললে তা অনুশীলন।'];

        return $this->page($request, $g, ['mix' => $rounds]);
    }

    /**
     * One short round of the mix: the game, its easiest level, the round's seed and its data. A daily game's short
     * round never gets today's puzzle (that would give the day's answer away before it is played): it gets one stage
     * of the game's পথ, a different one each day, the same for everyone.
     */
    public static function mixRound(array $o, int $i, string $day): array
    {
        $level = Arcade::levels($o)[0];
        $data = self::data($o, $day)[$level] ?? null;
        if ($o['kind'] === 'daily' && ($stages = self::stages($o)[$level] ?? [])) {
            $data = $stages[ArcadeDaily::dayNumber($day) % count($stages)];
        }

        return ['slug' => $o['slug'], 'name' => $o['bn'], 'lang' => Arcade::pageLang($o), 'level' => $level,
            'seed' => ArcadeDeal::seed($o['slug'], $level, $day) ^ ($i + 1), 'data' => $data];
    }

    /** The games a score may be sent for: the tiles, and the mix on a day it can be played. */
    private static function game(string $slug): ?array
    {
        if ($slug === ArcadeDaily::MIX) {
            return ArcadeDaily::mix() ? ArcadeDaily::mixGame() : null;
        }

        return Arcade::find($slug);
    }

    private function page(Request $request, array $g, array $more = [])
    {
        $slug = $g['slug'];
        $me = $request->user();
        $lang = Arcade::pageLang($g);
        $en = $lang === 'en';
        if (Arcade::hasAds($g)) {
            Ads::allow();
        } else {
            $request->attributes->set('hp.no_ads', true);   // a children's game: never an ad (D101)
        }
        $day = ArcadeScores::day();
        $levels = Arcade::levels($g);
        $name = Arcade::name($g);
        $url = $g['url'];
        $board = Arcade::hasBoard($g) ? ArcadeScores::board($g, $me) : null;
        $qa = array_values(array_filter((array) $g['qa']));
        $description = Arcade::description($g);

        $config = [
            'slug' => $slug, 'name' => $name, 'lang' => $lang, 'kind' => $g['kind'], 'kids' => $g['kids'], 'day' => $day,
            'dayLabel' => $en ? \Illuminate\Support\Carbon::parse($day)->format('j F Y') : Bn::date(\Illuminate\Support\Carbon::parse($day)),
            'levels' => array_map(fn ($l) => ['key' => $l, 'label' => $l === '' ? '' : Arcade::LEVELS[$l][$en ? 1 : 0]], $levels),
            'seeds' => array_combine($levels, array_map(fn ($l) => ArcadeDeal::seed($slug, $l, $day), $levels)),
            'data' => self::data($g, $day),
            'stages' => self::stages($g),
            'path' => (int) ($g['path'] ?? 0),   // a পথ made in the browser: how many stages a level
            'dir' => $g['score']['dir'] ?? 'high', 'unit' => $g['score']['unit'] ?? ['পয়েন্ট', 'points'],
            // how near a lost round must end to be called "close" on the result sheet (the detail file's 'close'; none: never said)
            'close' => isset($g['close']) && is_numeric($g['close']) ? $g['close'] + 0 : null,
            // D507: what a lost day's sheet says of tomorrow, in the game's own words (the detail file's 'tomorrow' => [Bengali, English]); none: the shell's general line
            'tomorrow' => is_array($g['tomorrow'] ?? null) && count($g['tomorrow']) === 2 ? array_values($g['tomorrow']) : null,
            'league' => array_combine($levels, array_map(fn ($l) => Arcade::leagueMax($g, $l), $levels)),
            'url' => $url, 'hub' => Url::to('/khela/aaj'), 'board' => Url::to('/khela/board'),
            // the first is the shelf's next game; the browser may choose another from the player's own taste (PLAN 3, 6)
            'next' => array_map(fn ($o) => ['name' => Arcade::name($o, $lang), 'url' => $o['url'], 'slug' => $o['slug'], 'group' => $o['group']], $more ? Arcade::next($g, 1) : Arcade::next($g, 8)),
            'group' => $g['group'],
            // a page from the shared cache: a browser that was signed in before asks for its own row here (PLAN 5)
            'place' => Arcade::hasBoard($g) ? route('arcade.place', ['g' => $slug]) : null,
            'start' => Arcade::hasBoard($g) ? route('arcade.start') : null, 'score' => Arcade::hasBoard($g) ? route('arcade.score') : null,
            'special' => ! $g['kids'] && (ArcadeDaily::special($day)['slug'] ?? null) === $slug,   // আজকের বিশেষ: stars count double today
            // "report this word or question": the word and the quiz games (never a children's game)
            'report' => ! $more && ! $g['kids'] && in_array($g['group'], ArcadeDaily::REPORTS, true) ? route('arcade.report') : null,
            // D498: a game that takes the player's own words may offer "ask us to add this word" for a refused one
            'ask' => ! $more && in_array($g['slug'], \App\Support\WordReports::ASK_GAMES, true),
            'count' => '/khela/arcade/count',
            'ads' => ['interstitial' => Ads::arcadeBreaks($g), 'rewarded' => Ads::arcadeRewards($g)],
            'push' => ! $g['kids'] && (bool) \App\Support\WebPush::publicKey(),
        ];
        if ($me && Arcade::hasBoard($g)) {
            // a signed-in player's page is never cached (D65), so the token and the bests may sit in it
            $config = ['member' => true, 'csrf' => csrf_token()] + $config + [
                'bests' => array_map(fn ($b) => $b['best'], ArcadeScores::bests($me)[$slug] ?? []),
                'doneToday' => ArcadeScores::today($me, $day)[$slug] ?? []];
        }

        $config += $more;

        return view('arcade.play', ['g' => $g, 'me' => $me, 'lang' => $lang, 'en' => $en, 'name' => $name, 'config' => $config, 'board' => $board, 'qa' => $qa,
            'next' => Arcade::next($g, 3), 'levels' => $levels,
            'seo' => new Seo(
                title: Arcade::title($g),
                description: $description,
                canonical: $url,
                lang: $lang,
                jsonLd: array_values(array_filter([
                    JsonLd::breadcrumbs($en
                        ? [['Hatpakha', Url::to('/')], ['Games', Url::to('/khela/aaj')], [$name, $url]]
                        : [['হাতপাখা', Url::to('/')], ['খেলা', Url::to('/khela/aaj')], [$name, $url]]),
                    JsonLd::arcadeGame($name, $url, $description, $lang, $en ? $g['bn'] : $g['en']),
                    $qa ? JsonLd::faq($qa) : null,
                ])),
            )]);
    }

    /** What the server deals a game for the day, level by level (a word list's pick, a generated puzzle). Kept for the day. */
    public static function data(array $g, string $day): array
    {
        if (! is_callable($g['data'] ?? null)) {
            return [];
        }

        // the detail file's own time is in the key, and the newest time among the shared lists it may read
        // (database/content/arcade): a changed game or list never plays yesterday's shape of data (a children's game
        // once got a new picture in its script while the day's cached picture list was the old one)
        static $lists = null;
        $lists ??= max(array_map(fn (string $f): int => (int) @filemtime($f), glob(database_path('content/arcade/{*.php,english/*}'), GLOB_BRACE) ?: []) ?: [0]);

        return Cache::remember('hp.arcade.data.'.$g['slug'].'.'.$day.'.'.max($lists, (int) @filemtime(Arcade::detailPath($g['slug']))), 90000, function () use ($g, $day) {
            $out = [];
            foreach (Arcade::levels($g) as $level) {
                $out[$level] = ($g['data'])($day, $level);
            }

            return $out;
        });
    }

    /**
     * PLAN 3: the game's পথ, when the server makes it: numbered stages per level (at least 60), each made and checked
     * once and then the same for everyone, for ever. A game whose stages are made in the browser gives a number instead
     * (`stages: 60` in its JS file) and has nothing here.
     */
    public static function stages(array $g): array
    {
        if (! is_callable($g['stages'] ?? null)) {
            return [];
        }

        return Cache::rememberForever('hp.arcade.stages.'.$g['slug'].'.'.md5_file(Arcade::detailPath($g['slug'])), function () use ($g) {
            $out = [];
            foreach (Arcade::levels($g) as $level) {
                $out[$level] = array_values(($g['stages'])($level));
            }

            return $out;
        });
    }

    /** POST /khela/arcade/start/: a signed-in player begins a round and gets its run token. */
    public function start(Request $request)
    {
        $me = $request->user();
        abort_unless($me, 401);
        $g = self::game((string) $request->input('slug'));
        $level = (string) $request->input('level', '');
        abort_if(! $g || ! Arcade::hasBoard($g) || $g['classic'] || ! Arcade::hasLevel($g, $level) || Arcade::locked($g, $me), 422);
        ArcadeScores::count($g['slug'], 'start');

        return response()->json(['token' => ArcadeScores::issue($me, $g, $level)]);
    }

    /** POST /khela/arcade/score/: the round's score, with the token it began with. */
    public function score(Request $request)
    {
        $me = $request->user();
        abort_unless($me, 401);
        $data = $request->validate(['token' => 'required|string|max:400', 'score' => 'required|integer|min:0|max:100000000',
            'quality' => 'nullable|numeric|min:0|max:1', 'won' => 'nullable|boolean', 'detail' => ['nullable', new \App\Rules\GameDetail]]);
        $run = ArcadeScores::read($data['token']);
        $g = $run ? self::game((string) $run['s']) : null;
        abort_if(! $run || ! $g || (int) $run['u'] !== $me->id || ! Arcade::hasLevel($g, (string) $run['l']), 422, 'token');
        $elapsed = now()->getTimestamp() - (int) $run['t'];
        abort_if($elapsed < 0 || $elapsed > ArcadeScores::TOKEN_SECONDS, 422, 'expired');
        // one token, one score: a second try with the same token is refused
        abort_unless(Cache::add('hp.arcade.run.'.$run['n'], 1, ArcadeScores::TOKEN_SECONDS + 60), 409, 'used');
        $score = (int) $data['score'];
        if ($me->game_blocked_at || ($why = ArcadeScores::refuse($g, $score, $elapsed))) {
            // counted as a finished game, never written on a board
            return response()->json(['ok' => false, 'why' => $why ?? 'kept-off'], 422);
        }
        $level = (string) $run['l'];
        $day = ArcadeScores::day(\Illuminate\Support\Carbon::createFromTimestamp((int) $run['t']));
        $meta = (array) ($data['detail'] ?? []);   // flat, few and short: App\Rules\GameDetail refused anything else above
        $saved = ArcadeScores::record($me, $g, $level, $day, $score, max(1, $elapsed), $meta, (float) ($data['quality'] ?? ($request->boolean('won') ? 1 : 0)));
        ArcadeScores::count($g['slug'], 'finish');
        $board = ArcadeScores::board($g, $me);
        $streak = GameScores::streak($me);
        $lang = Arcade::pageLang($g);

        return response()->json(['ok' => true, 'saved' => $saved['saved'], 'best' => $saved['best'], 'record' => $saved['record'], 'first' => $saved['first'],
            'league' => $saved['league'], 'today' => $saved['league'] ? GameScores::today($me, $day)['total'] : null,
            'rank' => $board['mine']['rank'] ?? 0, 'gap' => $board['mine']['gap'] ?? null, 'count' => $board['count'],
            'streak' => $g['kind'] === 'daily' ? $streak['now'] : null,
            'board' => view('arcade.board-rows', ['board' => $board, 'g' => $g, 'lang' => $lang])->render(),
            'week' => WeeklyQuiz::week($day)]);
    }

    /** D495: POST /khela/arcade/stamp/: a signed-in player finished the day's three tasks: today's stamp on the month's card. */
    public function stamp(Request $request)
    {
        return response()->json(['ok' => ArcadeDaily::stamp($request->user()), 'stamps' => ArcadeDaily::stamps($request->user())['days']]);
    }

    /** D495: POST /khela/arcade/welcomed/: the welcome strip was closed: it stays closed on this account's other devices too. */
    public function welcomed(Request $request)
    {
        $me = $request->user();
        if (! $me->arcade_welcomed_at) {
            $me->forceFill(['arcade_welcomed_at' => now()])->saveQuietly();
        }

        return response()->json(['ok' => true]);
    }

    /**
     * D495: GET /khela/arcade/place/?g=slug: "your row" for a page that may have been served from the cache: a
     * signed-in player's own place in a game's week (nothing about anyone else), and whether the welcome strip was
     * closed. A guest gets an empty answer. Never cached.
     */
    public function place(Request $request)
    {
        $me = $request->user();
        $out = ['in' => (bool) $me];
        if ($me) {
            $out['welcomed'] = (bool) $me->arcade_welcomed_at;
            $g = self::game((string) $request->query('g', ''));
            // D506: the name the boards show, for the share card of a member whose page came from the shared cache
            // (the page drawn for a member carries it as config.me); never on a children's game
            if (! $g || ! $g['kids']) {
                $out['name'] = (string) ($me->author?->display_name_bn ?: $me->name);
            }
            if ($g && Arcade::hasBoard($g)) {
                $board = ArcadeScores::board($g, $me);
                $mine = $board['mine'] ?? null;
                $out['place'] = $mine ? ['rank' => $mine['rank'], 'score' => $mine['score'], 'say' => ArcadeScores::say($g, $mine['score']), 'gap' => $mine['gap'] ?? null, 'count' => $board['count']] : null;
                $out['best'] = array_map(fn ($b) => $b['best'], ArcadeScores::bests($me)[$g['slug']] ?? []);
                // D507: today's finished levels of a daily game (score by level), so a member on another device
                // sees the day's result again and plays on as practice
                $out['done'] = $g['kind'] === 'daily' ? (object) (ArcadeScores::today($me)[$g['slug']] ?? []) : (object) [];
            }
        }

        return response()->json($out)->header('Cache-Control', 'private, no-store');
    }

    /**
     * D495 (PLAN 2, D4): POST /khela/arcade/report/: "this word or question is wrong", from the result sheet of a
     * word or quiz game. Kept with the older games' reports (/desk → শব্দের অভিযোগ) for a person to look at.
     */
    public function report(Request $request)
    {
        $data = $request->validate(['slug' => ['required', 'string', 'max:40'], 'word' => ['required', 'string', 'max:60'],
            'reason' => ['required', 'in:'.implode(',', array_keys(\App\Support\WordReports::ARCADE_REASONS))], 'note' => ['nullable', 'string', 'max:300']]);
        $g = Arcade::find($data['slug']);
        if ($data['reason'] === \App\Support\WordReports::ASK) {   // D498: "ask us to add this word": one plain word, from a game that takes typed words
            $data['word'] = mb_strtolower(trim($data['word']));
            $data['note'] = null;
            $g = $g && \App\Support\WordReports::askable($g, $data['word']) ? $g : null;
        }
        $ok = $g && ! $g['classic'] && $g['ready'] && ! $g['kids'] && in_array($g['group'], ArcadeDaily::REPORTS, true)
            && \App\Support\WordReports::storeArcade($request, $g, $data['word'], $data['reason'], $data['note'] ?? null);

        return response()->json(['ok' => $ok], $ok ? 200 : 422);
    }

    /**
     * D495: GET /khela/bijoyi/{token}/: a winner's own page: a card like a certificate, to keep and to share. Never
     * indexed. The address holds a number and a signature, nothing personal; a player who hid their name has no page.
     */
    public function winner(Request $request, string $token)
    {
        $w = \App\Support\ArcadeStage::winner($token);
        abort_unless($w, 404);
        $me = $request->user();
        $request->attributes->set('hp.no_ads', true);

        return view('arcade.winner', ['w' => $w, 'mine' => $me && $me->id === $w['user_id'], 'url' => \App\Support\ArcadeStage::url($token),
            'seo' => new Seo(
                title: $w['name'].': '.$w['title'].' · খেলাঘর',
                description: $w['name'].' '.$w['when'].' হাতপাখার খেলাঘরে '.$w['line'],
                canonical: \App\Support\ArcadeStage::url($token),
                noindex: true,
                image: \App\Support\ArcadeStage::pictureUrl($token),
                shareTitle: $w['name'].': হাতপাখার খেলাঘরে '.$w['title'],
            )]);
    }

    /**
     * The winner's card as the page's share picture: drawn in the winner's own browser (our fonts shape Bengali; GD
     * cannot), sent here once, checked and kept, exactly as a certificate's picture is (CertificateController).
     * Only the winner themselves may send it; only a real PNG of the card's shape is kept.
     */
    public function winnerPicture(Request $request, string $token)
    {
        $w = \App\Support\ArcadeStage::winner($token);
        abort_unless($w, 404);
        abort_unless($request->user()?->id === $w['user_id'], 403);
        $data = (string) $request->input('png', '');
        abort_unless(str_starts_with($data, 'data:image/png;base64,') && strlen($data) < 4_000_000, 422);
        $bin = base64_decode(substr($data, 22), true);
        $info = $bin ? @getimagesizefromstring($bin) : false;
        abort_unless($info && $info[2] === IMAGETYPE_PNG && $info[0] >= 1200 && $info[0] <= 2400 && abs($info[0] / max(1, $info[1]) - 1200 / 630) < 0.03, 422);
        $src = @imagecreatefromstring($bin);
        abort_unless($src, 422);
        $out = imagecreatetruecolor(1200, 630);
        imagecopyresampled($out, $src, 0, 0, 0, 0, 1200, 630, imagesx($src), imagesy($src));
        @mkdir(public_path('media/og'), 0755, true);
        imagejpeg($out, public_path(\App\Support\ArcadeStage::picturePath($token)), 86);
        imagedestroy($src);
        imagedestroy($out);

        return response()->json(['ok' => true]);
    }
}
