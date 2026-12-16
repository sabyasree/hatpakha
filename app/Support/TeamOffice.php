<?php

namespace App\Support;

use App\Ai\AiSwitch;
use App\Ai\Team;
use App\Filament\Pages\AiTeam;
use App\Models\AiUsage;
use App\Models\EditorTask;
use App\Models\Post;
use App\Models\Setting;
use App\Models\TeamRequest;
use Illuminate\Support\Carbon;

/**
 * D414 (owner, 2026-12-11: "a 3D live view of my AI team… what they are doing, what is pending, how much they cost, how
 * much money they spend, on what. Like an office."). One snapshot of the whole team for the office page: every number is
 * read from the records (AI calls with their cost, the owner's requests, the queues, the schedule); nothing is made up.
 * A member is "working" only on its own evidence: a call logged in the last WORKING_MINUTES, or a request it is running.
 */
final class TeamOffice
{
    public const WORKING_MINUTES = 5;

    /** room key => [Bengali name, members in seat order]. Every member of Team::AGENTS sits in exactly one room. */
    public const ROOMS = [
        'editorial' => ['সম্পাদকীয়', ['editor', 'proofreader', 'plagiarism']],
        'writers' => ['লেখার ঘর', ['serial_mystery', 'serial_ghost', 'serial_family', 'serial_romance', 'serial_detective', 'copywriter']],
        'research' => ['গবেষণা', ['strategist', 'scout', 'analyst', 'archivist']],
        'studio' => ['স্টুডিও', ['designer', 'narrator', 'teacher']],
        'growth' => ['প্রচার ও পাঠক', ['marketing', 'seo', 'relations', 'contest']],
        'chief' => ['পুরো দল', ['chief']],
    ];

    /** Short names for the pills under the desks (the full name is in the panel and for screen readers). */
    public const SHORT = [
        'editor' => 'সম্পাদক', 'serial_mystery' => 'রহস্য', 'serial_ghost' => 'অলৌকিক', 'serial_family' => 'সম্পর্ক', 'serial_romance' => 'প্রেম', 'serial_detective' => 'গোয়েন্দা',
        'proofreader' => 'প্রুফ রিডার', 'plagiarism' => 'মৌলিকতা', 'seo' => 'এসইও', 'designer' => 'ডিজাইনার', 'marketing' => 'মার্কেটিং',
        'copywriter' => 'কপিরাইটার', 'relations' => 'সম্পর্ক ব্যবস্থাপক', 'contest' => 'প্রতিযোগিতা', 'archivist' => 'সংগ্রাহক', 'strategist' => 'কৌশলবিদ',
        'scout' => 'ট্রেন্ড-সন্ধানী', 'analyst' => 'বিশ্লেষক', 'teacher' => 'শিক্ষক', 'narrator' => 'কথক', 'chief' => 'প্রধান সম্পাদক',
    ];

    /** state => [mark, Bengali word]. Shape and word, never colour alone. */
    public const STATES = [
        'asking' => ['?', 'আপনার উত্তর চাই'], 'failed' => ['✕', 'কাজ হয়নি'], 'ready' => ['✓', 'আপনার দেখার জন্য তৈরি'], 'paused' => ['‖', 'থামানো'],
        'working' => ['◉', 'কাজ করছে'], 'waiting' => ['○', 'কাজ বাকি'], 'resting' => ['·', 'বিশ্রামে'],
    ];

