<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Serial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D438 (owner, 2026-12-17): what readers tell us without filling a form. Four things, all kept as totals:
 * how far readers get in a piece, what happens at the serials' sign-in box (and why a guest did not sign in),
 * searches that found nothing, and how sending a piece went for a writer. The desk page "পাঠক কী বলছেন" shows them.
 * No cookie, no IP and no account is kept for readers; a writer's answer stays with their account.
 */
final class ReaderSignals
{
    /** Why a guest did not sign in at the box: answer key => what the button says. */
    public const GATE = [
        'hassle' => 'সাইন ইন করা ঝামেলা লাগল',
        'later' => 'পরে করব',
        'story' => 'গল্পটা তেমন টানল না',
        'trust' => 'ই-মেল বা তথ্য দিতে চাই না',
        'other' => 'অন্য কারণ',
    ];

    /** How sending a piece went: answer key => what the button says. */
    public const WRITER = [
        'easy' => 'সহজ ছিল',
        'ok' => 'মোটামুটি',
        'hard' => 'কঠিন লাগল',
    ];

    /** D439 "এই পাতা কাজে লাগল?" on reference pages and tools: answer key => what the button says (Bengali, English). */
    public const PAGE = [
        'yes' => ['হ্যাঁ', 'Yes'],
        'no' => ['না', 'No'],
    ];

    /** Kinds of page (App\Support\Analytics::group) that end with the question, and those whose reading depth is measured. */
    private const ASK = ['reference', 'tool'];

    /**
     * D470 (owner, 2026-12-23: "add the helpful question to all these pages"): the printable and children's pages, which
     * no address pattern names. Their hub pages (lists of links) are not asked, like /tools/ and /janun/.
     */
    /** D529: the first full day বাংলা শিখি downloads are counted without programs. */
    public const PEOPLE_FROM = '2026-12-29';

    private const ASK_CONTROLLERS = ['PrintablesController', 'TracingSheetsController', 'KidsLearningController', 'KidsPlayController', 'ActivityPacksController',
        'ChartMakersController', 'ColoringPagesController', 'DotsAndDaysController', 'PuzzlePagesController'];

    private const ASK_NOT = ['/kids/', '/free-printables/', '/coloring-pages/'];

    private static function printable(\Illuminate\Http\Request $request, string $path): bool
    {
        $controller = class_basename(explode('@', (string) $request->route()?->getActionName())[0]);

        return in_array($controller, self::ASK_CONTROLLERS, true) && ! in_array($path, self::ASK_NOT, true);
    }

    private const DEPTH = ['reference', 'english'];

    /** Kinds never counted here: pieces have their own counter (D54); account and writing pages are private. */
    private const SKIP = ['piece', 'writer'];

    public const NOTE_MAX = 300;

    /**
     * D439: what the layout prints on a page that is not a piece, so its visit can be counted: the address, a short
     * proof that this site drew the page (so nobody can fill the table with made-up addresses), and what to measure.
     * Null on pages that are not counted: anything not found by search engines (errors, search, previews, accounts).
     *
     * @return array{path: string, key: string, kind: string, depth: bool, ask: bool}|null
     */
    public static function page(\Illuminate\Http\Request $request, \App\Seo\Seo $seo): ?array
    {
        $path = self::path($request->getPathInfo());
        if ($path === null) {
            return null;
        }
        $kind = Analytics::group($path, $seo->type);
        // D471: a subscriber's pack page and the printables library are private and never indexed, yet they end with the
        // question too: their controller asks for it. The address kept is the path alone; the key in ?k= is never part of it.
        if ($request->isMethod('GET') && $request->attributes->get('hp.helpful') === true) {
            return ['path' => $path, 'key' => self::pageKey($path), 'kind' => $kind, 'depth' => false, 'ask' => true];
        }
        if (! $request->isMethod('GET') || $seo->noindex || in_array($kind, self::SKIP, true)
            || $request->is(...\App\Http\Middleware\GuestPageCache::PRIVATE)) {
            return null;
        }
        $kids = (bool) $request->attributes->get('hp.no_ads') || $kind === 'learn';   // D101: where children read, a plain total only
        $index = in_array($path, ['/janun/', '/tools/'], true);

        return ['path' => $path, 'key' => self::pageKey($path), 'kind' => $kind,
            'depth' => ! $kids && in_array($kind, self::DEPTH, true),
            'ask' => ! $kids && ! $index && (in_array($kind, self::ASK, true) || self::printable($request, $path))];
    }

