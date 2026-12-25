<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Part D: when a signed-in reader was last here. Two times are kept on the account (seen_at: the visit going on;
 * seen_before_at: when the visit before it ended) and one row a day in visit_days. A visit ends after GAP_HOURS
 * without a page. From these: the "আপনি শেষ আসার পর" strip on /aaj/ and in the library (never on the home page:
 * D288 keeps that the same for everyone), and the desk's count of readers who come back in week 2 and week 4.
 * Only the day and the time are kept, never which page.
 */
final class Visits
{
    public const GAP_HOURS = 3;

    /** How often seen_at is written while a visit goes on. */
    public const EVERY_MINUTES = 10;

    /** Called once a page for a signed-in reader (middleware SeenToday). At most one small write every ten minutes. */
    public static function touch(User $user): void
    {
        $now = now();
        $seen = $user->seen_at;
        if ($seen && $seen->gt($now->copy()->subMinutes(self::EVERY_MINUTES))) {
            return;
        }
        $fill = ['seen_at' => $now];
        if (! $seen || $seen->lt($now->copy()->subHours(self::GAP_HOURS))) {
            $fill['seen_before_at'] = $seen;   // a new visit begins: the last one ended at $seen
        }
        $user->forceFill($fill)->saveQuietly();
        DB::table('visit_days')->insertOrIgnore(['user_id' => $user->id, 'day' => $now->copy()->timezone('Asia/Kolkata')->toDateString()]);
    }

    /** When the visit before this one ended; null on a first visit (then there is no strip). */
    public static function since(User $user): ?Carbon
    {
        // the page is drawn before this request is noted: after a gap this request begins a new visit, so the last
        // visit is the one that ended at seen_at; otherwise the same visit goes on and "before" is the one kept
        $seen = $user->seen_at;

        return $seen && $seen->lt(now()->subHours(self::GAP_HOURS)) ? $seen : $user->seen_before_at;
    }

    /**
     * What is new since the last visit: pieces and episodes from followed writers and serials, and replies to the
     * reader's comments. Null when there is no earlier visit or nothing new: the strip is then not drawn at all.
     *
     * @return array{since: Carbon, posts: Collection<int, Post>, replies: Collection<int, Comment>}|null
     */
    public static function news(User $user, int $limit = 4): ?array
    {
        $since = self::since($user);
        if (! $since) {
            return null;
        }
        $from = $since->lt(now()->subDays(30)) ? now()->subDays(30) : $since;   // never more than a month back
        $posts = ReadingHistory::newForYou($user, $limit, $from);
        $mine = Comment::where('user_id', $user->id)->select('id');
        $replies = Comment::with('post')->whereIn('parent_id', $mine)->where('status', 'approved')->where('user_id', '!=', $user->id)
            ->where('created_at', '>', $from)->latest('created_at')->limit(3)->get()->filter(fn (Comment $c) => $c->post && $c->post->isLive())->values();

        return $posts->isEmpty() && $replies->isEmpty() ? null : ['since' => $since, 'posts' => $posts, 'replies' => $replies];
    }

    /** "৩ দিন আগে", "গতকাল", "আজ সকালে": how long ago the last visit was, in plain Bengali. */
    public static function ago(Carbon $since): string
    {
        $days = (int) $since->copy()->timezone('Asia/Kolkata')->startOfDay()->diffInDays(now('Asia/Kolkata')->startOfDay());

        return match (true) {
            $days <= 0 => 'আজ আগে একবার এসেছিলেন',
            $days === 1 => 'শেষ এসেছিলেন গতকাল',
            default => 'শেষ এসেছিলেন '.Bn::num((string) $days).' দিন আগে',
        };
    }

    /** Daily: days older than fourteen months go (the yearly page needs one year). */
    public static function prune(): int
    {
        return DB::table('visit_days')->where('day', '<', now()->subMonths(14)->toDateString())->delete();
    }
}
