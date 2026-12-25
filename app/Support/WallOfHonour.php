<?php

namespace App\Support;

use App\Http\Controllers\WritersController;
use App\Models\Author;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Part D: the writers' wall of honour (left open in D78), a public page. Only what the site's own records show:
 * how long a writer has been publishing here, how many pieces they have passed (the same marks as Milestones and
 * the writer's own page: 10, 25, 50…), an honour the editor gave, a first piece in the last month. No ranking and
 * no counts beside a name: inside each group the names stand অ to হ (new writers by date), so a writer with ten
 * pieces is listed exactly like one with three hundred. Left out: the desk's byline, unclaimed guest bylines (D490) and anyone who hid their name from the site's boards (see hidden()).
 * Only ids and scalars are cached (D18).
 */
final class WallOfHonour
{
    public const PATH = '/lekhok/somman';

    public const PIECES = [300, 200, 100, 50, 25, 10];

    public const YEARS = [10, 5];

    /** A writer counts as still writing here with a piece in this many years (the same rule as Milestones). */
    public const ACTIVE_YEARS = 3;

    public const NEW_DAYS = 30;

    public static function url(): string
    {
        return Url::to(self::PATH);
    }

    /** Authors who asked not to be on the site's boards (their account's "board_hidden"). @return array<int, true> */
    private static function hidden(): array
    {
        return DB::table('authors')->join('users', 'users.id', '=', 'authors.user_id')->where('users.board_hidden', true)->pluck('authors.id')->flip()->map(fn () => true)->all();
    }

    /**
     * @return list<array{key: string, title: string, note: string, writers: list<array{id: int, name: string}>}>
     */
    public static function groups(): array
    {
        return Cache::remember('wall:groups:v2', 3600, function () {
            $hidden = self::hidden();
            // D490 (UX review: সুকুমার রায় stood under "১০টি লেখা পেরিয়েছেন", beside "tell us if you do not want your name
            // here"): the wall is for people who can read it. A guest byline nobody has claimed (authors.is_guest with no
            // account: the out-of-copyright classics, and old bylines whose writer has not signed in) is left out of the
            // groups the site works out by itself. An honour the editor gave by hand stays.
            $unclaimed = DB::table('authors')->where('is_guest', true)->whereNull('user_id')->pluck('id')->flip()->all();
            $all = array_values(array_filter(WritersController::index(), fn ($w) => ! isset($hidden[$w[0]]) && ! isset($unclaimed[$w[0]])));   // অ to হ already
            $dates = DB::table('author_post')->join('posts', 'posts.id', '=', 'author_post.post_id')
                ->whereIn('posts.status', ['published', 'scheduled'])->where('posts.published_at', '<=', now())
                ->groupBy('author_post.author_id')->selectRaw('author_post.author_id as id, min(posts.published_at) as first_at, max(posts.published_at) as last_at')->get()->keyBy('id');
            $row = fn (array $w) => ['id' => $w[0], 'name' => $w[1]];
            $groups = [];

            $honoured = Author::where('is_desk', false)->whereNotNull('honour_label')->whereNotNull('honoured_at')->latest('honoured_at')->limit(60)->get(['id', 'display_name', 'display_name_bn', 'honour_label']);
            $groups[] = ['key' => 'honour', 'title' => 'সম্পাদকের সম্মান', 'note' => 'হাতপাখার সম্পাদক যাঁদের সম্মান জানিয়েছেন। নতুন থেকে পুরনো।',
                'writers' => $honoured->reject(fn (Author $a) => isset($hidden[$a->id]))->map(fn (Author $a) => ['id' => $a->id, 'name' => $a->publicName(), 'label' => (string) $a->honour_label])->values()->all()];

            $taken = [];
            foreach (self::YEARS as $y) {
                $in = array_values(array_filter($all, function ($w) use ($dates, $y, &$taken) {
                    $d = $dates[$w[0]] ?? null;
                    $ok = $d && ! isset($taken[$w[0]]) && \Illuminate\Support\Carbon::parse($d->first_at)->lte(now()->subYears($y))
                        && \Illuminate\Support\Carbon::parse($d->last_at)->gte(now()->subYears(self::ACTIVE_YEARS));
                    if ($ok) {
                        $taken[$w[0]] = true;
                    }

                    return $ok;
                }));
                $groups[] = ['key' => 'years_'.$y, 'title' => 'হাতপাখায় '.Bn::num((string) $y).' বছরের বেশি', 'note' => 'প্রথম লেখা '.Bn::num((string) $y).' বছরেরও আগে, আর এখনও লিখছেন।', 'writers' => array_map($row, $in)];
            }

            $taken = [];
            foreach (self::PIECES as $n) {
                $in = array_values(array_filter($all, function ($w) use ($n, &$taken) {
                    $ok = $w[2] >= $n && ! isset($taken[$w[0]]);
                    if ($ok) {
                        $taken[$w[0]] = true;
                    }

                    return $ok;
                }));
                $groups[] = ['key' => 'pieces_'.$n, 'title' => Bn::num((string) $n).'টি লেখা পেরিয়েছেন', 'note' => 'হাতপাখায় প্রকাশিত লেখা '.Bn::num((string) $n).' বা তার বেশি।', 'writers' => array_map($row, $in)];
            }

            $new = array_values(array_filter($all, fn ($w) => $w[2] === 1 && ($d = $dates[$w[0]] ?? null) && \Illuminate\Support\Carbon::parse($d->first_at)->gte(now()->subDays(self::NEW_DAYS))));
            usort($new, fn ($a, $b) => strcmp((string) $dates[$b[0]]->first_at, (string) $dates[$a[0]]->first_at));
            $groups[] = ['key' => 'new', 'title' => 'নতুন কলম', 'note' => 'গত '.Bn::num((string) self::NEW_DAYS).' দিনে হাতপাখায় যাঁদের প্রথম লেখা বেরিয়েছে।', 'writers' => array_map($row, $new)];

            return array_values(array_filter($groups, fn ($g) => $g['writers']));
        });
    }
}
