<?php

namespace App\Support;

use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\EditorTask;
use App\Models\Issue;
use App\Models\Newsletter;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The site's health, week by week or month by month, in the desk (owner, 2026-11-12: "instead of email").
 * Every number is worked out from what the site already keeps; nothing is sent anywhere. Each part gets a plain
 * verdict (ঠিক আছে / একবার দেখুন / এখনই দেখুন) so the owner can see in one glance where to look.
 */
final class HealthReport
{
    public const OK = 'ok';

    public const LOOK = 'look';

    public const URGENT = 'urgent';

    /** @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon} from, to, and the period before (same length) */
    public static function range(string $period, int $back = 0): array
    {
        $now = now('Asia/Kolkata');
        if ($period === 'month') {
            $from = $now->copy()->startOfMonth()->subMonthsNoOverflow($back);
            $to = $from->copy()->endOfMonth();
            $pFrom = $from->copy()->subMonthNoOverflow();
            $pTo = $pFrom->copy()->endOfMonth();
        } else {
            $from = $now->copy()->startOfWeek(Carbon::MONDAY)->subWeeks($back);
            $to = $from->copy()->endOfWeek(Carbon::SUNDAY);
            $pFrom = $from->copy()->subWeek();
            $pTo = $to->copy()->subWeek();
        }
        if ($to->greaterThan($now)) {   // this week/month so far: compare with the same number of days before
            $days = $from->diffInDays($now);
            $to = $now->copy();
            $pTo = $pFrom->copy()->addDays((int) floor($days))->endOfDay();
        }

        return [$from, $to, $pFrom, $pTo];
    }

