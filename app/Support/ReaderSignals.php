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

    public const NOTE_MAX = 300;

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
                $update[$col] = DB::raw($col.' + '.$n);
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
    public static function answer(string $kind, string $answer, ?string $note = null, ?int $postId = null, ?int $userId = null): bool
    {
        $choices = ['gate' => self::GATE, 'writer' => self::WRITER][$kind] ?? [];
        if (! isset($choices[$answer])) {
            return false;
        }
        $note = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $note)));
        DB::table('feedback_answers')->insert([
            'kind' => $kind, 'answer' => $answer, 'note' => $note !== '' ? mb_substr($note, 0, self::NOTE_MAX) : null,
            'post_id' => $postId, 'user_id' => $userId, 'created_at' => now(),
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
                        ->selectRaw('sum(reads) as reads, sum(q100) as done, sum(gate_shown) as shown, sum(gate_click) as click')->first();

                    return ['id' => $p->id, 'no' => (int) $p->episode_no, 'title' => $p->title, 'views' => $v, 'reads' => (int) ($r->reads ?? 0),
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
            ->groupBy('posts.id', 'posts.title')->havingRaw('sum(read_stats.reads) >= 20')
            ->selectRaw('posts.id, posts.title, sum(read_stats.reads) as reads, sum(read_stats.q25) as q25, sum(read_stats.q50) as q50, sum(read_stats.q75) as q75, sum(read_stats.q100) as q100')
            ->get()->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'reads' => (int) $r->reads, 'half' => (int) round(100 * $r->q50 / $r->reads), 'done' => (int) round(100 * $r->q100 / $r->reads)]);
        $all = DB::table('read_stats')->where('day', '>=', $from)->selectRaw('sum(reads) as reads, sum(q25) as q25, sum(q50) as q50, sum(q75) as q75, sum(q100) as q100')->first();

        return [
            'days' => $days,
            'gate' => ['shown' => (int) ($gate->shown ?? 0), 'click' => (int) ($gate->click ?? 0), 'answers' => $count('gate'), 'notes' => $notes('gate')],
            'writer' => ['answers' => $count('writer'), 'notes' => $notes('writer')],
            'misses' => DB::table('search_misses')->where('last_at', '>=', $since)->orderByDesc('times')->orderByDesc('last_at')->limit(50)->get(['shown', 'times', 'last_at'])->all(),
            'serials' => $serials,
            'depth' => ['reads' => (int) ($all->reads ?? 0), 'q25' => (int) ($all->q25 ?? 0), 'q50' => (int) ($all->q50 ?? 0), 'q75' => (int) ($all->q75 ?? 0), 'q100' => (int) ($all->q100 ?? 0)],
            'left' => $pieces->sortBy('done')->take(10)->values()->all(),
            'kept' => $pieces->sortByDesc('done')->take(10)->values()->all(),
        ];
    }
}
