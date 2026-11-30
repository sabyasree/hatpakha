<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * D351: a piece shows how often it was read only once that is a number worth showing.
 * Below 500 nothing is shown (a small public number hurts the writer, and our counter only
 * started with the new site, D54). Above it, a rounded-down step ("৫০০+", "১,০০০+" ...),
 * never the exact count, which stays on the writer's own statistics page.
 */
final class ReadMark
{
    public const FROM = 500;

    private const STEPS = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];

    public static function reads(Post $post): int
    {
        // a scalar in the cache (D18); a few hours late is fine for a rounded mark
        return (int) Cache::remember('readmark:'.$post->id, now()->addHours(6),
            fn () => (int) DB::table('post_views')->where('post_id', $post->id)->sum('views'));
    }

    /** The step to show for this many reads, or null below the threshold. */
    public static function step(int $reads): ?int
    {
        foreach (self::STEPS as $s) {
            if ($reads >= $s) {
                return $s;
            }
        }

        return null;
    }

    public static function label(Post $post): ?string
    {
        if ($post->status !== 'published') {
            return null;
        }
        $step = self::step(self::reads($post));

        return $step ? Bn::num($step).'+ বার পড়া' : null;
    }
}