    /** An address as it is kept: decoded, one trailing slash, no query; null when it is not a plain page address. */
    public static function path(string $path): ?string
    {
        $path = '/'.trim(rawurldecode($path), '/');
        $path = $path === '/' ? '/' : $path.'/';

        return mb_strlen($path) <= 160 && preg_match('#^/[\p{L}\p{M}\p{N}@._/-]*$#u', $path) && ! str_contains($path, '//') ? $path : null;
    }

    public static function pageKey(string $path): string
    {
        return substr(hash_hmac('sha256', 'page|'.$path, (string) config('app.key')), 0, 20);
    }

    /** A visit to a page that is not a piece ($source: search, social, internal or null), or how far the reader got ($depth). */
    public static function pageView(string $path, ?string $source, ?int $depth = null): void
    {
        $add = $depth === null
            ? ['views' => 1, 'search' => (int) ($source === 'search'), 'social' => (int) ($source === 'social'), 'internal' => (int) ($source === 'internal')]
            : ['reads' => 1, 'q25' => (int) ($depth >= 25), 'q50' => (int) ($depth >= 50), 'q75' => (int) ($depth >= 75), 'q100' => (int) ($depth >= 95)];
        $update = [];
        foreach ($add as $col => $n) {
            if ($n) {
                $update[$col] = DB::raw(DB::getQueryGrammar()->wrap($col).' + '.$n);
            }
        }
        DB::table('page_stats')->upsert(['path' => $path, 'day' => now('Asia/Kolkata')->toDateString(), 'kind' => Analytics::group($path)] + $add, ['path', 'day'], $update);
    }


    /** A reader's furthest point in a piece (0–100) and what they met at the sign-in box (0 nothing, 1 saw it, 2 pressed a button). */
    public static function read(int $postId, int $depth, int $gate): void
    {
        $add = [
            'reads' => $gate ? 0 : 1,
            'q25' => (int) (! $gate && $depth >= 25), 'q50' => (int) (! $gate && $depth >= 50),
            'q75' => (int) (! $gate && $depth >= 75), 'q100' => (int) (! $gate && $depth >= 95),
            'gate_shown' => (int) ($gate === 1), 'gate_click' => (int) ($gate === 2),
        ];
        if (! array_filter($add)) {
            return;
        }
        $update = [];
        foreach ($add as $col => $n) {
            if ($n) {
                $update[$col] = DB::raw(DB::getQueryGrammar()->wrap($col).' + '.$n);
            }
        }
        DB::table('read_stats')->upsert(['post_id' => $postId, 'day' => now('Asia/Kolkata')->toDateString()] + $add, ['post_id', 'day'], $update);
    }

    /** A search that found nothing. Only words a person might type are kept (no links, no long strings). */
    public static function miss(string $typed): void
    {
        $typed = trim(preg_replace('/\s+/u', ' ', $typed));
        $term = BnSearch::key($typed);
        if (mb_strlen($term) < 2 || mb_strlen($term) > 60 || count(explode(' ', $term)) > 6
            || preg_match('~https?:|www\.|[<>{}=@]|\.(com|in|net|org|ru|php)\b~iu', $typed) || preg_match('/^\d+$/', $term)) {
            return;
        }
        $row = DB::table('search_misses')->where('term', $term)->first();
        if ($row) {
            DB::table('search_misses')->where('id', $row->id)->update(['times' => $row->times + 1, 'shown' => mb_substr($typed, 0, 120), 'last_at' => now()]);

            return;
        }
        rescue(fn () => DB::table('search_misses')->insert(['term' => $term, 'shown' => mb_substr($typed, 0, 120), 'times' => 1, 'last_at' => now()]), null, false);
    }

