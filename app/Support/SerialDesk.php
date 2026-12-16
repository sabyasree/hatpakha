<?php

namespace App\Support;

use App\Ai\Claude;
use App\Ai\SerialWriter;
use App\Models\EditorTask;
use App\Models\Post;
use App\Models\Serial;
use App\Models\Setting;

/**
 * D434 (owner, 2026-12-16: "Desk writing serials change to daily episode", and asked who publishes them: "Publish by
 * itself after checks"). The handed-over job "serials" (switch in /desk → নিজে থেকে চলা কাজ), every ten minutes, for the
 * desk's own DAILY serials. The detective series keeps its own job (Handover::cases, D214); a writer's serial is
 * never touched.
 *
 *   - A serial whose last planned episode is out is marked finished.
 *   - An AI-written serial keeps SerialWriter::AHEAD_DAILY unpublished episodes ready (one is written in a run at most,
 *     and one try in WRITE_HOURS for a serial; the morning shift's keepAhead does the same).
 *   - Each AI-drafted episode, in order, is read by a second reader (App\Ai\SerialCheck) against the plan and the
 *     episodes before it. A problem goes back to the writer first (the smallest cure, then a rewrite, REPAIR_TRIES in
 *     all); if it cannot be cured the episode waits for the owner with the reasons in a flag, and no later episode
 *     overtakes it. A passed episode gets the next free morning (Serial::nextEpisodeAt) and goes out by itself.
 *     An episode the owner stopped is left alone, and so are the ones after it.
 *   - With PLAN_LEFT or fewer episodes still to come, that writer's next serial is planned (30-35 episodes; one try a
 *     day). It waits as a PROPOSAL: the owner starts it by publishing its first episode. Never started by itself.
 *   - Pictures: App\Support\SerialArt (poster + every 5th episode).
 *
 * A ready-written serial (D437, shelf_key) has all its episodes scheduled already: only "finished" and pictures apply.
 */
final class SerialDesk
{
    public const PLAN_LEFT = 5;

    public const WRITE_HOURS = 2;

    public static function run(): int
    {
        $owner = Handover::owner();
        $n = 0;
        $wrote = false;
        foreach (SerialArt::serials()->where(fn ($q) => $q->whereNull('writer')->orWhere('writer', '!=', 'serial_detective'))->get() as $serial) {
            $planned = count((array) ($serial->bible['episodes'] ?? []));
            $out = (int) $serial->liveEpisodes()->max('episode_no');
            if ($planned > 0 && $out >= $planned) {
                $serial->forceFill(['status' => 'finished'])->save();
                Handover::note('serial_finished', null, ['serial' => $serial->id]);
                $n++;

                continue;
            }
            if ($serial->shelf_key || ! isset(SerialWriter::WRITERS[$serial->writer])) {
                continue;   // ready-written, or no AI writer behind it: nothing to write or check
            }
            $n += self::schedule($serial, $owner);
            if (! $wrote && self::aiReady() && self::ahead($serial) < SerialWriter::AHEAD_DAILY && $serial->nextEpisodeNo() <= $planned && self::mayWrite($serial)) {
                $wrote = true;   // a long piece of writing: one in a run
                rescue(fn () => SerialWriter::next($serial), null, true);
            }
            if ($planned - $out <= self::PLAN_LEFT && ! Serial::where('writer', $serial->writer)->whereNull('user_id')->whereNull('shelf_key')
                ->where(fn ($q) => $q->where('status', 'proposed')->orWhere(fn ($q) => $q->whereIn('status', ['active', 'paused'])->where('id', '>', $serial->id)))->exists()) {   // none waiting, none already begun
                $n += (int) self::planNext((string) $serial->writer);
            }
        }
        // An episode the owner has dealt with by hand no longer needs its flag.
        foreach (EditorTask::where('type', 'alert')->where('status', 'open')->where('key', 'like', 'handover.episode.%')->get() as $flag) {
            if (Post::whereKey((int) substr($flag->key, strlen('handover.episode.')))->where('status', 'draft')->doesntExist()) {
                $flag->close('dismissed');
            }
        }
        $waiting = Serial::whereNull('user_id')->where('cadence', 'daily')->where('status', 'proposed')->whereIn('writer', array_keys(SerialWriter::WRITERS))->whereHas('episodes')->pluck('title')->all();
        Handover::flag('serial_waiting', $waiting ? __('নতুন ধারাবাহিকের প্রস্তাব তৈরি: ডেস্ক → ধারাবাহিক-এ খুলে পরিকল্পনা পড়ুন। প্রথম পর্ব প্রকাশ করলে ধারাবাহিক শুরু হবে, তারপর রোজ একটি করে পর্ব যাচাই হয়ে নিজে থেকে প্রকাশ হবে') : null, $waiting);

        rescue(fn () => SerialArt::run(), null, true);

        return $n;
    }