    public static function snapshot(): array
    {
        $now = now();
        $local = $now->copy()->timezone('Asia/Kolkata');
        $periods = ['today' => $now->copy()->timezone('Asia/Kolkata')->startOfDay()->timezone(config('app.timezone')), 'week' => $now->copy()->subDays(7), 'month' => $now->copy()->timezone('Asia/Kolkata')->startOfMonth()->timezone(config('app.timezone'))];   // the owner's day and month (Kolkata), so today is never more than the month
        $enabled = (bool) config('ai.enabled');
        $teamPaused = AiSwitch::paused();

        // money and jobs: per period, per kind of job (one grouped query each)
        $money = [];
        foreach ($periods as $p => $from) {
            foreach (AiUsage::where('created_at', '>=', $from)->selectRaw('purpose, count(*) as n, sum(cost_usd) as usd')->groupBy('purpose')->get() as $r) {
                if ($k = Team::agentFor($r->purpose)) {
                    $money[$k][$p]['jobs'][$r->purpose] = ['n' => (int) $r->n, 'usd' => (float) $r->usd];
                }
            }
        }
        // the last jobs: the newest calls, and for members not among them, their last call ever
        $recent = AiUsage::latest('id')->limit(400)->get(['id', 'purpose', 'post_id', 'cost_usd', 'created_at']);
        $titles = Post::whereIn('id', $recent->pluck('post_id')->filter()->unique())->pluck('title', 'id');
        $jobs = [];
        foreach ($recent as $r) {
            if (($k = Team::agentFor($r->purpose)) && count($jobs[$k] ?? []) < 5) {
                $jobs[$k][] = ['what' => __(Team::PURPOSES[$r->purpose] ?? $r->purpose), 'title' => $titles[$r->post_id] ?? null, 'at' => $r->created_at->toIso8601String(), 'usd' => round((float) $r->cost_usd, 4)];
            }
        }
        $older = [];
        $missing = collect(Team::AGENTS)->reject(fn ($a, $k) => ! empty($jobs[$k]))->flatMap(fn ($a) => $a[2])->all();
        foreach ($missing ? AiUsage::whereIn('purpose', $missing)->selectRaw('purpose, max(created_at) as last')->groupBy('purpose')->get() : [] as $r) {
            if (($k = Team::agentFor($r->purpose)) && empty($jobs[$k])) {
                $at = Carbon::parse($r->last)->toIso8601String();
                if (empty($older[$k]) || $older[$k]['at'] < $at) {
                    $older[$k] = ['what' => __(Team::PURPOSES[$r->purpose] ?? $r->purpose), 'title' => null, 'at' => $at, 'usd' => null];
                }
            }
        }
        foreach ($older as $k => $job) {
            $jobs[$k] = [$job];
        }

        // waiting work and the owner's requests
        $plan = rescue(fn () => AiTeam::plan(), ['events' => collect(), 'queues' => [], 'milestones' => collect()], false);
        $queues = [];
        foreach ($plan['queues'] as [$label, $n, $who]) {
            if ($n > 0) {
                $queues[$who][] = ['label' => __($label), 'n' => (int) $n];
            }
        }
        $requests = [];
        foreach (TeamRequest::where(fn ($q) => $q->whereIn('status', ['queued', 'running', 'asking'])->orWhere(fn ($d) => $d->whereIn('status', ['done', 'failed'])->whereNull('seen_at')))->latest('id')->limit(40)->get() as $r) {
            $who = isset(Team::AGENTS[$r->agent]) && $r->status !== 'asking' ? $r->agent : 'chief';   // a question comes from the chief; an unrouted request waits with the chief
            $requests[$who][] = ['id' => $r->id, 'status' => $r->status,
                'text' => mb_substr(trim((string) ($r->instruction ?: ($r->job ? __(Team::PURPOSES[$r->job] ?? $r->job) : ''))), 0, 120),
                'at' => $r->created_at->toIso8601String()];
        }
        $alerts = EditorTask::where('type', 'alert')->where('status', 'open')->latest()->limit(10)->get(['id', 'title', 'created_at'])
            ->map(fn ($a) => ['title' => mb_substr((string) $a->title, 0, 140), 'at' => $a->created_at->toIso8601String()])->all();

        $teamMonth = 0.0;
        foreach ($money as $m) {
            $teamMonth += array_sum(array_column($m['month']['jobs'] ?? [], 'usd'));
        }
        $members = [];
        foreach (self::ROOMS as $room => [, $keys]) {
            foreach ($keys as $key) {
                [$name, $role] = Team::AGENTS[$key];
                $mine = $requests[$key] ?? [];
                $has = fn (string $s) => collect($mine)->contains('status', $s);
                $last = $jobs[$key][0] ?? null;
                $paused = Team::paused($key);
                $working = ! $paused && $enabled && ! $teamPaused && ($has('running') || ($last && Carbon::parse($last['at'])->greaterThanOrEqualTo($now->copy()->subMinutes(self::WORKING_MINUTES))));
                $waiting = array_sum(array_column($queues[$key] ?? [], 'n')) + collect($mine)->where('status', 'queued')->count();
                $state = match (true) {
                    $has('asking') => 'asking', $has('failed') => 'failed', $has('done') => 'ready', $paused => 'paused',
                    $working => 'working', $waiting > 0 => 'waiting', default => 'resting',
                };
                if ($key === 'chief' && $alerts && in_array($state, ['working', 'waiting', 'resting'], true)) {
                    $state = 'asking';   // an open alert is the chief asking for the owner
                }
                $cost = [];
                foreach (array_keys($periods) as $p) {
                    $rows = $money[$key][$p]['jobs'] ?? [];
                    uasort($rows, fn ($a, $b) => $b['usd'] <=> $a['usd']);
                    $cost[$p] = ['usd' => round(array_sum(array_column($rows, 'usd')), 4), 'jobs' => array_sum(array_column($rows, 'n')),
                        'by' => collect($rows)->map(fn ($r, $purpose) => ['what' => __(Team::PURPOSES[$purpose] ?? $purpose), 'n' => $r['n'], 'usd' => round($r['usd'], 4)])->values()->all()];
                }
                $members[] = [
                    'key' => $key, 'room' => $room, 'name' => __($name), 'short' => __(self::SHORT[$key] ?? $name), 'role' => __($role),
                    'state' => $state, 'mark' => self::STATES[$state][0], 'word' => __(self::STATES[$state][1]), 'needs' => in_array($state, ['asking', 'failed', 'ready'], true),
                    'waiting' => $waiting, 'queues' => $queues[$key] ?? [], 'requests' => $mine, 'jobs' => $jobs[$key] ?? [], 'cost' => $cost,
                    'share' => $teamMonth > 0 ? round($cost['month']['usd'] / $teamMonth * 100) : 0,
                ];
            }
        }
        $sum = fn (string $p, string $f) => round(array_sum(array_map(fn ($m) => $m['cost'][$p][$f], $members)), 4);
        $heartbeat = ($h = Setting::get('ai.heartbeat')) ? Carbon::parse($h) : null;
        $next = collect($plan['events'])->take(3)->map(fn ($e) => ['title' => __($e['title']), 'what' => __($e['what']), 'at' => $e['next']->toIso8601String(),
            'who' => collect($e['who'])->map(fn ($k) => __(self::SHORT[$k] ?? $k))->all()])->values()->all();

        return [
            'at' => $now->toIso8601String(),
            'team' => [
                'enabled' => $enabled, 'paused' => $teamPaused,
                'clockStopped' => $enabled && ! $teamPaused && $heartbeat && $heartbeat->lt($now->copy()->subMinutes(20)),
                'heartbeat' => $heartbeat?->toIso8601String(),
                'working' => count(array_filter($members, fn ($m) => $m['state'] === 'working')),
                'needs' => TeamRequest::where(fn ($q) => $q->where('status', 'asking')->orWhere(fn ($d) => $d->whereIn('status', ['done', 'failed'])->whereNull('seen_at')))->count()
                    + EditorTask::where('type', 'alert')->where('status', 'open')->count(),
                'today' => $sum('today', 'usd'), 'week' => $sum('week', 'usd'), 'month' => $sum('month', 'usd'), 'monthJobs' => (int) $sum('month', 'jobs'),
                // what is spent already, plus the last seven days' daily average for the days that are left
                'forecast' => round($sum('month', 'usd') + $sum('week', 'usd') / 7 * ($local->daysInMonth - $local->day), 2),
                'batch' => (int) array_sum(rescue(fn () => \App\Ai\Batch::counts(), [], false)),
                'next' => $next, 'alerts' => $alerts,
                'milestones' => collect($plan['milestones'])->map(fn ($m) => ['at' => $m[0]->toIso8601String(), 'what' => __($m[1])])->all(),
            ],
            'rooms' => collect(self::ROOMS)->map(fn ($r, $k) => ['key' => $k, 'name' => __($r[0])])->values()->all(),
            'members' => $members,
        ];
    }
}