    public static function build(string $period = 'week', int $back = 0): array
    {
        $period = $period === 'month' ? 'month' : 'week';
        $back = max(0, min(24, $back));
        [$from, $to, $pFrom, $pTo] = self::range($period, $back);
        $utc = fn (Carbon $c) => $c->copy()->utc();

        // ---- Readers ----
        $reads = fn (Carbon $a, Carbon $b) => (int) DB::table('post_views')->whereBetween('day', [$a->toDateString(), $b->toDateString()])->sum('views');
        $now = $reads($from, $to);
        $before = $reads($pFrom, $pTo);
        $change = $before > 0 ? (int) round(100 * ($now - $before) / $before) : null;
        $src = DB::table('post_views')->whereBetween('day', [$from->toDateString(), $to->toDateString()])->selectRaw('sum(views) v, sum(search) s, sum(social) so, sum(internal) i')->first();
        $top = DB::table('post_views')->whereBetween('day', [$from->toDateString(), $to->toDateString()])->selectRaw('post_id, sum(views) v')->groupBy('post_id')->orderByDesc('v')->limit(5)->pluck('v', 'post_id');
        $topPosts = Post::whereIn('id', $top->keys())->get(['id', 'slug', 'title', 'status', 'published_at'])->keyBy('id');
        $readers = [
            'status' => $change !== null && $change <= -30 ? self::LOOK : self::OK,
            'reads' => $now, 'before' => $before, 'change' => $change,
            'search' => (int) ($src->s ?? 0), 'social' => (int) ($src->so ?? 0), 'internal' => (int) ($src->i ?? 0),
            'other' => max(0, (int) ($src->v ?? 0) - (int) ($src->s ?? 0) - (int) ($src->so ?? 0) - (int) ($src->i ?? 0)),
            // Places (country/city totals) are for the desk only (owner, 2026-11-12).
            // (all-time totals: places are not kept per day)
            'places' => DB::table('post_view_places')->selectRaw('place, sum(views) v')->groupBy('place')->orderByDesc('v')->limit(6)->get()
                ->map(fn ($r) => ['name' => WriterStats::place($r->place), 'n' => (int) $r->v])->all(),
            'top' => $top->map(fn ($v, $id) => ['post' => $topPosts[$id] ?? null, 'n' => (int) $v])->filter(fn ($r) => $r['post'])->values()->all(),
        ];

        // ---- Publishing and the writers' queue ----
        $count = fn (string $action) => AuditLog::where('action', $action)->whereBetween('created_at', [$utc($from), $utc($to)])->count();
        // D515 (desk review: "three numbers for the same thing"): "waiting to be read" is counted the way the menu and
        // the first screen count it, a piece a writer sent in that has no decision yet. The old WordPress submissions
        // (D16) are a list of their own and are named apart, not added in.
        $waiting = Post::where('status', 'pending')->whereNotNull('submitted_by');
        $oldest = (clone $waiting)->min('updated_at');
        $oldestDays = $oldest ? (int) Carbon::parse($oldest)->diffInDays(now()) : 0;
        $publishing = [
            'published' => Post::published()->whereBetween('published_at', [$utc($from), $utc($to)])->count(),
            'received' => $count('submission.received') + $count('submission.resubmitted'),
            'approved' => $count('submission.approved'), 'changes' => $count('submission.changes'), 'rejected' => $count('submission.rejected'),
            'waiting' => (clone $waiting)->count(), 'oldest_days' => $oldestDays,
            'waiting_old' => Post::where('status', 'pending')->whereNull('submitted_by')->count(),
        ];
        $publishing['status'] = $oldestDays > Review::REPLY_DAYS_MAX ? self::URGENT : ($oldestDays > Review::REPLY_WARN_DAYS ? self::LOOK : self::OK);   // writers are told 2–3 weeks

        // ---- Comments ----
        $pendingComments = Comment::where('status', 'pending')->count();
        $comments = [
            'new' => Comment::whereBetween('created_at', [$utc($from), $utc($to)])->count(),
            'pending' => $pendingComments,
            'status' => $pendingComments > 20 ? self::URGENT : ($pendingComments > 0 ? self::LOOK : self::OK),
        ];

        // ---- Letters (newsletter) ----
        $letters = Newsletter::where('status', 'sent')->whereBetween('sent_at', [$utc($from), $utc($to)])->get(['id', 'subject', 'sent', 'failed', 'recipients']);
        $sent = (int) $letters->sum('sent');
        $failed = (int) $letters->sum('failed');
        $bounced = Schema::hasColumn('newsletter_deliveries', 'bounce')
            ? DB::table('newsletter_deliveries')->whereIn('newsletter_id', $letters->pluck('id'))->whereNotNull('bounce')->count() : 0;
        $clicks = DB::table('newsletter_clicks')->whereIn('newsletter_id', $letters->pluck('id'))->distinct('delivery_id')->count('delivery_id');
        $failRate = $sent + $failed > 0 ? $failed / ($sent + $failed) : 0;
        $mail = [
            'letters' => $letters->count(), 'sent' => $sent, 'failed' => $failed, 'bounced' => $bounced, 'clicked' => $clicks,
            'drafts' => Newsletter::where('status', 'draft')->count(),
            'status' => $failRate > 0.2 ? self::URGENT : ($failRate > 0.05 || $bounced > 10 ? self::LOOK : self::OK),
        ];

        // ---- Phone notifications ----
        $push = DB::table('push_stats')->whereBetween('day', [$from->toDateString(), $to->toDateString()])->selectRaw('sum(sent) s, sum(opened) o')->first();
        $phones = ['sent' => (int) ($push->s ?? 0), 'opened' => (int) ($push->o ?? 0), 'phones' => DB::table('push_subscriptions')->count(), 'status' => self::OK];

        // ---- Do readers come back? (part D) ----
        $returning = rescue(fn () => self::returning($from, $to), ['week2' => null, 'week4' => null, 'run2' => 0, 'run7' => 0, 'came' => 0, 'thanks' => 0, 'status' => self::OK, 'why' => []], true);

        // ---- The AI team ----
        $cost = round((float) AiUsage::whereBetween('created_at', [$utc($from), $utc($to)])->sum('cost_usd'), 2);
        $failedJobs = DB::table('team_requests')->where('status', 'failed')->whereBetween('updated_at', [$utc($from), $utc($to)])->count();
        $doneJobs = DB::table('team_requests')->where('status', 'done')->whereBetween('updated_at', [$utc($from), $utc($to)])->count();
        $costBefore = round((float) AiUsage::whereBetween('created_at', [$utc($pFrom), $utc($pTo)])->sum('cost_usd'), 2);
        $ai = [   // D37: no spending cap; only a jump worth a look
            'cost' => $cost, 'before' => $costBefore, 'done' => $doneJobs, 'failed' => $failedJobs,
            'status' => $failedJobs > 0 || ($costBefore > 1 && $cost > 2 * $costBefore) ? self::LOOK : self::OK,
        ];

        // ---- The site itself ----
        $health = EditorTask::open('health')->latest()->first();
        $broken = count($health?->payload['problems'] ?? []);
        $queueFailed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', $utc($from))->count() : 0;
        $backup = collect(glob(storage_path('app/private/backups/*.sql.gz')) ?: [])->map(fn ($f) => filemtime($f))->max();
        $backupHours = $backup ? (int) floor((time() - $backup) / 3600) : null;
        // The month's issue (owner, 2026-11-12): the editorial and the cover must never be missed.
        $issueNeeds = rescue(fn () => \App\Ai\IssueWatch::current()->mapWithKeys(fn ($i) => [$i->title => \App\Ai\IssueWatch::needs($i)])->filter()->all(), [], false);
        $ebooks = count($issueNeeds);
        $site = [
            'broken' => $broken, 'checked_at' => $health?->created_at, 'queue_failed' => $queueFailed,
            'backup_hours' => $backupHours, 'ebooks' => $ebooks, 'issue_needs' => $issueNeeds,
            'status' => ($backupHours === null || $backupHours > 48) && app()->environment('production') ? self::URGENT
                : (($broken > 0 || $queueFailed > 0 || $backupHours === null || $backupHours > 48 || $ebooks > 0) ? self::LOOK : self::OK),
        ];

        // ---- What is waiting for a person (D42: nothing goes out without a click) ----
        $todo = array_values(array_filter([
            $publishing['waiting'] ? ['n' => $publishing['waiting'], 'label' => 'লেখা পড়ার অপেক্ষায়', 'url' => '/desk/posts'] : null,
            $pendingComments ? ['n' => $pendingComments, 'label' => 'মন্তব্য অনুমোদনের অপেক্ষায়', 'url' => '/desk/comments'] : null,
            $mail['drafts'] ? ['n' => $mail['drafts'], 'label' => 'চিঠির খসড়া পাঠানোর অপেক্ষায়', 'url' => '/desk/newsletters'] : null,
            $ebooks ? ['n' => array_sum(array_map('count', $issueNeeds)), 'label' => 'মাসের পত্রিকায় কাজ বাকি (প্রচ্ছদ বা সম্পাদকীয়)', 'url' => '/desk/ebooks'] : null,
            $broken ? ['n' => $broken, 'label' => 'ভাঙা লিংক বা হারানো ছবি', 'url' => '/desk'] : null,
            $failedJobs ? ['n' => $failedJobs, 'label' => 'এআই দলের কাজ আটকে গেছে', 'url' => '/desk/ai-team'] : null,
        ]));

        // UX review: every flag says why it was raised.
        $num = fn ($v) => Bn::num((string) $v);
        $readers['why'] = array_filter([$readers['status'] !== self::OK ? __('আগের চেয়ে :n% কম পড়া হয়েছে', ['n' => $num(abs((int) $change))]) : null]);
        $publishing['why'] = array_filter([$publishing['status'] !== self::OK ? __('একটি লেখা :n দিন ধরে পড়ার অপেক্ষায়; লেখকেরা ২–৩ সপ্তাহের মধ্যে উত্তর আশা করেন', ['n' => $num($oldestDays)]) : null]);
        $comments['why'] = array_filter([$pendingComments ? __(':nটি মন্তব্য অনুমোদনের অপেক্ষায়', ['n' => $num($pendingComments)]) : null]);
        $mail['why'] = array_filter([
            $failRate > 0.05 ? __(':nটি চিঠি পৌঁছায়নি', ['n' => $num($failed)]) : null,
            $bounced > 10 ? __(':nটি ঠিকানা থেকে চিঠি ফেরত এসেছে', ['n' => $num($bounced)]) : null,
        ]);
        $phones['why'] = [];
        $ai['why'] = array_filter([
            $failedJobs ? __('এআই দলের :nটি কাজ আটকে গেছে', ['n' => $num($failedJobs)]) : null,
            $costBefore > 1 && $cost > 2 * $costBefore ? __('খরচ আগের দ্বিগুণের বেশি') : null,
        ]);
        $site['why'] = array_filter([
            ...array_map(fn ($t, $n) => $t.': '.implode(' · ', $n), array_keys($issueNeeds), $issueNeeds),
            $broken ? __(':nটি ভাঙা লিংক বা হারানো ছবি', ['n' => $num($broken)]) : null,
            $queueFailed ? __('পেছনের :nটি কাজে ভুল হয়েছে', ['n' => $num($queueFailed)]) : null,
            $backupHours === null ? __('কোনো ব্যাকআপ পাওয়া যায়নি; রোজ রাতে হওয়ার কথা') : ($backupHours > 48 ? __('শেষ ব্যাকআপ :n দিন আগে; রোজ রাতে হওয়ার কথা', ['n' => $num(intdiv($backupHours, 24))]) : null),
        ]);

        $parts = compact('readers', 'publishing', 'comments', 'mail', 'phones', 'returning', 'ai', 'site');
        $worst = collect($parts)->pluck('status');

        return $parts + [
            'period' => $period, 'back' => $back, 'from' => $from, 'to' => $to, 'pFrom' => $pFrom, 'pTo' => $pTo, 'todo' => $todo,
            'overall' => $worst->contains(self::URGENT) ? self::URGENT : ($worst->contains(self::LOOK) ? self::LOOK : self::OK),
        ];
    }

