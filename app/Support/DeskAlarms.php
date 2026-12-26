<?php

namespace App\Support;

use App\Ai\Claude;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D512 (owner approved): the four things the first screen must say out loud, and only when they are true:
 * the scheduler is not running, there is no recent backup, background jobs are stuck, the AI is off. Each one says
 * in plain words what it means and what to do; the buttons that go with them (a backup now, the stuck jobs) are on
 * the first screen, so the owner needs no command line. Nothing here runs by itself.
 */
final class DeskAlarms
{
    /** The scheduler touches the AI editor's clock every ten minutes (hatpakha:ai-shift), whatever the AI's state. */
    public const SCHEDULER_MINUTES = 30;

    /** A backup is made every night; two days without one is the alarm (the same rule as the weekly report). */
    public const BACKUP_HOURS = 48;

    /**
     * @return list<array{key:string,title:string,body:string,button:?string}> button: the first screen's action for it
     */
    public static function all(bool $admin): array
    {
        $out = [];
        if ($admin) {
            $beat = rescue(fn () => ($h = Setting::get('ai.heartbeat')) ? Carbon::parse($h) : null, null, false);
            if (! $beat || $beat->lt(now()->subMinutes(self::SCHEDULER_MINUTES))) {
                $out[] = ['key' => 'scheduler', 'button' => null,
                    'title' => __('সাইটের নিয়মিত কাজের ঘড়ি চলছে না'),
                    'body' => ($beat ? __('শেষ চলেছে').': '.Bn::num((string) $beat->locale(app()->getLocale())->diffForHumans()).'. ' : __('এটি এখনও একবারও চলেনি।').' ')
                        .__('ঘড়ি না চললে সময় ঠিক করা লেখা প্রকাশ হয় না, রাতের ব্যাকআপ হয় না, চিঠি ও ফোনের খবর যায় না, এআই দল কাজ করে না। যিনি সার্ভার দেখেন তাঁকে জানান: হোস্টিং-এর নিয়ন্ত্রণ প্যানেলে (hPanel → Advanced → Cron Jobs) প্রতি মিনিটের কাজটি চালু আছে কি না দেখতে হবে।')];
            }
            if (self::backsUp()) {
                $hours = self::backupHours();
                $failed = Cache::get('desk:backup-failed');
                if ($hours === null || $hours > self::BACKUP_HOURS || $failed) {
                    $out[] = ['key' => 'backup', 'button' => Cache::has('desk:backup-running') ? null : 'backupNow',
                        'title' => $hours === null ? __('ডেটাবেসের কোনো ব্যাকআপ নেই') : __('ডেটাবেসের শেষ ব্যাকআপ পুরনো'),
                        'body' => ($hours === null ? '' : __('শেষ ব্যাকআপ').': '.Bn::num((string) intdiv($hours, 24)).' '.__('দিন আগে').'. ')
                            .($failed ? __('শেষ চেষ্টায় ব্যাকআপ হয়নি').': '.$failed.' ' : '')
                            .(Cache::has('desk:backup-running') ? __('একটি ব্যাকআপ এখন চলছে; এক-দুই মিনিট পরে পাতাটি নতুন করে খুলুন।')
                                : __('রোজ রাতে একটি ব্যাকআপ হওয়ার কথা। ব্যাকআপ না থাকলে কোনো বিপদে লেখা, মন্তব্য ও সদস্যদের তথ্য ফেরানো যাবে না। এখনই একটি নিয়ে রাখুন।'))];
                }
            }
            $stuck = self::stuck();
            $team = rescue(fn () => DB::table('team_requests')->where('status', 'failed')->whereNull('seen_at')->where('updated_at', '>=', now()->subDays(7))->count(), 0, false);
            if ($stuck > 0 || $team > 0) {
                $out[] = ['key' => 'jobs', 'button' => $stuck > 0 ? 'stuckJobs' : null,
                    'title' => __('পেছনের কিছু কাজ আটকে গেছে'),
                    'body' => trim(($stuck > 0 ? Bn::num((string) $stuck).__('টি কাজ ভুল হয়ে থেমে আছে (যেমন নতুন লেখার এআই রিপোর্ট)। দেখে আবার চালাতে পারেন, বা তালিকা মুছতে পারেন।').' ' : '')
                        .($team > 0 ? __('এআই দলের').' '.Bn::num((string) $team).__('টি কাজ হয়নি; "এআই দল" পাতায় কারণ লেখা আছে, সেখান থেকে আবার দেওয়া যায়।') : '')),
                    'link' => $team > 0 ? \App\Filament\Pages\AiTeam::getUrl() : null];
            }
        }
        if ($why = rescue(fn () => Claude::blocked(), null, false)) {
            $out[] = ['key' => 'ai', 'button' => null,
                'title' => __('এআই এখন কাজ করছে না'),
                'body' => \App\Filament\Support\AiOff::say($why).' '.__('ততক্ষণ নতুন লেখার রিপোর্ট, ছবি, মন্তব্য দেখা ও নিজে থেকে চলা লেখার কাজ হবে না; বাকি সব আগের মতো চলবে।'),
                'link' => $admin ? \App\Filament\Pages\AiSettings::getUrl() : null];
        }

        return array_map(fn ($a) => $a + ['link' => null], $out);
    }

