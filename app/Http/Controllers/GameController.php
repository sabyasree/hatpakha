<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\GameScores;
use App\Support\GameSocial;
use App\Support\GameTitles;
use App\Support\Proverbs;
use App\Support\Url;
use App\Support\WeeklyQuiz;
use App\Support\WordChoice;
use App\Support\WordGame;
use Illuminate\Http\Request;

/** D174, D177: the daily games (অক্ষর সাজাও, ধাঁধা, শব্দজব্দ), the scores of signed-in players and the leaderboard. */
class GameController extends Controller
{
    /**
     * D482: what a games page tells search engines: where it sits (হাতপাখা → খেলা → the page) and, for a game, that it is
     * a free game played in the browser. Built in App\Seo\JsonLd only.
     *
     * @param  list<array{0:string,1:string}>  $trail  pages between the games hub and this one
     */
    private static function ld(string $name, string $url, string $description, bool $game = true, array $trail = []): array
    {
        $crumbs = JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['খেলা', Url::to('/khela/aaj')], ...$trail, [$name, $url]]);

        return $game ? [$crumbs, JsonLd::game($name, $url, $description)] : [$crumbs];
    }

    /** D482: the games the hub lists, for its ItemList. @return list<array{name:string,url:string}> */
    private static function games(): array
    {
        return array_values(array_filter([
            ['name' => 'অক্ষর সাজাও', 'url' => Url::to('/khela')],
            ['name' => 'ধাঁধা', 'url' => Url::to('/khela/dhadha')],
            ['name' => 'শব্দজব্দ', 'url' => WordGame::crosswordUrl('medium')],
            ['name' => 'প্রবাদ পূরণ', 'url' => Url::to('/khela/probad')],
            WordChoice::open() ? ['name' => 'বানান যাচাই', 'url' => Url::to('/khela/banan')] : null,
            WordChoice::open() ? ['name' => 'এক কথায় প্রকাশ', 'url' => Url::to('/khela/ek-shobde')] : null,
            WordChoice::open() ? ['name' => 'অক্ষরজাল', 'url' => Url::to('/khela/akshorjal')] : null,
            ['name' => 'পত্রিকার কুইজ', 'url' => Url::to('/khela/quiz')],
            ['name' => 'সাপ্তাহিক লড়াই', 'url' => Url::to('/khela/lorai')],
        ]));
    }

    public function word()
    {
        \App\Support\Ads::allow();   // D237: one ad under the game
        return view('game', ['game' => WordGame::day(), 'kind' => 'word', 'seo' => new Seo(
            title: 'অক্ষর সাজাও: রোজকার বাংলা শব্দের খেলা (Bangla Word Game)',
            description: 'হাতপাখার রোজকার শব্দের খেলা। এলোমেলো অক্ষর সাজিয়ে পাঁচটা বাংলা শব্দ বানান, বন্ধুদের সঙ্গে মিলিয়ে দেখুন। রোজ রাত বারোটায় নতুন খেলা।',
            canonical: Url::to('/khela'),
            jsonLd: self::ld('অক্ষর সাজাও', Url::to('/khela'), 'রোজকার বাংলা শব্দের খেলা: এলোমেলো অক্ষর সাজিয়ে পাঁচটা বাংলা শব্দ বানান।'),
        )]);
    }

    /** D243: two riddles a day. সহজ keeps the old address and is open to all; কঠিন needs an account. */
    public function riddle(Request $request, ?string $level = null)
    {
        $hard = $level === 'kothin';
        \App\Support\Ads::allow();
        $game = WordGame::riddle(null, $hard ? 'hard' : 'easy');
        abort_if(! $game['words'], 404);

        return view('game', ['game' => $game, 'kind' => $hard ? 'riddle2' : 'riddle', 'locked' => $hard && ! $request->user(),
            // the hard riddle's first day has no yesterday: asking for one would hand back today's
            'yesterday' => $hard && now('Asia/Kolkata')->subDay()->toDateString() < WordGame::EXTRA_FROM ? null : (WordGame::riddle(now('Asia/Kolkata')->subDay(), $hard ? 'hard' : 'easy')['words'][0] ?? null),
            'seo' => new Seo(
                title: $hard ? 'কঠিন বাংলা ধাঁধা (Kothin Dhadha): রোজ একটা নতুন' : 'বাংলা ধাঁধা (Bangla Dhadha): রোজ দুটো নতুন ধাঁধা',
                description: $hard ? 'হাতপাখার রোজকার কঠিন ধাঁধা। ভেবে উত্তর বের করুন, অক্ষর সাজিয়ে মিলিয়ে দেখুন। ঠিক হলে ৬০ পয়েন্ট।'
                    : 'হাতপাখায় রোজ দুটো বাংলা ধাঁধা, একটা সহজ আর একটা কঠিন। ভেবে উত্তর বের করুন, অক্ষর সাজিয়ে মিলিয়ে দেখুন, বন্ধুদের জিজ্ঞেস করুন।',
                canonical: Url::to($hard ? '/khela/dhadha/kothin' : '/khela/dhadha'),
                jsonLd: $hard ? self::ld('কঠিন ধাঁধা', Url::to('/khela/dhadha/kothin'), 'রোজ একটা কঠিন বাংলা ধাঁধা: ভেবে উত্তর বের করুন, অক্ষর সাজিয়ে মিলিয়ে দেখুন।', trail: [['ধাঁধা', Url::to('/khela/dhadha')]])
                    : self::ld('ধাঁধা', Url::to('/khela/dhadha'), 'রোজ দুটো বাংলা ধাঁধা, একটা সহজ আর একটা কঠিন: ভেবে উত্তর বের করুন, অক্ষর সাজিয়ে মিলিয়ে দেখুন।'),
            )]);
    }

    /**
     * 2026-12-02 (outside review: people search "বাংলা ধাঁধা উত্তর সহ"): the riddles of the last ninety days with their
     * answers, newest first, each answer behind a tap. Only days that are over: today's answer is never here.
     */
    public function riddleAnswers()
    {
        \App\Support\Ads::allow();
        $today = now('Asia/Kolkata')->toDateString();
        $rows = \Illuminate\Support\Facades\Cache::remember('riddles:answers:'.$today, 86400, function () {
            $out = [];
            $seen = [];
            foreach (range(1, 90) as $back) {
                $day = now('Asia/Kolkata')->startOfDay()->subDays($back);
                foreach (['easy', 'hard'] as $level) {
                    if ($level === 'hard' && $day->toDateString() < WordGame::EXTRA_FROM) {
                        continue;
                    }
                    $w = WordGame::riddle($day, $level)['words'][0] ?? null;
                    if (! $w || isset($seen[$w['answer']])) {
                        continue;
                    }
                    $seen[$w['answer']] = true;
                    $out[] = ['date' => $day->toDateString(), 'hard' => $level === 'hard', 'clue' => $w['clue'], 'answer' => $w['answer']];
                }
            }

            return $out;
        });
        abort_if(! $rows, 404);

        return view('riddle-answers', ['rows' => $rows, 'seo' => new Seo(
            title: 'বাংলা ধাঁধা উত্তর সহ: '.\App\Support\Bn::num((string) count($rows)).'টি মজার ধাঁধা',
            description: 'উত্তর সহ বাংলা ধাঁধা: সহজ আর কঠিন, ছোট-বড় সবার জন্য। আগে ভাবুন, তারপর টিপে উত্তর দেখুন। রোজ নতুন ধাঁধা খেলুন হাতপাখায়।',
            canonical: Url::to('/khela/dhadha/uttor'),
            jsonLd: self::ld('উত্তর সহ ধাঁধা', Url::to('/khela/dhadha/uttor'), '', game: false, trail: [['ধাঁধা', Url::to('/khela/dhadha')]]),
        )]);
    }

    /** D243: প্রবাদ পূরণ, the fourth daily game (with an account). */
    public function proverb(Request $request)
    {
        \App\Support\Ads::allow();
        $game = Proverbs::day();
        abort_if(count($game['items']) < Proverbs::PER_DAY, 404);

        return view('game-probad', ['game' => $game, 'locked' => ! $request->user(), 'seo' => new Seo(
            title: 'প্রবাদ পূরণ: বাংলা প্রবাদ বাক্যের খেলা (Probad)',
            description: 'হাতপাখার রোজকার প্রবাদের খেলা। চারটে চেনা বাংলা প্রবাদ, প্রতিটিতে একটা শব্দ নেই; চারটে শব্দের মধ্যে ঠিকটা বেছে নিন।',
            canonical: Url::to('/khela/probad'),
            jsonLd: self::ld('প্রবাদ পূরণ', Url::to('/khela/probad'), 'রোজকার প্রবাদের খেলা: চারটে চেনা বাংলা প্রবাদ, প্রতিটিতে একটা শব্দ নেই; ঠিক শব্দটা বেছে নিন।'),
        )]);
    }

    /** D328: বানান যাচাই (open to all) and এক কথায় প্রকাশ (with an account): five questions, four choices. */
    public function choice(Request $request, string $game)
    {
        abort_unless(WordChoice::open(), 404);
        \App\Support\Ads::allow();
        $day = WordChoice::day($game);
        abort_if(count($day['items']) < WordChoice::PER_DAY, 404);
        $banan = $game === 'banan';

        return view('game-choice', ['game' => $day, 'kind' => $game, 'locked' => ! $banan && ! $request->user(), 'seo' => new Seo(
            title: $banan ? 'বাংলা বানান খেলা (Banan): কোনটা ঠিক বানান?' : 'এক কথায় প্রকাশ (বাক্য সংকোচন): রোজকার খেলা',
            description: $banan ? 'হাতপাখার রোজকার বানানের খেলা। চারটে বানানের মধ্যে ঠিকটা বেছে নিন; উত্তরের পরে নিয়মটাও জেনে নিন। মুহূর্ত না মুহুর্ত, উজ্জ্বল না উজ্জল?'
                : 'হাতপাখার রোজকার এক কথায় প্রকাশের খেলা। পাঁচটা কথা, প্রতিটির জন্য চারটে শব্দ; ঠিক শব্দটা বেছে নিন। স্কুলের বাক্য সংকোচন, নতুন করে।',
            canonical: Url::to($banan ? '/khela/banan' : '/khela/ek-shobde'),
            jsonLd: $banan ? self::ld('বানান যাচাই', Url::to('/khela/banan'), 'রোজকার বানানের খেলা: চারটে বানানের মধ্যে ঠিকটা বেছে নিন; উত্তরের পরে নিয়মটাও জেনে নিন।')
                : self::ld('এক কথায় প্রকাশ', Url::to('/khela/ek-shobde'), 'রোজকার এক কথায় প্রকাশের খেলা: পাঁচটা কথা, প্রতিটির জন্য চারটে শব্দ; ঠিক শব্দটা বেছে নিন।'),
        )]);
    }

    /** D328: অক্ষরজাল, a 4×4 grid of অক্ষর (with an account). */
    public function jal(Request $request)
    {
        abort_unless(WordChoice::open(), 404);
        \App\Support\Ads::allow();

        return view('game-jal', ['game' => \App\Support\Akshorjal::day(), 'locked' => ! $request->user(), 'seo' => new Seo(
            title: 'অক্ষরজাল: বাংলা শব্দ খোঁজার খেলা (Word Search)',
            description: 'হাতপাখার রোজকার অক্ষরজাল। ষোলোটা অক্ষর, তিন মিনিট: পাশের অক্ষরে আঙুল টেনে যত পারেন বাংলা শব্দ খুঁজে বের করুন।',
            canonical: Url::to('/khela/akshorjal'),
            jsonLd: self::ld('অক্ষরজাল', Url::to('/khela/akshorjal'), 'রোজকার অক্ষরজাল: ষোলোটা অক্ষর, তিন মিনিট; পাশের অক্ষরে আঙুল টেনে বাংলা শব্দ খুঁজে বের করুন।'),
        )]);
    }

    /** D328: the weekly magazine quiz, open to all (points with an account). */
    public function quiz(Request $request)
    {
        \App\Support\Ads::allow();
        $quiz = WeeklyQuiz::live();
        $posts = $quiz ? \App\Models\Post::published()->whereIn('id', array_column($quiz['questions'], 'post_id'))->get()->keyBy('id') : collect();

        return view('game-quiz', ['quiz' => $quiz, 'posts' => $posts, 'played' => $quiz && $request->user() ? WeeklyQuiz::played($request->user(), now('Asia/Kolkata')->toDateString()) : false,
            'seo' => new Seo(
                title: 'বাংলা কুইজ (Bangla Quiz): এ সপ্তাহের পত্রিকার কুইজ',
                description: 'প্রতি রবিবার পাঁচটা প্রশ্ন, এ সপ্তাহে হাতপাখায় বেরোনো লেখা থেকে। পড়ে থাকলেই উত্তর জানা; প্রতিটি উত্তরের সঙ্গে লেখাটার লিঙ্ক।',
                canonical: Url::to('/khela/quiz'),
                jsonLd: self::ld('পত্রিকার কুইজ', Url::to('/khela/quiz'), 'প্রতি রবিবার পাঁচটা প্রশ্ন, এ সপ্তাহে হাতপাখায় বেরোনো লেখা থেকে।'),
            )]);
    }

    /** D328: সাপ্তাহিক লড়াই. Without a code: play the week's ten and get a link. With one: answer a friend's challenge. */
    public function lorai(Request $request, ?string $code = null)
    {
        if (! $request->cookie('hp_pid')) {   // this browser's own player id (GameSocial::key), a year long
            \Illuminate\Support\Facades\Cookie::queue('hp_pid', \Illuminate\Support\Str::random(32), 525600, null, null, null, true, false, 'lax');
        }
        if (! $code && ($own = GameSocial::ownCode($request))) {
            return redirect(Url::to('/khela/lorai/'.$own));   // this week's own challenge: its scores, and the link to send
        }
        $challenge = $code ? GameSocial::find($code, $request) ?? abort(404) : null;
        $week = $challenge['week'] ?? WeeklyQuiz::week();
        \App\Support\Ads::allow();
        $maker = $challenge ? collect($challenge['plays'])->firstWhere('started', true) : null;

        return view('game-lorai', ['challenge' => $challenge, 'maker' => $maker, 'questions' => GameSocial::questions($week), 'week' => $week,
            'played' => $challenge && collect($challenge['plays'])->contains('mine', true), 'own' => $challenge && GameSocial::ownCode($request) === $challenge['code'],
            'name' => $request->user() ? GameSocial::playerName($request->user()) : '',
            'seo' => new Seo(
                title: $maker ? $maker['name'].' আপনাকে লড়াইয়ে ডেকেছেন: হাতপাখা সাপ্তাহিক লড়াই' : 'সাপ্তাহিক লড়াই: বন্ধুদের সঙ্গে দশ প্রশ্নের বাংলা খেলা',
                description: $maker ? 'বানান, এক কথায় প্রকাশ আর প্রবাদের দশটা প্রশ্ন। '.$maker['name'].' পেয়েছেন '.\App\Support\Bn::num((string) $maker['score']).'। আপনি কত পান?'
                    : 'দশটা প্রশ্ন: বানান, এক কথায় প্রকাশ, প্রবাদ। খেলে লিঙ্কটা বন্ধুদের পাঠান; তাঁরাও একই প্রশ্ন খেলবেন, সবার নম্বর এক জায়গায়।',
                canonical: Url::to($challenge ? '/khela/lorai/'.$challenge['code'] : '/khela/lorai'),
                noindex: (bool) $challenge,   // a friend's link: shared, never searched
                jsonLd: $challenge ? [] : self::ld('সাপ্তাহিক লড়াই', Url::to('/khela/lorai'), 'দশটা প্রশ্ন: বানান, এক কথায় প্রকাশ, প্রবাদ। খেলে লিঙ্কটা বন্ধুদের পাঠান; তাঁরাও একই প্রশ্ন খেলবেন।'),
            )]);
    }

    /** A finished লড়াই: a new link (no code), or a result on a friend's link. */
    public function loraiStore(Request $request, ?string $code = null)
    {
        $data = $request->validate(['name' => ['nullable', 'string', 'max:60'], 'score' => ['required', 'integer', 'min:0', 'max:'.(GameSocial::QUESTIONS * GameSocial::POINTS)],
            'seconds' => ['required', 'integer', 'min:1', 'max:86400']]);
        $name = $request->user() ? GameSocial::playerName($request->user()) : GameSocial::name($data['name'] ?? null);
        if (! $name) {
            return response()->json(['ok' => false, 'error' => 'name'], 422);
        }
        if ($data['score'] % GameSocial::POINTS) {
            return response()->json(['ok' => false], 422);
        }
        if (! $code) {
            $code = GameSocial::challenge($request, $name, (int) $data['score'], (int) $data['seconds']);
        } else {
            $c = GameSocial::find($code) ?? abort(404);
            if (! $c['open']) {
                return response()->json(['ok' => false, 'error' => 'closed'], 422);
            }
            if (GameSocial::play($request, $c['id'], $name, (int) $data['score'], (int) $data['seconds'])) {
                rescue(fn () => GameSocial::tellMaker($c['id'], $name, (int) $data['score']), null, false);
            }
        }

        return response()->json(['ok' => true, 'url' => Url::to('/khela/lorai/'.$code), 'plays' => GameSocial::find($code, $request)['plays']]);
    }

    /** After answering a friend's challenge: a link of one's own with the same result, without playing again. */
    public function loraiOwn(Request $request, string $code)
    {
        $c = GameSocial::find($code, $request) ?? abort(404);
        $mine = collect($c['plays'])->firstWhere('mine', true);
        abort_unless($mine && $c['open'], 404);
        $own = GameSocial::ownCode($request) ?? GameSocial::challenge($request, $mine['name'], $mine['score'], $mine['seconds']);

        return redirect(Url::to('/khela/lorai/'.$own));
    }

    /**
     * D330 (owner's list: "old puzzles to replay for practice, without points"): the last 30 days of each daily game.
     * slug => [name, first day it existed]
     */
    public const PRACTICE = [
        'shobdo' => ['অক্ষর সাজাও', WordGame::START], 'dhadha' => ['ধাঁধা', WordGame::START], 'shobdojobdo' => ['শব্দজব্দ (সহজ)', WordGame::START],
        'probad' => ['প্রবাদ পূরণ', WordGame::EXTRA_FROM], 'banan' => ['বানান যাচাই', WordChoice::START], 'ek-shobde' => ['এক কথায় প্রকাশ', WordChoice::START],
        'akshorjal' => ['অক্ষরজাল', WordChoice::START],
    ];

    public const PRACTICE_DAYS = 30;

    /**
     * D330 (owner's list: "a link to that exact day's game, and a family line"): what a shared result carries. The
     * link names the day, so a friend opening it tomorrow plays the same puzzle (as practice); the line changes daily.
     * @return array{dayUrl: string, familyLine: string}
     */
    public static function shareFor(string $slug, string $date): array
    {
        $lines = ['দাদু বনাম নাতি: আজ কে জিতবে?', 'পরিবারে আজ কে সেরা? খেলে দেখুন:', 'মা না মেয়ে, আজ কে এগিয়ে?', 'অফিসের গ্রুপে আজ কে পারবেন?', 'বন্ধুরা, আপনি কত পান?', 'ভাই-বোনের লড়াই: আজ কে জিতবে?'];

        // D450: a signed-in player's shared link carries their invite code (D184), so a friend who comes by a shared
        // result, joins and plays counts for the player's বন্ধু medal
        $by = auth()->user() ? '?b='.\App\Support\Invites::code(auth()->user()) : '';

        return ['dayUrl' => Url::to('/khela/purono/'.$slug.'/'.$date).$by, 'familyLine' => $lines[crc32($date) % count($lines)]];
    }

    public function practiceIndex()
    {
        \App\Support\Ads::allow();
        $days = [];
        for ($i = 1; $i <= self::PRACTICE_DAYS; $i++) {
            $d = now('Asia/Kolkata')->subDays($i)->toDateString();
            $games = array_filter(self::PRACTICE, fn ($g) => $d >= $g[1]);
            if ($games) {
                $days[$d] = $games;
            }
        }

        return view('game-practice', ['days' => $days, 'seo' => new Seo(
            title: 'পুরোনো খেলা: গত দিনের বাংলা শব্দের খেলা, অনুশীলনের জন্য',
            description: 'হাতপাখার গত তিরিশ দিনের অক্ষর সাজাও, ধাঁধা, শব্দজব্দ, প্রবাদ, বানান আর অক্ষরজাল। যে দিনটা বাদ গেছে, খেলে নিন; পয়েন্ট ওঠে না, শুধু মজা।',
            canonical: Url::to('/khela/purono'),
            jsonLd: self::ld('পুরোনো খেলা', Url::to('/khela/purono'), '', game: false),
        )]);
    }

    public function practice(Request $request, string $game, string $date)
    {
        [$name, $from] = self::PRACTICE[$game] ?? abort(404);
        if ($request->has('b')) {
            // D450: who shared this link (D184's cookie, 30 days). A redirect, as /bondhu/ does: a guest's page is kept
            // by Cloudflare without cookies (D65), a redirect is not, and the address stays clean
            $to = redirect(Url::to('/khela/purono/'.$game.'/'.$date));

            return preg_match('/^[a-z0-9]{8}$/', (string) $request->query('b')) ? $to->withCookie(cookie(\App\Support\Invites::COOKIE, (string) $request->query('b'), 60 * 24 * 30)) : $to;
        }
        $day = \Illuminate\Support\Carbon::parse($date, 'Asia/Kolkata');
        $today = now('Asia/Kolkata')->startOfDay();
        if ($day->isSameDay($today)) {   // a shared link opened the same day: the live game, with points
            return redirect(Url::to(['shobdo' => '/khela', 'dhadha' => '/khela/dhadha', 'shobdojobdo' => '/khela/shobdojobdo/sohoj', 'probad' => '/khela/probad', 'banan' => '/khela/banan', 'ek-shobde' => '/khela/ek-shobde', 'akshorjal' => '/khela/akshorjal'][$game]));
        }
        abort_if($date < $from || $day->gt($today) || $day->lt($today->copy()->subDays(self::PRACTICE_DAYS)), 404);
        $me = $request->user();
        $seo = new Seo(title: $name.', '.\App\Support\Bn::date($day).': অনুশীলন', description: 'হাতপাখার '.$name.', '.\App\Support\Bn::date($day).'-এর খেলা। অনুশীলনের জন্য; পয়েন্ট ওঠে না।',
            canonical: Url::to('/khela/purono/'.$game.'/'.$date), noindex: true);
        $common = ['practice' => true, 'seo' => $seo];

        return match ($game) {
            'shobdo' => view('game', $common + ['game' => WordGame::day($day), 'kind' => 'word']),
            'dhadha' => view('game', $common + ['game' => WordGame::riddle($day), 'kind' => 'riddle', 'locked' => false, 'yesterday' => null]),
            'shobdojobdo' => view('crossword', $common + ['game' => WordGame::crossword($day, 'easy'), 'level' => 'easy', 'locked' => false]),
            'probad' => view('game-probad', $common + ['game' => Proverbs::day($day), 'locked' => ! $me]),
            'banan' => view('game-choice', $common + ['game' => WordChoice::day('banan', $day), 'kind' => 'banan', 'locked' => false]),
            'ek-shobde' => view('game-choice', $common + ['game' => WordChoice::day('ekshobde', $day), 'kind' => 'ekshobde', 'locked' => ! $me]),
            'akshorjal' => view('game-jal', $common + ['game' => \App\Support\Akshorjal::day($day), 'locked' => ! $me]),
        };
    }

    /** D331: আজকের আড্ডা, a short message under today's games, for players who have played today. */
    public function talk(Request $request)
    {
        $request->validate(['body' => ['required', 'string', 'min:2', 'max:300']]);
        $user = $request->user();
        if (! \App\Support\GameCommunity::playedToday($user)) {
            return back()->with('adda', 'আগে আজকের একটা খেলা খেলুন, তারপর আড্ডায় লিখতে পারবেন।');
        }
        if (\Illuminate\Support\Facades\DB::table('game_talk')->where('user_id', $user->id)->where('day', now('Asia/Kolkata')->toDateString())->count() >= \App\Support\GameCommunity::TALK_PER_DAY) {
            return back()->with('adda', 'আজ অনেক লিখেছেন; কাল আবার।');
        }
        $status = \App\Support\GameCommunity::talk($user, (string) $request->input('body'));

        return redirect(Url::to('/khela/aaj').'#adda')->with('adda', ['shown' => 'লেখা উঠেছে।', 'hidden' => 'এই লেখাটা আড্ডায় দেখানো গেল না।', 'wait' => 'লেখাটা একটু পরে দেখা যাবে।'][$status] ?? '');
    }

    /** D331: a reader sends a riddle; the AI decides, one a day is shown with their name. */
    public function sendRiddle(Request $request)
    {
        $data = $request->validate(['riddle' => ['required', 'string', 'min:10', 'max:300'], 'answer' => ['required', 'string', 'min:2', 'max:40']]);
        if (\Illuminate\Support\Facades\DB::table('reader_riddles')->where('user_id', $request->user()->id)->where('created_at', '>=', now()->subDay())->count() >= 3) {
            return back()->with('riddle_sent', 'আজ তিনটে পাঠিয়েছেন; কাল আবার পাঠান।');
        }
        $status = \App\Support\GameCommunity::sendRiddle($request->user(), $data['riddle'], $data['answer']);

        return redirect(Url::to('/khela/dhadha').'#reader-riddle')->with('riddle_sent', ['ok' => 'ধন্যবাদ! ধাঁধাটা রাখা হল; কোনো একদিন এখানে আপনার নামসহ দেখা যাবে।', 'used' => 'ধন্যবাদ! ধাঁধাটা রাখা হল।',
            'no' => 'এই ধাঁধাটা খেলায় নেওয়া গেল না (উত্তরটা মেলেনি বা ধাঁধাটা খুব খোলা)। অন্য একটা পাঠিয়ে দেখুন।', 'wait' => 'ধন্যবাদ! ধাঁধাটা দেখে নেওয়া হবে।'][$status] ?? '');
    }

    /** D331: where a player plays from, for the contest between places. */
    public function region(Request $request)
    {
        $r = (string) $request->input('region', '');
        abort_unless($r === '' || \App\Support\GameCommunity::regionOk($r), 422);
        \Illuminate\Support\Facades\DB::table('users')->where('id', $request->user()->id)->update(['game_region' => $r ?: null]);
        \Illuminate\Support\Facades\Cache::forget('hp.regions.'.now('Asia/Kolkata')->format('Y-m'));

        return redirect(Url::to('/khela/dol').'#regions')->with('team_done', 'region');
    }

    /** D328: পাড়ার দল. The teams this month, the player's own team, and making one. */
    public function teams(Request $request)
    {
        \App\Support\Ads::allow();
        $me = $request->user();

        return view('game-teams', ['teams' => GameSocial::teams(), 'me' => $me, 'mine' => $me ? GameSocial::teamOf($me) : null, 'team' => null, 'members' => [],
            'seo' => new Seo(
                title: 'পাড়ার দল: স্কুল, ক্লাব, পরিবার মিলে খেলুন',
                description: 'হাতপাখার খেলায় দল বেঁধে খেলুন: স্কুল, পাড়ার ক্লাব, প্রবাসের সংগঠন বা পরিবার। দলের সেরা দশজনের মাসের পয়েন্ট মিলে দলের হিসেব।',
                canonical: Url::to('/khela/dol'),
                jsonLd: self::ld('পাড়ার দল', Url::to('/khela/dol'), '', game: false),
            )]);
    }

    public function team(Request $request, string $code)
    {
        $team = \Illuminate\Support\Facades\DB::table('game_teams')->where('code', strtolower($code))->first() ?? abort(404);
        $me = $request->user();
        $row = collect(GameSocial::teams())->firstWhere('id', $team->id);

        return view('game-teams', ['teams' => [], 'me' => $me, 'mine' => $me ? GameSocial::teamOf($me) : null, 'team' => $team, 'row' => $row,
            'members' => GameSocial::members($team->id, $me),
            'seo' => new Seo(title: $team->name.': হাতপাখার খেলার দল', description: $team->name.' দলে যোগ দিন: হাতপাখার রোজকার বাংলা খেলায় একসঙ্গে পয়েন্ট জমান।',
                canonical: Url::to('/khela/dol/'.$team->code), noindex: true)]);
    }

    public function teamStore(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:80']]);
        $name = GameSocial::name($request->input('name'), 40);
        if (! $name) {
            return back()->withErrors(['name' => 'দলের নাম অন্তত দুই অক্ষরের হোক, কোনো লিঙ্ক ছাড়া।'])->withInput();
        }
        if (! GameSocial::teamNameOk($name)) {
            return back()->withErrors(['name' => 'এই নামটা খেলার তালিকায় রাখা যাবে না। অন্য একটা নাম দিন।'])->withInput();
        }
        $code = GameSocial::makeTeam($request->user(), $name, $request->boolean('private'));
        \App\Models\AuditLog::record('games.team_made', null, ['code' => $code, 'name' => $name]);

        return redirect(Url::to('/khela/dol/'.$code))->with('team_done', 'made');
    }

    public function teamJoin(Request $request, string $code)
    {
        $team = \Illuminate\Support\Facades\DB::table('game_teams')->where('code', strtolower($code))->whereNull('hidden_at')->first() ?? abort(404);
        GameSocial::join($request->user(), $team->id);

        return redirect(Url::to('/khela/dol/'.$team->code))->with('team_done', 'joined');
    }

    public function teamLeave(Request $request)
    {
        GameSocial::leave($request->user());

        return redirect(Url::to('/khela/dol'))->with('team_done', 'left');
    }

    /** D243: today's games in one place: what is done, what is left, today's points, and who is ahead. */
    public function hub(Request $request)
    {
        \App\Support\Ads::allow();
        $me = $request->user();

        $count = count(\App\Support\Arcade::ready());

        return view('game-hub', ['me' => $me, 'today' => $me ? GameScores::today($me) : null, 'streak' => $me ? GameScores::streak($me) : null,
            'level' => $me ? GameScores::level(GameScores::lifetime($me)) : null, 'month' => GameScores::board('month', $me, 1),
            // D494: the games home is the খেলাঘর (arcade): today's games on top, then every game on its shelf
            'playedToday' => \App\Support\ArcadeScores::startedToday(),
            'yours' => \App\Support\ArcadeScores::yours($me),
            'arcadeDaily' => self::dailyInTurn(),
            'seo' => new Seo(
                title: 'খেলাঘর: বাংলা ও ইংরেজি '.\App\Support\Bn::num((string) $count).'টি খেলা (Bengali Games)',
                description: 'হাতপাখার খেলাঘর (Bangla khela): শব্দের খেলা, ধাঁধা, শব্দজব্দ, অঙ্কের খেলা, কুইজ আর ঝটপট খেলা এক জায়গায়, বিনামূল্যে। রোজ নতুন ধাঁধা, রোজ ৩০০ পয়েন্ট পর্যন্ত, সপ্তাহের সেরাদের তালিকা।',
                canonical: Url::to('/khela/aaj'),
                jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['খেলা', Url::to('/khela/aaj')]]),
                    JsonLd::listPage('হাতপাখার খেলাঘর: বাংলা ও ইংরেজি খেলা', Url::to('/khela/aaj'), 'হাতপাখার সব খেলা এক জায়গায়, বিনামূল্যে।', \App\Support\Arcade::listed(), 'bn')],
            )]);
    }

    /** D495: the new daily puzzles, turned by the day so that with many of them each has its days among the first six. */
    private static function dailyInTurn(): array
    {
        $games = array_values(array_filter(\App\Support\Arcade::playable(), fn ($g) => $g['kind'] === 'daily' && ! $g['kids']));
        $by = count($games) > 6 ? intdiv((int) strtotime(\App\Support\ArcadeScores::day().' UTC'), 86400) % count($games) : 0;

        return array_merge(array_slice($games, $by), array_slice($games, 0, $by));
    }

    /** D201: three levels a day. মাঝারি keeps the old address; সহজ and কঠিন sit under it. */
    public function crossword(?string $level = null)
    {
        $key = ['' => 'medium', 'sohoj' => 'easy', 'kothin' => 'hard'][(string) $level] ?? abort(404);
        [$name] = WordGame::LEVELS[$key];
        \App\Support\Ads::allow();

        return view('crossword', ['game' => WordGame::crossword(null, $key), 'level' => $key, 'locked' => $key !== 'easy' && ! request()->user(), 'seo' => new Seo(
            title: $key === 'medium' ? 'বাংলা শব্দজব্দ (Bangla Crossword, Shobdojobdo): রোজ নতুন শব্দছক' : 'বাংলা শব্দজব্দ ('.$name.'): রোজকার শব্দছক',
            description: [
                'easy' => 'হাতপাখার রোজকার সহজ শব্দজব্দ: ছোট ছক, চেনা ছোট শব্দ। কি-বোর্ড লাগে না, অক্ষরে টিপলেই হয়।',
                'medium' => 'হাতপাখার রোজকার ছোট শব্দজব্দ। সূত্র দেখে ছক ভরুন; কি-বোর্ড লাগে না, অক্ষরে টিপলেই হয়।',
                'hard' => 'হাতপাখার রোজকার কঠিন শব্দজব্দ: বড় ছক, বইয়ের পাতার শব্দ। সূত্র দেখে ছক ভরুন।',
            ][$key],
            canonical: WordGame::crosswordUrl($key),
            jsonLd: self::ld($key === 'medium' ? 'শব্দজব্দ' : 'শব্দজব্দ ('.$name.')', WordGame::crosswordUrl($key), 'রোজকার বাংলা শব্দজব্দ: সূত্র দেখে ছক ভরুন; কি-বোর্ড লাগে না, অক্ষরে টিপলেই হয়।',
                trail: $key === 'medium' ? [] : [['শব্দজব্দ', WordGame::crosswordUrl('medium')]]),
        )]);
    }

    public function board(Request $request)
    {
        $me = $request->user();
        \App\Support\Ads::allow();
        GameTitles::award();   // the 1st of the month writes last month's names down; this is the safety net
        $boards = ['today' => GameScores::board('today', $me), 'sweek' => GameScores::board('sweek', $me), 'month' => GameScores::board('month', $me), 'year' => GameScores::board('year', $me)];
        $ids = array_values(array_unique(array_merge(...array_map(fn ($b) => array_column($b['rows'], 'user_id'), array_values($boards)))));

        return view('game-board', ['stage' => \App\Support\ArcadeStage::games($me), 'newcomers' => GameScores::newcomers($me), 'boards' => $boards, 'me' => $me, 'hall' => GameTitles::hall(), 'marks' => GameTitles::marks(), 'levels' => GameScores::levelNames($ids), 'seo' => new Seo(
            title: 'সেরাদের তালিকা: খেলার লিডারবোর্ড, সপ্তাহ, মাস ও বছরের সেরা',
            description: 'হাতপাখার অক্ষর সাজাও, ধাঁধা, শব্দজব্দ আর প্রবাদ পূরণে আজ, এ মাসে আর এ বছরে কারা এগিয়ে; আর আগের মাস ও বছরের সেরাদের নাম।',
            canonical: Url::to('/khela/board'),
            jsonLd: self::ld('সেরাদের তালিকা', Url::to('/khela/board'), '', game: false),
        )]);
    }

    /** A signed-in player's result of the day. */
    public function score(Request $request)
    {
        $data = $request->validate(['game' => ['required', 'string'], 'day' => ['required', 'date_format:Y-m-d'], 'seconds' => ['required', 'integer', 'min:1'],
            'results' => ['nullable', 'array', 'max:10'], 'hints' => ['nullable', 'integer'], 'solved' => ['nullable', 'boolean'],
            'words' => ['nullable', 'array', 'max:300'], 'words.*' => ['string', 'max:40']]);
        $points = GameScores::points($data['game'], $data, $data['day']);
        if ($points === null) {
            return response()->json(['ok' => false], 422);
        }
        $user = $request->user();
        $before = GameScores::board('month', $user, 0)['mine']['rank'] ?? 0;
        $new = GameScores::record($user, $data['game'], $data['day'], $points, (int) $data['seconds']);
        $keepsake = $new ? \App\Support\GameFestival::keep($user->id, $data['day']) : null;   // D331: once a festival
        $today = GameScores::today($user, $data['day']);
        $mine = GameScores::board('month', $user, 0)['mine'];
        $streak = GameScores::streak($user);
        // the next game not played today, in the order of the games' menu
        $urls = ['word' => Url::to('/khela'), 'riddle' => Url::to('/khela/dhadha'), 'cross' => WordGame::crosswordUrl('medium'), 'probad' => Url::to('/khela/probad'),
            'banan' => Url::to('/khela/banan'), 'ekshobde' => Url::to('/khela/ek-shobde'), 'jal' => Url::to('/khela/akshorjal'), 'quiz' => Url::to('/khela/quiz')];
        $next = $data['game'] === 'riddle' && ! isset($today['games']['riddle2']) ? ['name' => 'কঠিন ধাঁধা', 'url' => Url::to('/khela/dhadha/kothin')] : null;
        // D330: today's three first, then the rest in the menu's order
        $order = array_flip(GameScores::suggest($user));
        $byChoice = $today['groups'];
        usort($byChoice, fn ($a, $b) => [$order[$a['key']] ?? 9] <=> [$order[$b['key']] ?? 9]);
        foreach ($byChoice as $g) {
            if (! $g['done'] && ! $next && ($g['key'] !== 'quiz' || WeeklyQuiz::live())) {
                $next = ['name' => $g['name'], 'url' => $urls[$g['key']]];
            }
        }
        if (! $next && isset($today['games']['riddle']) && ! isset($today['games']['riddle2'])) {
            $next = ['name' => 'কঠিন ধাঁধা', 'url' => Url::to('/khela/dhadha/kothin')];
        }
        $level = GameScores::level(GameScores::lifetime($user));
        $week = GameScores::board('sweek', $user, 0)['mine'];   // D329

        $quizOpen = (bool) WeeklyQuiz::live();
        $groups = array_values(array_filter($today['groups'], fn ($g) => $g['key'] !== 'quiz' || $g['done'] || $quizOpen));

        return response()->json(['ok' => true, 'points' => $points, 'streak' => $streak['now'], 'mend' => $streak['mend'], 'keepsake' => $keepsake, 'today' => ['total' => $today['total'], 'max' => GameScores::DAY_MAX, 'groups' => $groups],
            'rank' => ['now' => $mine['rank'] ?? 0, 'up' => $new && $before && ($mine['rank'] ?? 0) ? max(0, $before - $mine['rank']) : 0, 'gap' => $mine['gap'] ?? null],
            'week' => ['rank' => $week['rank'] ?? 0, 'gap' => $week['gap'] ?? null, 'days' => GameScores::weekDays($user)],
            'next' => $next, 'level' => ['name' => $level['name'], 'nextName' => $level['nextName'], 'left' => $level['left'], 'percent' => $level['percent']]]);
    }

    /** D179: a player says a word, clue or riddle is wrong. No account needed. */
    public function report(Request $request)
    {
        $data = $request->validate(['game' => ['required', 'in:word,riddle,riddle2,cross,cross1,cross3,probad,banan,ekshobde'], 'word' => ['required', 'string', 'max:200'],
            'reason' => ['required', 'in:'.implode(',', array_keys(\App\Support\WordReports::REASONS))], 'note' => ['nullable', 'string', 'max:300']]);
        $ok = \App\Support\WordReports::store($request, in_array($data['game'], ['riddle', 'riddle2'], true) ? 'riddle' : (isset(WordChoice::GAMES[$data['game']]) || $data['game'] === 'probad' ? $data['game'] : 'word'), $data['word'], $data['reason'], $data['note'] ?? null);

        return response()->json(['ok' => $ok], $ok ? 200 : 422);
    }
}
