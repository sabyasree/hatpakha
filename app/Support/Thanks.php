<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Part D (research: a thank-you is the cheapest thing that makes a writer stay): under a piece a reader sends the
 * writer one of four fixed thanks with one tap. No free text, so there is nothing to screen; nothing is shown to
 * other readers; the writer sees how many, and which kind, on "আমার লেখা" and "আমার পাঠক". One a reader a piece;
 * the same tap again takes it back. Guests are counted once a phone (the same random id the feelings use), with the
 * same cap per network. Only pieces whose writer has an account get the row (someone must be there to see it).
 */
final class Thanks
{
    /** key => [what the reader taps, how the count reads to the writer] */
    public const KINDS = [
        'thanks' => ['ধন্যবাদ', ':n জন ধন্যবাদ জানিয়েছেন'],
        'more' => ['আরও লিখুন', ':n জন আরও লেখা চেয়েছেন'],
        'again' => ['আবার পড়ব', ':n জন আবার পড়বেন বলেছেন'],
        'share' => ['বন্ধুকে পড়াব', ':n জন বন্ধুকে পড়াবেন বলেছেন'],
    ];

    public const GUEST_PER_NET = 30;

    /** The row shows only where a writer with an account will see it; never on a children's piece (D101). */
    public static function open(Post $p): bool
    {
        return $p->isLive() && ! $p->isKids() && $p->authors->contains(fn ($a) => $a->user_id && ! $a->is_desk);
    }

    public static function isWriter(?User $u, Post $p): bool
    {
        return $u !== null && $p->authors->contains(fn ($a) => (int) $a->user_id === (int) $u->id);
    }

    public static function mine(?User $u, Post $p): ?string
    {
        return $u ? DB::table('post_thanks')->where(['post_id' => $p->id, 'user_id' => $u->id])->value('kind') : null;
    }

    /** @return array{on: bool, kind: ?string} */
    public static function give(User $u, Post $p, ?string $kind): array
    {
        return self::toggle(['post_id' => $p->id, 'user_id' => $u->id], [], $kind);
    }

    /** @return array{on: bool, kind: ?string}|null null when the network's cap for the day is reached */
    public static function guestGive(Post $p, string $deviceId, string $ip, ?string $kind): ?array
    {
        $key = ['post_id' => $p->id, 'device' => hash('sha256', 'hp-dev|'.$deviceId)];
        $net = hash('sha256', 'hp-net|'.$ip.'|'.now('Asia/Kolkata')->toDateString());
        if (isset(self::KINDS[$kind]) && ! DB::table('post_thanks')->where($key)->exists()
            && DB::table('post_thanks')->where('post_id', $p->id)->where('net', $net)->count() >= self::GUEST_PER_NET) {
            return null;
        }

        return self::toggle($key, ['net' => $net], $kind);
    }

    private static function toggle(array $key, array $extra, ?string $kind): array
    {
        $kind = isset(self::KINDS[$kind]) ? $kind : null;
        $row = DB::table('post_thanks')->where($key)->first();
        if ($row && ($kind === null || $row->kind === $kind)) {
            DB::table('post_thanks')->where($key)->delete();

            return ['on' => false, 'kind' => null];
        }
        if ($row) {
            DB::table('post_thanks')->where($key)->update(['kind' => $kind]);
        } elseif ($kind) {
            DB::table('post_thanks')->insertOrIgnore($key + $extra + ['kind' => $kind, 'created_at' => now()]);
        }

        return ['on' => $kind !== null, 'kind' => $kind];
    }

    /**
     * What a writer sees: totals by kind, how many came in the last 30 days, and the pieces thanked most recently.
     * Totals only; never who.
     *
     * @param  array<int>  $postIds
     * @return array{total: int, month: int, kinds: array<string, int>, pieces: array<int, int>}
     */
    public static function forWriter(array $postIds): array
    {
        if (! $postIds) {
            return ['total' => 0, 'month' => 0, 'kinds' => [], 'pieces' => []];
        }
        $kinds = DB::table('post_thanks')->whereIn('post_id', $postIds)->groupBy('kind')->selectRaw('kind, count(*) as n')->pluck('n', 'kind');
        $pieces = DB::table('post_thanks')->whereIn('post_id', $postIds)->groupBy('post_id')->selectRaw('post_id, count(*) as n')->pluck('n', 'post_id');

        return [
            'total' => (int) $kinds->sum(),
            'month' => (int) DB::table('post_thanks')->whereIn('post_id', $postIds)->where('created_at', '>=', now()->subDays(30))->count(),
            'kinds' => collect(array_keys(self::KINDS))->mapWithKeys(fn ($k) => [$k => (int) ($kinds[$k] ?? 0)])->filter()->all(),
            'pieces' => $pieces->map(fn ($n) => (int) $n)->sortDesc()->all(),
        ];
    }
}
