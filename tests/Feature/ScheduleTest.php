<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D57: shifts run in-process (Hostinger's cron PHP has no proc_open), and they really run. */
class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_shift_is_an_in_process_callback_and_runs(): void
    {
        $events = collect(app(Schedule::class)->events());
        $this->assertCount(66, $events);   // + did the two pins reach Pinterest, asked twice (D528) // + the খেলাঘর's weekly result letter (off until switched on, D495) // + the খেলাঘর's evening notice (off until switched on) and its nightly dealing (D494) // + the come-back notes behind the owner's switches (two; not started while off) and the clearing of old visit days (part D) + old page copies removed (D464) + note drafts for the owner (D442) + the writers room (D420) + pages through IndexNow (D419) + the reels on YouTube (D417) + two Pinterest pins, a piece and a printable (D394) + the Telegram channel (D391) + X and LinkedIn through Buffer (D358) + LinkedIn (D342) + game talk and riddles screened (D331)   // + অক্ষরজাল learns words + the quiz's last try on Sunday (D330) + weekly quiz draft and its retry (D328) + half-price AI batches (D296) + text fingerprints (D248) + game titles on the 1st (D243) + + comments told to writers (D217) + + handed-over jobs (D208) + + comment replies (D189) + + writer invitations: written, sent (D188) + + the marketing plan: tomorrow, today, posts, numbers, lessons, streak reminder (D182; replaces Facebook morning and evening) + + reported game words (D179) + পাঠকের কলম: open, screen, pick, publish (D175, D176) + reading history (D166) + old letters (D161) + 12 shifts and jobs + the nightly backup (D92) + relaunch letters (D104) + reader insights (D119) + the daily phone note (D128) + push announcements (D132) + search index + ebooks + Facebook (timed, morning, evening)
        $events->each(fn ($e) => $this->assertInstanceOf(CallbackEvent::class, $e, 'No child processes: '.$e->description));

        $chief = $events->first(fn ($e) => $e->description === 'ai-shift chief');
        $chief->run($this->app);
        $this->assertNotNull(Setting::get('ai.heartbeat'), 'The shift ran and the clock ticked');
    }
}