    /** A one-tap answer, with the few words the person may have added. Unknown answers are dropped. */
    public static function answer(string $kind, string $answer, ?string $note = null, ?int $postId = null, ?int $userId = null, ?string $path = null): bool
    {
        $choices = ['gate' => self::GATE, 'writer' => self::WRITER, 'page' => self::PAGE][$kind] ?? [];
        if (! isset($choices[$answer])) {
            return false;
        }
        $note = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $note)));
        DB::table('feedback_answers')->insert([
            'kind' => $kind, 'answer' => $answer, 'note' => $note !== '' ? mb_substr($note, 0, self::NOTE_MAX) : null,
            'post_id' => $postId, 'user_id' => $userId, 'path' => $path, 'created_at' => now(),
        ]);

        return true;
    }

    /** The signed link in the "we received your piece" e-mail: opens the question with this answer chosen. */
    public static function writerUrl(int $userId, string $answer): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute('writer.feedback', now()->addDays(30), ['user' => $userId, 'a' => $answer]);
    }

    /** The question as it sits in the receipt e-mail (three links; the answer is saved only on the page it opens). */
    public static function writerMailLine(int $userId): \Illuminate\Support\HtmlString
    {
        $links = [];
        foreach (self::WRITER as $key => $label) {
            $links[] = '<a href="'.e(self::writerUrl($userId, $key)).'" style="font-weight:bold">'.e($label).'</a>';
        }

        return new \Illuminate\Support\HtmlString('<strong>লেখা পাঠাতে কেমন লাগল?</strong> এক চাপে জানান: '.implode(' · ', $links));
    }

    /**
     * Everything the desk page shows, for the last $days days.
     *
     * @return array<string, mixed>
     */
    public static function report(int $days = 30): array
    {
        $from = now('Asia/Kolkata')->subDays($days - 1)->toDateString();
        $since = Carbon::parse($from, 'Asia/Kolkata')->utc();
        $count = fn (string $kind) => DB::table('feedback_answers')->where('kind', $kind)->where('created_at', '>=', $since)
            ->selectRaw('answer, count(*) as n')->groupBy('answer')->pluck('n', 'answer')->all();
        $notes = fn (string $kind) => DB::table('feedback_answers')->where('kind', $kind)->whereNotNull('note')
            ->where('created_at', '>=', $since)->latest('id')->limit(40)->get(['answer', 'note', 'created_at', 'post_id'])->all();

        $gate = DB::table('read_stats')->where('day', '>=', $from)->selectRaw('sum(gate_shown) as shown, sum(gate_click) as click')->first();

        // Serials: each running or recent serial, episode by episode: readers, and how many read to the end.
        $serials = [];
        $serialIds = DB::table('posts')->join('post_views', 'post_views.post_id', '=', 'posts.id')->whereNotNull('posts.serial_id')
            ->where('post_views.day', '>=', $from)->groupBy('posts.serial_id')->orderByRaw('sum(post_views.views) desc')->limit(12)->pluck('posts.serial_id');
        foreach (Serial::whereIn('id', $serialIds)->get(['id', 'title', 'slug'])->sortBy(fn ($s) => $serialIds->search($s->id)) as $serial) {
            $rows = Post::published()->where('serial_id', $serial->id)->orderBy('episode_no')
                ->toBase()->get(['id', 'episode_no', 'title'])->map(function ($p) use ($from) {
                    $v = (int) DB::table('post_views')->where('post_id', $p->id)->where('day', '>=', $from)->sum('views');
                    $r = DB::table('read_stats')->where('post_id', $p->id)->where('day', '>=', $from)
                        ->selectRaw('sum(`reads`) as rd, sum(q100) as done, sum(gate_shown) as shown, sum(gate_click) as click')->first();

                    return ['id' => $p->id, 'no' => (int) $p->episode_no, 'title' => $p->title, 'views' => $v, 'reads' => (int) ($r->rd ?? 0),
                        'done' => (int) ($r->done ?? 0), 'shown' => (int) ($r->shown ?? 0), 'click' => (int) ($r->click ?? 0)];
                })->filter(fn ($e) => $e['views'] > 0 || $e['shown'] > 0)->values()->all();
            if ($rows) {
                // The biggest loss of readers from one episode to the next (only where there is enough to compare).
                $drop = null;
                for ($i = 1; $i < count($rows); $i++) {
                    $a = $rows[$i - 1]['views'];
                    $b = $rows[$i]['views'];
                    if ($a >= 10 && $b < $a && (! $drop || ($a - $b) / $a > $drop['share'])) {
                        $drop = ['from' => $rows[$i - 1]['no'], 'to' => $rows[$i]['no'], 'share' => ($a - $b) / $a];
                    }
                }
                $serials[] = ['title' => $serial->title, 'rows' => $rows, 'drop' => $drop];
            }
        }

        // Pieces readers leave early or read to the end (at least 20 heard readers, so one visit does not decide).
        $pieces = DB::table('read_stats')->join('posts', 'posts.id', '=', 'read_stats.post_id')->where('read_stats.day', '>=', $from)
            ->groupBy('posts.id', 'posts.title')->havingRaw('sum(read_stats.`reads`) >= 20')
            ->selectRaw('posts.id, posts.title, sum(read_stats.`reads`) as rd, sum(read_stats.q25) as q25, sum(read_stats.q50) as q50, sum(read_stats.q75) as q75, sum(read_stats.q100) as q100')
            ->get()->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'reads' => (int) $r->rd, 'half' => (int) round(100 * $r->q50 / $r->rd), 'done' => (int) round(100 * $r->q100 / $r->rd)]);
        $all = DB::table('read_stats')->where('day', '>=', $from)->selectRaw('sum(`reads`) as rd, sum(q25) as q25, sum(q50) as q50, sum(q75) as q75, sum(q100) as q100')->first();

        // D439: pages that are not pieces: the most visited, and what readers said to "did this page help?".
        $pages = DB::table('page_stats')->where('day', '>=', $from)->groupBy('path', 'kind')
            ->selectRaw('path, kind, sum(views) as views, sum(search) as search, sum(`reads`) as rd, sum(q100) as done')
            ->orderByRaw('sum(views) desc')->limit(40)->get()
            ->map(fn ($r) => ['path' => $r->path, 'kind' => $r->kind, 'views' => (int) $r->views, 'search' => (int) $r->search,
                'done' => $r->rd >= 20 ? (int) round(100 * $r->done / $r->rd) : null])->all();
        $helpful = DB::table('feedback_answers')->where('kind', 'page')->where('created_at', '>=', $since)->whereNotNull('path')->groupBy('path')
            ->selectRaw("path, sum(case when answer = 'yes' then 1 else 0 end) as y, sum(case when answer = 'no' then 1 else 0 end) as n")
            ->orderByRaw("sum(case when answer = 'no' then 1 else 0 end) desc")->orderByRaw('count(*) desc')->limit(30)->get()
            ->map(fn ($r) => ['path' => $r->path, 'yes' => (int) $r->y, 'no' => (int) $r->n])->all();
        $helpNotes = DB::table('feedback_answers')->where('kind', 'page')->whereNotNull('note')->where('created_at', '>=', $since)
            ->latest('id')->limit(40)->get(['answer', 'note', 'created_at', 'path'])->all();

        return [
            'pages' => $pages,
            'helpful' => ['answers' => $count('page'), 'rows' => $helpful, 'notes' => $helpNotes],
            'days' => $days,
            'gate' => ['shown' => (int) ($gate->shown ?? 0), 'click' => (int) ($gate->click ?? 0), 'answers' => $count('gate'), 'notes' => $notes('gate')],
            'writer' => ['answers' => $count('writer'), 'notes' => $notes('writer')],
            'misses' => DB::table('search_misses')->where('last_at', '>=', $since)->orderByDesc('times')->orderByDesc('last_at')->limit(50)->get(['shown', 'times', 'last_at'])->all(),
            'serials' => $serials,
            'more' => rescue(fn () => self::more($from, $since), [], false),   // D515
            'depth' => ['reads' => (int) ($all->rd ?? 0), 'q25' => (int) ($all->q25 ?? 0), 'q50' => (int) ($all->q50 ?? 0), 'q75' => (int) ($all->q75 ?? 0), 'q100' => (int) ($all->q100 ?? 0)],
            'left' => $pieces->sortBy('done')->take(10)->values()->all(),
            'kept' => $pieces->sortByDesc('done')->take(10)->values()->all(),
        ];
    }

    /**
     * D515 (desk review: "counted and never shown"): four things the site has counted all along and no desk page read:
     * visits through the share links, lesson sheets downloaded, the feelings of readers who are not signed in, and who
     * follows which serial. Totals only; nothing here names a reader.
     *
     * @return array<string, mixed>
     */
    public static function more(string $from, Carbon $since): array
    {
        $via = DB::table('share_visits')->where('day', '>=', $from)->selectRaw('via, SUM(visits) as n')->groupBy('via')->pluck('n', 'via')->map(fn ($n) => (int) $n)->all();
        $shared = DB::table('share_visits')->join('posts', 'posts.id', '=', 'share_visits.post_id')->where('share_visits.day', '>=', $from)
            ->selectRaw('posts.title as title, SUM(share_visits.visits) as n')->groupBy('posts.id', 'posts.title')->orderByDesc('n')->limit(5)->get()
            ->map(fn ($r) => ['title' => (string) $r->title, 'n' => (int) $r->n])->all();
        $people = max($from, self::PEOPLE_FROM);   // D529: before this day the count was mostly programs
        $sheets = DB::table('learn_downloads')->where('day', '>=', $people)->selectRaw('file, SUM(`count`) as n')->groupBy('file')->orderByDesc('n')->limit(8)->get()
            ->map(fn ($r) => ['file' => (string) $r->file, 'n' => (int) $r->n])->all();
        $feel = DB::table('guest_feelings')->where('created_at', '>=', $since)->selectRaw('feeling, COUNT(*) as n')->groupBy('feeling')->pluck('n', 'feeling')->map(fn ($n) => (int) $n)->all();
        $accounts = DB::table('serial_follows')->selectRaw('serial_id, COUNT(*) as n')->groupBy('serial_id')->pluck('n', 'serial_id');
        $fresh = DB::table('serial_follows')->where('created_at', '>=', $since)->selectRaw('serial_id, COUNT(*) as n')->groupBy('serial_id')->pluck('n', 'serial_id');
        $mail = DB::table('serial_mail_follows')->whereNotNull('confirmed_at')->selectRaw('serial_id, COUNT(*) as n')->groupBy('serial_id')->pluck('n', 'serial_id');
        $ids = $accounts->keys()->merge($mail->keys())->unique()->all();
        $follow = DB::table('serials')->whereIn('id', $ids)->get(['id', 'title'])
            ->map(fn ($r) => ['title' => (string) $r->title, 'accounts' => (int) ($accounts[$r->id] ?? 0), 'fresh' => (int) ($fresh[$r->id] ?? 0), 'mail' => (int) ($mail[$r->id] ?? 0)])
            ->sortByDesc(fn ($r) => $r['accounts'] + $r['mail'])->take(10)->values()->all();

        return [
            'via' => $via, 'viaTotal' => array_sum($via), 'shared' => $shared,
            'sheets' => $sheets, 'sheetsTotal' => (int) DB::table('learn_downloads')->where('day', '>=', $people)->sum('count'),
            'sheetsOld' => (int) DB::table('learn_downloads')->where('day', '>=', $from)->where('day', '<', self::PEOPLE_FROM)->sum('count'),
            'feel' => $feel, 'feelTotal' => array_sum($feel),
            'follow' => $follow,
        ];
    }
}