    /**
     * Part D (owner: "returning user ratio is less; we need to increase that"): do signed-in readers come back?
     * Counted from our own records, not from Google Analytics: a member "came" on a day when they opened a page
     * (visit_days, kept from the day this was built), read a piece or played a game while signed in.
     *   week2  of the members who joined 15 to 21 days ago, how many came again in their days 8 to 14
     *   week4  of the members who joined 29 to 35 days ago, how many came again in their days 22 to 28
     *   run2 / run7  readers whose run of reading days is alive today and is at least 2 / 7 days long
     * Fewer than MIN_COHORT members in a group: no percentage (a handful of people is not a rate).
     * Opens of letters are not measured anywhere; clicks are, and stay in the letters' card.
     */
    public const MIN_COHORT = 10;

    public static function returning(Carbon $from, Carbon $to): array
    {
        $today = now('Asia/Kolkata')->startOfDay();
        $cohort = function (int $fromDaysAgo, int $toDaysAgo, int $firstDay, int $lastDay) use ($today) {
            $users = DB::table('users')->whereNull('spam_reason')
                ->whereBetween('created_at', [$today->copy()->subDays($fromDaysAgo)->utc(), $today->copy()->subDays($toDaysAgo)->endOfDay()->utc()])
                ->get(['id', 'created_at']);
            if ($users->isEmpty()) {
                return ['joined' => 0, 'back' => 0, 'pct' => null];
            }
            $ids = $users->pluck('id');
            $since = $today->copy()->subDays($fromDaysAgo)->toDateString();
            $days = collect(['visit_days', 'reading_days', 'game_scores'])->flatMap(fn ($t) => DB::table($t)->whereIn('user_id', $ids)->where('day', '>=', $since)->get(['user_id', 'day']))
                ->groupBy('user_id')->map(fn ($rows) => $rows->map(fn ($r) => Carbon::parse($r->day)->toDateString())->unique()->all());
            $back = $users->filter(function ($u) use ($days, $firstDay, $lastDay) {
                $joined = Carbon::parse($u->created_at)->timezone('Asia/Kolkata')->startOfDay();
                $a = $joined->copy()->addDays($firstDay - 1)->toDateString();
                $b = $joined->copy()->addDays($lastDay - 1)->toDateString();

                return collect($days[$u->id] ?? [])->contains(fn ($d) => $d >= $a && $d <= $b);
            })->count();

            return ['joined' => $users->count(), 'back' => $back, 'pct' => $users->count() >= self::MIN_COHORT ? (int) round(100 * $back / $users->count()) : null];
        };
        // reading runs alive today: the last reading day is today or yesterday
        $d = fn (int $ago) => $today->copy()->subDays($ago)->toDateString();
        $recent = DB::table('reading_days')->where('day', '>=', $d(8))->get(['user_id', 'day'])->groupBy('user_id')
            ->map(fn ($rows) => $rows->map(fn ($r) => Carbon::parse($r->day)->toDateString())->flip());
        $runs = $recent->map(function ($set) use ($d) {
            $start = isset($set[$d(0)]) ? 0 : (isset($set[$d(1)]) ? 1 : null);
            $n = 0;
            for ($i = $start; $start !== null && $i <= 8 && isset($set[$d($i)]); $i++) {
                $n++;
            }

            return $n;
        });

        return [
            'week2' => $cohort(21, 15, 8, 14), 'week4' => $cohort(35, 29, 22, 28),
            'run2' => $runs->filter(fn ($n) => $n >= 2)->count(), 'run7' => $runs->filter(fn ($n) => $n >= 7)->count(),
            'came' => (int) DB::table('visit_days')->whereBetween('day', [$from->toDateString(), $to->toDateString()])->distinct()->count('user_id'),
            'thanks' => (int) DB::table('post_thanks')->whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])->count(),
            'status' => self::OK, 'why' => [],
        ];
    }
}
