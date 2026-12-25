<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Notifications\TemplateMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Part D: the notes that bring a writer or a reader back, each behind its own switch in /desk → নিজে থেকে চলা কাজ
 * (Handover::NOTES), every one OFF until the owner switches it on:
 *
 *   reads      a writer's piece passes its first 100, 500 or 1,000 reads: one e-mail and a line on "আমার লেখা"
 *   welcome    three short letters in a new member's first week (day 0, 3 and 7)
 *   followers  on Sunday, one letter to a writer who gained followers in the last seven days
 *
 * Rules for all three: nothing while the switch is off; only what happened after it was switched on (never the
 * backlog); never to someone who switched letters off, to a bounced or bot address, or to the desk's byline; each
 * note is claimed in come_back_notes before it is sent, so a crash never sends it twice; at most PER_RUN an hour.
 * Mail must be real (D271): on staging nothing is sent and nothing is marked.
 */
final class ComeBack
{
    public const MARKS = [100, 500, 1000];

    /** letter => days after the account was opened */
    public const WELCOME = [1 => 0, 2 => 3, 3 => 7];

    /** At least this long between two welcome letters to one person. */
    public const WELCOME_GAP_HOURS = 44;

    public const PER_RUN = 40;

    public static function anyOn(): bool
    {
        return Handover::sends('reads') || Handover::sends('welcome');
    }

    /** Hourly. One job failing never stops the other. @return array<string, int> */
    public static function hourly(): array
    {
        return ['reads' => (int) rescue(fn () => self::reads(), 0, true), 'welcome' => (int) rescue(fn () => self::welcome(), 0, true)];
    }

    /** True when this call recorded the note (so it is ours to send); false when it was there already. */
    public static function claim(string $kind, int $userId, string $ref, array $meta = [], bool $sent = true): bool
    {
        return DB::table('come_back_notes')->insertOrIgnore(['kind' => $kind, 'user_id' => $userId, 'ref' => $ref,
            'meta' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null, 'sent_at' => $sent ? now() : null, 'created_at' => now()]) > 0;
    }

    /** One-click "no more letters" for these notes (the account's letters switch; signed, no sign-in). */
    public static function stopUrl(User $u): string
    {
        return URL::signedRoute('comeback.stop', ['user' => $u->id]);
    }

    private static function reachable(?User $u): bool
    {
        return $u !== null && filled($u->email) && ! $u->mail_opt_out && ! $u->spam_reason && $u->email_verified_at !== null;
    }

    /** Never throws; false when the letter could not go. */
    /**
     * The end of each of these letters: the one-click stop link and, only if MAIL_POSTAL_ADDRESS is set, the postal
     * address under it (the same rule as the printables letters).
     */
    public static function stopLine(User $u): string
    {
        $postal = trim((string) config('mail.postal_address'));

        return self::stopUrl($u).($postal !== '' ? "\n\nহাতপাখা · ".$postal : '');
    }

    private static function mail(User $u, TemplateMail $letter): bool
    {
        return MailRetry::send(fn () => $u->notify($letter));
    }

    // ---- reads: a piece's first 100, 500, 1,000 ----

    public static function reads(): int
    {
        $since = Handover::noteSince('reads');
        if (! $since || ! BulkMail::real()) {
            return 0;
        }
        $totals = DB::table('post_views')->groupBy('post_id')->selectRaw('post_id, sum(views) as v')->havingRaw('sum(views) >= ?', [self::MARKS[0]])->pluck('v', 'post_id');
        // The first run after the switch came on only notes what was already passed: those are never told.
        $baseline = \App\Models\Setting::get('handover.note.reads.base') !== $since->toIso8601String();
        $sent = 0;
        foreach ($totals as $postId => $views) {
            $passed = array_values(array_filter(self::MARKS, fn ($m) => $views >= $m));
            $new = array_values(array_filter($passed, fn ($m) => self::claim('reads', 0, $postId.':'.$m, [], false)));
            if ($baseline || ! $new || $sent >= self::PER_RUN) {
                continue;
            }
            $mark = max($new);   // a piece that jumped past two marks is told the higher one only
            $post = Post::published()->with('authors.user')->find($postId);
            if (! $post) {
                continue;
            }
            $told = false;
            foreach ($post->authors as $a) {
                if ($a->is_desk || ! self::reachable($a->user)) {
                    continue;
                }
                $told = self::mail($a->user, new TemplateMail('reads_mark', ['{লেখা}' => $post->title, '{সংখ্যা}' => Bn::num(number_format($mark)), '{বন্ধের_লিংক}' => self::stopLine($a->user)], Url::to('/account/stats'), $post->id)) || $told;
            }
            if ($told) {
                DB::table('come_back_notes')->where(['kind' => 'reads', 'user_id' => 0, 'ref' => $postId.':'.$mark])->update(['sent_at' => now()]);
                $sent++;
            }
        }
        if ($baseline) {
            \App\Models\Setting::put('handover.note.reads.base', $since->toIso8601String());
        }

        return $sent;
    }