    /** The drafted episodes of one serial, in order: checked, cured if need be, given their morning. */
    private static function schedule(Serial $serial, ?\App\Models\User $owner): int
    {
        $n = 0;
        foreach ($serial->episodes()->where('status', 'draft')->whereNotNull('ai_drafted_at')->get() as $ep) {
            if ($ep->auto_stopped || ! $owner) {
                break;   // the owner: "not this one by itself"; the episodes after it wait behind it
            }
            if ((int) $ep->episode_no > 1 && ! $serial->episodes()->where('episode_no', (int) $ep->episode_no - 1)->whereIn('status', ['scheduled', 'published'])->exists()) {
                break;   // never out of order
            }
            $problems = Handover::episodeProblems($serial, $ep);
            if ($problems && Handover::repairEpisode($serial, $ep, $problems)) {
                Handover::flag('episode.'.$ep->id, null);

                break;   // the new text is checked on the next round
            }
            if ($problems !== []) {
                if ($problems !== null || self::aiReady()) {   // while the AI rests there is nothing to say: it is checked when it is back
                    Handover::flag('episode.'.$ep->id, __('ডেস্কের ধারাবাহিকের এই পর্বটি যাচাইয়ে আটকেছে, তাই প্রকাশ হয়নি। পড়ে ঠিক করুন; ঠিক হলে নিজে থেকে প্রকাশ হবে: ').$ep->title, $problems ?? [__('পর্বটি যাচাই করা যায়নি; একটু পরে আবার চেষ্টা হবে।')]);
                }

                break;
            }
            Handover::flag('episode.'.$ep->id, null);
            $at = $serial->nextEpisodeAt();
            if ($ep->proposed_image_path && ! $ep->featured_image_path) {
                CoverImage::acceptProposed($ep);
            }
            $ep->forceFill(['slug' => str_starts_with((string) $ep->slug, 'desk-') ? Review::uniqueSlug(Transliterate::slug($ep->title) ?: 'lekha-'.$ep->id, $ep->id) : $ep->slug,
                'status' => $at->isFuture() ? 'scheduled' : 'published', 'published_at' => $at, 'reviewed_by' => $owner->id, 'reviewed_at' => now(), 'auto_publish_at' => null])->save();
            EditorTask::where('type', 'serial_episode')->where('status', 'open')->where('subject_id', $ep->id)->get()->each->close();
            Handover::note('episode', $ep, ['at' => $at->toIso8601String(), 'serial' => $serial->id]);
            $n++;
        }

        return $n;
    }

    /** Episodes written and not yet out. */
    public static function ahead(Serial $serial): int
    {
        return $serial->episodes()->where(fn ($q) => $q->whereIn('status', ['draft', 'pending'])->orWhere(fn ($q) => $q->where('status', 'scheduled')->where('published_at', '>', now())))->count();
    }

    private static function aiReady(): bool
    {
        return Claude::blocked() === null && filled(config('ai.anthropic.key'));
    }

    /** One try in WRITE_HOURS for a serial: an episode is a long, costly piece of writing. */
    private static function mayWrite(Serial $serial): bool
    {
        $key = 'handover.serial_wrote.'.$serial->id;
        $last = Setting::get($key);
        if ($last && \Illuminate\Support\Carbon::parse($last)->gt(now()->subHours(self::WRITE_HOURS))) {
            return false;
        }
        Setting::put($key, now()->toIso8601String());

        return true;
    }

    /** The writer's next serial, as a proposal the owner starts. One try a day. */
    private static function planNext(string $writer): bool
    {
        if (! self::aiReady()) {
            return false;
        }
        $today = now('Asia/Kolkata')->toDateString();
        if (Setting::get('handover.serial_tried.'.$writer) === $today) {
            return false;
        }
        Setting::put('handover.serial_tried.'.$writer, $today);
        [$serial, $why] = SerialWriter::start($writer);
        Handover::flag('serial_plan.'.$writer, $serial ? null : __('পরের ধারাবাহিকের পরিকল্পনা তৈরি হয়নি; কাল আবার চেষ্টা হবে'), $serial ? [] : [(string) $why]);
        if ($serial) {
            Handover::note('serial_planned', null, ['serial' => $serial->id, 'writer' => $writer]);
        }

        return (bool) $serial;
    }
}