    /** Backups are written for the live kind of database only (hatpakha:backup-db skips any other). */
    public static function backsUp(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    /** Hours since the newest backup file; null when there is none. */
    public static function backupHours(): ?int
    {
        $newest = collect(glob(storage_path('app/private/backups/*.sql.gz')) ?: [])->map(fn ($f) => filemtime($f))->max();

        return $newest ? (int) floor((time() - $newest) / 3600) : null;
    }

    /** Jobs that failed and are kept for another try. */
    public static function stuck(): int
    {
        return (int) rescue(fn () => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0, 0, false);
    }

    /**
     * The newest stuck jobs, for the owner to read: what, when, and the first line of what went wrong (e-mail
     * addresses masked, as in সাইটের ত্রুটি).
     *
     * @return list<array{id:int,what:string,at:?Carbon,why:string}>
     */
    public static function stuckList(int $limit = 20): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [];
        }

        return DB::table('failed_jobs')->orderByDesc('id')->limit($limit)->get()->map(function ($job) {
            $payload = json_decode((string) $job->payload, true);
            $why = trim(strtok((string) $job->exception, "\n") ?: '');

            return ['id' => (int) $job->id, 'what' => class_basename((string) ($payload['displayName'] ?? __('অজানা কাজ'))),
                'at' => $job->failed_at ? Carbon::parse($job->failed_at) : null,
                'why' => preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', '…@…', mb_substr($why, 0, 240))];
        })->all();
    }

    /**
     * Put every stuck job back and work through them now, in this process (the site has no separate worker: a job
     * normally runs right after the page that asked for it). One that goes wrong again comes back to the list.
     *
     * @return array{0:int,1:int} how many were tried, how many are stuck now
     */
    public static function retryStuck(): array
    {
        $before = self::stuck();
        if ($before === 0) {
            return [0, 0];
        }
        @set_time_limit(600);
        Cache::put('desk:jobs-running', true, 900);
        try {
            Artisan::call('queue:retry', ['id' => ['all']]);
            if (config('queue.default') !== 'sync') {
                Artisan::call('queue:work', ['--stop-when-empty' => true, '--tries' => 1, '--max-time' => 480, '--sleep' => 0, '--memory' => 2048]);
            }
        } catch (\Throwable $e) {
            rescue(fn () => SiteErrors::record($e), null, false);
        } finally {
            Cache::forget('desk:jobs-running');
        }
        $after = self::stuck();
        rescue(fn () => AuditLog::record('jobs.retried', null, ['tried' => $before, 'left' => $after]), null, false);

        return [$before, $after];
    }

    /** Forget every stuck job (they are not run again). */
    public static function clearStuck(): int
    {
        $n = self::stuck();
        if ($n > 0) {
            DB::table('failed_jobs')->delete();
            AuditLog::record('jobs.cleared', null, ['cleared' => $n]);
        }

        return $n;
    }

    /**
     * Make a backup now, in this process (hatpakha:backup-db, the nightly job's own command).
     *
     * @return array{0: 'done'|'skipped'|'failed', 1: string} the result and the command's own last line
     */
    public static function backup(): array
    {
        if (! self::backsUp()) {
            return ['skipped', ''];
        }
        @set_time_limit(600);
        Cache::put('desk:backup-running', true, 900);
        try {
            $code = Artisan::call('hatpakha:backup-db', ['--label' => 'desk', '--keep' => 3]);
            $said = trim((string) Artisan::output());
        } catch (\Throwable $e) {
            $code = 1;
            $said = mb_substr($e->getMessage(), 0, 200);
        } finally {
            Cache::forget('desk:backup-running');
        }
        $ok = $code === 0;
        $ok ? Cache::forget('desk:backup-failed') : Cache::put('desk:backup-failed', mb_substr($said, 0, 200), 86400 * 7);
        rescue(fn () => AuditLog::record('backup.run', null, ['ok' => $ok]), null, false);

        return [$ok ? 'done' : 'failed', $said];
    }
}
