<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Part D: "আমার বছর" and "আমার সপ্তাহ", a signed-in person's own year and week on Hatpakha: private pages (noindex,
 * only for the person), each with a picture card they may share themselves. Every number is counted from the
 * site's records at the moment the page opens; a line with nothing behind it is left out, and someone with little
 * to count gets a kind page that says what they can start with, never an empty one or a row of zeros.
 * Reading history is kept for a year and only while the reader's switch is on (D166), so the reading lines can be
 * lower than the truth; the page says so.
 */
final class MyYear
{
    /** @return array{year: int, reader: list<array{0: string, 1: string}>, writer: list<array{0: string, 1: string}>, best: ?Post, since: ?Carbon, card: array} */
    public static function year(User $u, int $year): array
    {
        $from = Carbon::create($year, 1, 1, 0, 0, 0, 'Asia/Kolkata');
        $to = $from->copy()->endOfYear();
        $utc = [$from->copy()->utc(), $to->copy()->utc()];
        $days = [$from->toDateString(), $to->toDateString()];
        $n = fn ($v) => Bn::num(number_format((int) $v));

        // ---- as a reader ----
        $opened = (int) DB::table('reading_history')->where('user_id', $u->id)->whereBetween('read_at', $utc)->count();
        $finished = (int) DB::table('reading_history')->where('user_id', $u->id)->whereBetween('read_at', $utc)->where('progress', '>=', ReadingHistory::DONE)->count();
        $readDays = DB::table('reading_days')->where('user_id', $u->id)->whereBetween('day', $days)->orderBy('day')->pluck('day')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();
        $run = $best = 0;
        $prev = null;
        foreach ($readDays as $d) {
            $run = $prev && Carbon::parse($prev)->addDay()->toDateString() === $d ? $run + 1 : 1;
            $best = max($best, $run);
            $prev = $d;
        }
        $played = (int) DB::table('game_scores')->where('user_id', $u->id)->whereBetween('day', $days)->distinct()->count('day');
        $lines = (int) DB::table('saved_lines')->where('user_id', $u->id)->whereBetween('created_at', $utc)->count();
        $comments = (int) DB::table('comments')->where('user_id', $u->id)->where('status', 'approved')->whereBetween('created_at', $utc)->count();
        $section = DB::table('reading_history')->join('posts', 'posts.id', '=', 'reading_history.post_id')->join('sections', 'sections.id', '=', 'posts.section_id')
            ->where('reading_history.user_id', $u->id)->whereBetween('reading_history.read_at', $utc)
            ->groupBy('sections.id', 'sections.name_bn')->selectRaw('sections.name_bn as name, count(*) as n')->orderByDesc('n')->first();
        $reader = array_values(array_filter([
            $opened ? ['লেখা খুলেছেন', $n($opened).'টি'] : null,
            $finished ? ['শেষ পর্যন্ত পড়েছেন', $n($finished).'টি'] : null,
            count($readDays) ? ['পড়ার দিন', $n(count($readDays)).' দিন'] : null,
            $best >= 3 ? ['সবচেয়ে লম্বা টানা পড়া', 'টানা '.$n($best).' দিন'] : null,
            $section && $section->n >= 3 ? ['সবচেয়ে বেশি পড়েছেন', (string) $section->name] : null,
            $played ? ['খেলার দিন', $n($played).' দিন'] : null,
            $lines ? ['লাইন জমিয়েছেন', $n($lines).'টি'] : null,
            $comments ? ['মতামত লিখেছেন', $n($comments).'টি'] : null,
        ]));

        // ---- as a writer ----
        $authors = Author::where('user_id', $u->id)->pluck('id');
        $writer = [];
        $bestPost = null;
        if ($authors->isNotEmpty()) {
            $all = Post::published()->whereHas('authors', fn ($a) => $a->whereIn('authors.id', $authors))->pluck('id');
            $out = (int) Post::published()->whereIn('id', $all)->whereBetween('published_at', $utc)->count();
            $reads = (int) DB::table('post_views')->whereIn('post_id', $all)->whereBetween('day', $days)->sum('views');
            $top = DB::table('post_views')->whereIn('post_id', $all)->whereBetween('day', $days)->groupBy('post_id')->selectRaw('post_id, sum(views) as v')->orderByDesc('v')->first();
            $bestPost = $top && $top->v >= 10 ? Post::published()->find($top->post_id) : null;
            $followers = (int) DB::table('follows')->whereIn('author_id', $authors)->whereBetween('created_at', $utc)->count();
            $thanks = (int) DB::table('post_thanks')->whereIn('post_id', $all)->whereBetween('created_at', $utc)->count();
            $felt = (int) DB::table('post_likes')->whereIn('post_id', $all)->whereBetween('created_at', $utc)->count();
            $said = (int) DB::table('comments')->whereIn('post_id', $all)->where('status', 'approved')->whereBetween('created_at', $utc)->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $u->id))->count();
            $writer = array_values(array_filter([
                $out ? ['লেখা প্রকাশিত হয়েছে', $n($out).'টি'] : null,
                $reads ? ['আপনার লেখা পড়া হয়েছে', $n($reads).' বার'] : null,
                $followers ? ['নতুন অনুসরণকারী', $n($followers).' জন'] : null,
                $felt ? ['পাঠক সাড়া দিয়েছেন', $n($felt).' বার'] : null,
                $thanks ? ['ধন্যবাদ পেয়েছেন', $n($thanks).' বার'] : null,
                $said ? ['মতামত পেয়েছেন', $n($said).'টি'] : null,
            ]));
        }

        $name = Author::where('user_id', $u->id)->first()?->publicName() ?: (string) $u->name;
        $facts = array_slice([...$writer, ...$reader], 0, 5);

        return [
            'year' => $year, 'reader' => $reader, 'writer' => $writer, 'best' => $bestPost, 'since' => $u->created_at,
            'isWriter' => $authors->isNotEmpty(),
            'card' => ['title' => 'আমার '.Bn::num((string) $year).' হাতপাখায়', 'name' => $name,
                'lines' => $facts ? array_map(fn ($f) => $f[0].': '.$f[1], $facts) : ['আমি হাতপাখা পড়ি:', 'বাংলা গল্প, কবিতা, ধারাবাহিক', 'আর রোজের শব্দের খেলা'],
                'foot' => 'তুমিও এসো', 'file' => 'hatpakha-amar-bochhor-'.$year],
            'text' => ($facts ? 'হাতপাখায় আমার '.Bn::num((string) $year).': '.implode(', ', array_map(fn ($f) => $f[0].' '.$f[1], array_slice($facts, 0, 3))).'।' : 'আমি হাতপাখা পড়ি: বাংলা গল্প, কবিতা, আর রোজের শব্দের খেলা।').' তুমিও এসো: '.Invites::url($u),
        ];
    }

    /** Years the person can open: this year, and last year while its records are still kept. @return list<int> */
    public static function years(User $u): array
    {
        $now = (int) now('Asia/Kolkata')->year;
        $first = max($now - 1, (int) ($u->created_at?->copy()->timezone('Asia/Kolkata')->year ?? $now));

        return range($now, $first);
    }

    /** "আমার সপ্তাহ": the last seven days (the same counts as the share words of D184), with the reading run. */
    public static function week(User $u): array
    {
        $w = Invites::week($u);
        $n = fn ($v) => Bn::num((string) (int) $v);
        $run = $u->reading_history ? ReadingHistory::streak($u)['now'] : 0;
        $thanks = (int) DB::table('post_thanks')->where('user_id', $u->id)->where('created_at', '>=', now()->subDays(7))->count();
        $facts = array_values(array_filter([
            $w['read'] ? ['লেখা পড়েছি', $n($w['read']).'টি'] : null,
            $run >= 2 ? ['টানা পড়ছি', $n($run).' দিন'] : null,
            $w['days'] ? ['খেলেছি', $n($w['days']).' দিন'] : null,
            $w['streak'] >= 3 ? ['খেলায় টানা', $n($w['streak']).' দিন'] : null,
            $thanks ? ['লেখককে ধন্যবাদ জানিয়েছি', $n($thanks).' বার'] : null,
        ]));
        $name = Author::where('user_id', $u->id)->first()?->publicName() ?: (string) $u->name;

        return ['facts' => $facts, 'text' => $w['text'],
            'card' => ['title' => 'আমার সপ্তাহ হাতপাখায়', 'name' => $name,
                'lines' => $facts ? array_map(fn ($f) => $f[0].': '.$f[1], $facts) : ['আমি হাতপাখা পড়ি:', 'বাংলা গল্প, কবিতা, ধারাবাহিক', 'আর রোজের শব্দের খেলা'],
                'foot' => 'তুমিও এসো', 'file' => 'hatpakha-amar-soptaho']];
    }
}