    /**
     * The line a writer sees on "আমার লেখা": marks their pieces passed in the last 30 days (only ones that were told,
     * so only while the switch is, or was, on). @return list<array{post: Post, mark: int}>
     */
    public static function readNotices(array $postIds): array
    {
        if (! $postIds) {
            return [];
        }
        $rows = DB::table('come_back_notes')->where('kind', 'reads')->where('user_id', 0)->whereNotNull('sent_at')->where('sent_at', '>=', now()->subDays(30))
            ->where(fn ($q) => collect($postIds)->each(fn ($id) => $q->orWhere('ref', 'like', $id.':%')))->latest('sent_at')->limit(5)->get(['ref']);
        $posts = Post::published()->whereIn('id', $rows->map(fn ($r) => (int) explode(':', $r->ref)[0]))->get()->keyBy('id');

        return $rows->map(fn ($r) => ['post' => $posts[(int) explode(':', $r->ref)[0]] ?? null, 'mark' => (int) explode(':', $r->ref)[1]])->filter(fn ($r) => $r['post'])->values()->all();
    }

    // ---- welcome: three letters in the first week ----

    public static function welcome(): int
    {
        $since = Handover::noteSince('welcome');
        if (! $since || ! BulkMail::real()) {
            return 0;
        }
        $from = $since->gt(now()->subDays(12)) ? $since : now()->subDays(12);   // someone who verified late still gets them; nobody older than 12 days
        $sent = 0;
        $users = User::where('created_at', '>=', $from)->whereNotNull('email_verified_at')->where('mail_opt_out', false)->whereNull('spam_reason')->orderBy('id')->limit(400)->get();
        foreach ($users as $u) {
            if ($sent >= self::PER_RUN) {
                break;
            }
            $done = DB::table('come_back_notes')->where('kind', 'welcome')->where('user_id', $u->id)->pluck('created_at', 'ref');
            $next = collect(array_keys(self::WELCOME))->first(fn ($n) => ! isset($done[(string) $n]));
            if (! $next || $u->created_at->copy()->addDays(self::WELCOME[$next])->gt(now())
                || ($done->isNotEmpty() && Carbon::parse($done->max())->gt(now()->subHours(self::WELCOME_GAP_HOURS)))) {
                continue;
            }
            if (! self::claim('welcome', $u->id, (string) $next)) {
                continue;
            }
            [$url, $values] = match ($next) {
                1 => [Morning::url(), []],
                2 => [Url::to('/dharabahik'), []],
                default => [WriterPromise::url(), ['{উত্তরের_সময়}' => Review::REPLY_TEXT]],
            };
            if (self::mail($u, new TemplateMail('welcome_'.$next, $values + ['{বন্ধের_লিংক}' => self::stopLine($u)], $url))) {
                $sent++;
            } else {
                DB::table('come_back_notes')->where(['kind' => 'welcome', 'user_id' => $u->id, 'ref' => (string) $next])->delete();   // tried again next hour
            }
        }

        return $sent;
    }

    // ---- followers: Sunday's digest ----

    public static function followers(): int
    {
        $since = Handover::noteSince('followers');
        if (! $since || ! BulkMail::real()) {
            return 0;
        }
        $week = now('Asia/Kolkata')->format('o-\WW');
        $from = $since->gt(now()->subDays(7)) ? $since : now()->subDays(7);
        $new = DB::table('follows')->where('created_at', '>=', $from)->groupBy('author_id')->selectRaw('author_id, count(*) as n')->pluck('n', 'author_id');
        $sent = 0;
        foreach (Author::with('user')->whereIn('id', $new->keys())->where('is_desk', false)->whereNotNull('user_id')->get()->groupBy('user_id') as $authors) {
            $u = $authors->first()->user;
            $n = (int) $authors->sum(fn (Author $a) => (int) $new[$a->id]);
            if (! self::reachable($u) || $n < 1 || ! self::claim('followers', $u->id, $week, ['n' => $n])) {
                continue;
            }
            $all = (int) DB::table('follows')->whereIn('author_id', $authors->pluck('id'))->distinct()->count('user_id');
            $sent += (int) self::mail($u, new TemplateMail('new_followers', ['{সংখ্যা}' => Bn::num((string) $n), '{মোট}' => Bn::num((string) $all), '{বন্ধের_লিংক}' => self::stopLine($u)], Url::to('/account/stats')));
        }

        return $sent;
    }
}
