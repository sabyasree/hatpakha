<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\GameBoard;
use App\Filament\Pages\HealthReport;
use App\Filament\Resources\Sponsors\Pages\CreateSponsor;
use App\Filament\Resources\Sponsors\Pages\EditSponsor;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Filament\Resources\Sponsors\SponsorResource;
use App\Models\ContactMessage;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\DeskAlarms;
use App\Support\DeskNumbers;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** A background job that goes wrong until it is told not to (for the stuck-jobs test). */
class DeskNumbersTestJob implements \Illuminate\Contracts\Queue\ShouldQueue
{
    use \Illuminate\Foundation\Queue\Queueable;

    public static bool $fail = true;

    public static int $ran = 0;

    public function handle(): void
    {
        if (self::$fail) {
            throw new \RuntimeException('Could not reach reader@example.test');
        }
        self::$ran++;
    }
}

/** D512: the numbers the desk did not show (the খেলাঘর, growth, income), the alarms on the first screen and their buttons, the sponsor record. */
class DeskNumbersTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00', 'Asia/Kolkata'));
        $this->owner = User::factory()->create(['role' => Role::Admin, 'created_at' => '2026-01-01 00:00:00']);
        $this->actingAs($this->owner);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_arcade_is_counted_game_by_game(): void
    {
        $slugs = array_keys(array_filter(\App\Support\Arcade::all(), fn ($g) => ! $g['classic']));
        [$a, $b] = [$slugs[0], $slugs[1]];
        $plays = fn (string $day, string $slug, string $event, int $n) => DB::table('arcade_plays')->insert(compact('day', 'slug', 'event', 'n'));
        $plays('2026-12-26', $a, 'start', 7);
        $plays('2026-12-26', $a, 'finish', 4);
        $plays('2026-12-22', $a, 'start', 5);
        $plays('2026-12-01', $a, 'start', 20);   // inside thirty days, outside seven
        $plays('2026-11-20', $a, 'start', 99);   // too old
        $plays('2026-12-25', $b, 'start', 3);
        $plays('2026-12-25', $b, 'share', 2);
        $two = User::factory()->count(2)->create(['created_at' => '2026-01-01 00:00:00']);
        foreach ([[$two[0]->id, $a, '2026-12-26'], [$two[0]->id, $a, '2026-12-25'], [$two[1]->id, $a, '2026-12-25'], [$two[1]->id, $b, '2026-12-25'], [$two[1]->id, $b, '2026-11-01']] as [$user, $slug, $day]) {
            DB::table('arcade_scores')->insert(['user_id' => $user, 'slug' => $slug, 'level' => '', 'day' => $day, 'week' => '2026-12-20', 'score' => 10, 'rank_score' => 10, 'seconds' => 60, 'created_at' => now(), 'updated_at' => now()]);
        }

        $n = DeskNumbers::arcade();
        $this->assertSame([$a, $b], array_column($n['rows'], 'slug'), 'most played first');
        $this->assertSame(['today' => 7, 'week' => 12, 'month' => 32, 'finished' => 4, 'shared' => 0, 'players' => 2], array_diff_key($n['rows'][0], ['slug' => 0, 'name' => 0]));
        $this->assertSame(['today' => 0, 'week' => 3, 'month' => 3, 'finished' => 0, 'shared' => 2, 'players' => 1], array_diff_key($n['rows'][1], ['slug' => 0, 'name' => 0]));
        $this->assertSame(['today' => 7, 'week' => 15, 'month' => 35, 'finished' => 4, 'shared' => 2, 'players' => 2], $n['total']);
        $this->assertSame(\App\Support\Arcade::all()[$a]['bn'], $n['rows'][0]['name']);

        Livewire::test(GameBoard::class)->assertOk()->assertSee('খেলাঘর: কোন খেলা কতবার')->assertSee(\App\Support\Arcade::all()[$a]['bn'])->assertSee('৩২')->assertSee('৩৫');
        Livewire::test(HealthReport::class)->assertOk()->assertSeeHtml('data-health-arcade')->assertSee('বার খেলা শুরু হয়েছে, ৭ দিনে')->assertSee('১৫');
    }

    public function test_growth_counts_new_members_and_both_lists(): void
    {
        User::factory()->create(['created_at' => '2026-12-24 10:00:00']);
        User::factory()->create(['created_at' => '2026-12-05 10:00:00']);
        User::factory()->create(['created_at' => '2026-10-05 10:00:00']);
        $letter = fn (string $email, string $status, ?string $consented, string $created, string $updated) => DB::table('newsletter_subscribers')->insert([
            'email' => $email, 'status' => $status, 'suppressed' => $status !== 'subscribed', 'consented_at' => $consented, 'created_at' => $created, 'updated_at' => $updated]);
        $letter('a@example.test', 'subscribed', '2026-12-25 08:00:00', '2026-12-25 07:00:00', '2026-12-25 08:00:00');
        $letter('b@example.test', 'unconfirmed', null, '2026-12-10 07:00:00', '2026-12-10 07:00:00');
        $letter('c@example.test', 'unsubscribed', '2026-06-01 08:00:00', '2026-06-01 07:00:00', '2026-12-23 09:00:00');
        $letter('d@example.test', 'bounced', '2026-06-01 08:00:00', '2026-06-01 07:00:00', '2026-12-02 09:00:00');
        $print = fn (string $email, string $status, ?string $consented, string $created, ?string $left) => DB::table('printable_subscribers')->insert([
            'email' => $email, 'status' => $status, 'token' => sha1($email), 'consented_at' => $consented, 'created_at' => $created, 'updated_at' => $created, 'unsubscribed_at' => $left]);
        $print('p@example.test', 'subscribed', '2026-12-22 08:00:00', '2026-12-22 07:00:00', null);
        $print('q@example.test', 'unsubscribed', '2026-11-01 08:00:00', '2026-11-01 07:00:00', '2026-12-21 07:00:00');

        $g = DeskNumbers::growth();
        $this->assertSame([1, 2], $g['members']);
        $this->assertSame(['joined' => [1, 2], 'confirmed' => [1, 1], 'left' => [1, 2]], $g['letters']);
        $this->assertSame(['joined' => [1, 1], 'confirmed' => [1, 1], 'left' => [1, 1]], $g['printables']);
        $this->assertSame([1, 1], [$g['lettersNow'], $g['printablesNow']]);

        Livewire::test(HealthReport::class)->assertOk()->assertSeeHtml('data-health-growth')->assertSee('নতুন সদস্য ও গ্রাহক')->assertSee('ছেড়েছেন বা চিঠি ফেরত');
        Livewire::test(Dashboard::class)->assertOk()->assertSeeHtml('data-desk-growth')->assertSee('পত্রিকার চিঠিতে নতুন');
        // the growth line is the owner's
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(Dashboard::class)->assertOk()->assertDontSeeHtml('data-desk-growth');
    }

    public function test_the_first_screen_says_only_what_is_true(): void
    {
        // all well: the scheduler ran a moment ago, the AI is on, nothing is stuck (the test database takes no backups)
        \App\Models\Setting::put('ai.heartbeat', now()->subMinutes(5)->toIso8601String());
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'test-key']);
        $this->assertSame([], DeskAlarms::all(true));
        Livewire::test(Dashboard::class)->assertOk()->assertDontSeeHtml('data-desk-alarms');

        // the scheduler stopped
        \App\Models\Setting::put('ai.heartbeat', now()->subHours(3)->toIso8601String());
        $this->assertSame(['scheduler'], array_column(DeskAlarms::all(true), 'key'));
        // the AI is off: everyone at the desk is told, in Bengali
        config(['ai.enabled' => false]);
        $this->assertSame(['scheduler', 'ai'], array_column(DeskAlarms::all(true), 'key'));
        $this->assertSame(['ai'], array_column(DeskAlarms::all(false), 'key'));
        $page = Livewire::test(Dashboard::class)->assertOk()->assertSeeHtml('data-alarm="scheduler"')->assertSeeHtml('data-alarm="ai"')
            ->assertSee('সাইটের নিয়মিত কাজের ঘড়ি চলছে না')->assertSee('এআই এখন কাজ করছে না')->assertDontSee('AI is switched off');
        $this->assertLessThan(strpos($page->html(), 'hp-in-counts"'), strpos($page->html(), 'data-desk-alarms'), 'the alarms stand above the day\'s work');

        // an editor sees the AI line only, with nothing they cannot open
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(Dashboard::class)->assertOk()->assertSeeHtml('data-alarm="ai"')->assertDontSeeHtml('data-alarm="scheduler"')->assertDontSee('এআই সেটিং খুলুন');
    }

    public function test_a_backup_that_is_missing_or_old_is_an_alarm_with_its_own_button(): void
    {
        \App\Models\Setting::put('ai.heartbeat', now()->toIso8601String());
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'test-key']);
        $this->assertFalse(DeskAlarms::backsUp(), 'the test database is not the kind that is backed up');
        $this->assertSame(['skipped', ''], DeskAlarms::backup());
        // pressed where no backup can be made: no false success
        Livewire::test(Dashboard::class)->callAction('backupNow')->assertNotified('এখন হলো না');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'backup.run']);
        $this->assertFalse(Cache::has('desk:backup-running'));
        // only the owner
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(Dashboard::class)->assertActionHidden('backupNow')->assertActionHidden('stuckJobs');
    }

    public function test_stuck_jobs_can_be_seen_run_again_or_cleared_from_the_desk(): void
    {
        \App\Models\Setting::put('ai.heartbeat', now()->toIso8601String());
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'test-key', 'queue.default' => 'database']);
        DeskNumbersTestJob::$fail = true;
        DeskNumbersTestJob::$ran = 0;
        dispatch(new DeskNumbersTestJob);
        dispatch(new DeskNumbersTestJob);
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 1, '--sleep' => 0, '--memory' => 4096]);
        $this->assertSame(2, DeskAlarms::stuck());

        $alarms = DeskAlarms::all(true);
        $this->assertSame(['jobs'], array_column($alarms, 'key'));
        $this->assertSame('stuckJobs', $alarms[0]['button']);
        $list = DeskAlarms::stuckList();
        $this->assertSame('DeskNumbersTestJob', $list[0]['what']);
        $this->assertStringContainsString('Could not reach …@…', $list[0]['why']);
        $this->assertStringNotContainsString('reader@example.test', $list[0]['why']);
        $html = view('filament.stuck-jobs', ['jobs' => $list, 'total' => 2])->render();
        $this->assertStringContainsString('DeskNumbersTestJob', $html);

        // a choice is needed
        Livewire::test(Dashboard::class)->assertSeeHtml('data-alarm="jobs"')->callAction('stuckJobs', [])->assertHasActionErrors(['do']);
        $this->assertSame(2, DeskAlarms::stuck());

        // run again: still failing, so they come back
        $this->assertSame([2, 2], DeskAlarms::retryStuck());
        // run again once the cause is gone: done, and the list is empty
        DeskNumbersTestJob::$fail = false;
        $this->assertSame([2, 0], DeskAlarms::retryStuck());
        $this->assertSame(2, DeskNumbersTestJob::$ran);
        $this->assertDatabaseHas('audit_logs', ['action' => 'jobs.retried']);
        $this->assertSame([], DeskAlarms::all(true));

        // clear
        DeskNumbersTestJob::$fail = true;
        dispatch(new DeskNumbersTestJob);
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 1, '--sleep' => 0, '--memory' => 4096]);
        $this->assertSame(1, DeskAlarms::stuck());
        Livewire::test(Dashboard::class)->callAction('stuckJobs', ['do' => 'clear'])->assertNotified('১টি আটকে থাকা কাজ তালিকা থেকে মোছা হল');
        $this->assertSame(0, DeskAlarms::stuck());
        $this->assertDatabaseHas('audit_logs', ['action' => 'jobs.cleared', 'user_id' => $this->owner->id]);
        // "run again" from the desk answers at once and does the work after the page
        dispatch(new DeskNumbersTestJob);
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 1, '--sleep' => 0, '--memory' => 4096]);
        DeskNumbersTestJob::$fail = false;
        DeskNumbersTestJob::$ran = 0;
        \App\Models\AuditLog::where('action', 'jobs.retried')->delete();
        Livewire::test(Dashboard::class)->callAction('stuckJobs', ['do' => 'retry'])->assertHasNoActionErrors();
        $this->assertSame([1, 0], [DeskNumbersTestJob::$ran, DeskAlarms::stuck()], 'the job ran after the page had answered');
        $this->assertDatabaseHas('audit_logs', ['action' => 'jobs.retried', 'user_id' => $this->owner->id]);
        $this->assertFalse(Cache::has('desk:jobs-running'));
    }

    public function test_the_sponsor_record_is_the_owners_and_adds_up(): void
    {
        $this->assertSame('₹১২,৫০০', SponsorResource::rupees(12500));
        $this->assertSame('₹১২,৩৪,৫৬৭', SponsorResource::rupees(1234567));
        $this->assertSame('₹৫০০', SponsorResource::rupees(500));

        Livewire::test(CreateSponsor::class)
            ->fillForm(['name' => 'পরীক্ষা প্রকাশনী', 'place' => 'kolom', 'status' => 'booked', 'amount' => 5000, 'starts_on' => '2027-01-01', 'ends_on' => '2026-12-01'])
            ->call('create')->assertHasFormErrors(['ends_on']);
        Livewire::test(CreateSponsor::class)
            ->fillForm(['name' => 'পরীক্ষা প্রকাশনী', 'place' => 'kolom', 'status' => 'booked', 'amount' => 5000, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31'])
            ->call('create')->assertHasNoFormErrors();
        $s = Sponsor::firstOrFail();
        $this->assertSame([5000, 'booked', $this->owner->id, null], [$s->amount, $s->status, $s->created_by, $s->contact_message_id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sponsor.created', 'subject_id' => $s->id]);
        $this->assertSame(['month' => 0, 'year' => 0, 'due' => 5000, 'open' => 0], Sponsor::totals());

        // paid: income from the day the money came
        Livewire::test(EditSponsor::class, ['record' => $s->id])->fillForm(['paid_on' => '2026-12-20', 'status' => 'running'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'sponsor.updated', 'subject_id' => $s->id]);
        Sponsor::create(['name' => 'আগের মাস', 'place' => 'advert', 'status' => 'done', 'amount' => 2000, 'paid_on' => '2026-03-10']);
        Sponsor::create(['name' => 'গত বছর', 'place' => 'advert', 'status' => 'done', 'amount' => 900, 'paid_on' => '2025-12-30']);
        Sponsor::create(['name' => 'হয়নি', 'place' => 'issue', 'status' => 'cancelled', 'amount' => 7000, 'paid_on' => '2026-12-21']);
        Sponsor::create(['name' => 'খোঁজ', 'place' => 'serial', 'status' => 'enquiry', 'amount' => 0]);
        $this->assertSame(['month' => 5000, 'year' => 7000, 'due' => 0, 'open' => 1], Sponsor::totals());

        Livewire::test(ListSponsors::class)->assertOk()->assertSee('পরীক্ষা প্রকাশনী')->assertSee('₹৫,০০০')->assertSee('এই মাসে পাওয়া: ₹৫,০০০ · এই বছরে: ₹৭,০০০');
        Livewire::test(HealthReport::class)->assertOk()->assertSeeHtml('data-health-income')->assertSee('₹৫,০০০')->assertSee('₹৭,০০০');
        // a ledger keeps its lines
        $this->assertFalse(SponsorResource::canDelete($s));

        // an editor has no such page, and it has no public address
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(SponsorResource::canAccess());
        Livewire::test(ListSponsors::class)->assertForbidden();
        auth()->logout();
        $this->get('/sponsors/')->assertNotFound();
    }

    public function test_a_sponsor_enquiry_can_be_put_into_the_record(): void
    {
        $m = ContactMessage::create(['kind' => 'advertise', 'topic' => 'sponsor_serial', 'name' => 'অমল রায়', 'email' => 'amal@example.test', 'organisation' => 'রায় বুকস', 'phone' => '9000000000', 'body' => 'ধারাবাহিকের পাশে থাকতে চাই', 'status' => 'new']);
        $other = ContactMessage::create(['kind' => 'contact', 'topic' => 'general', 'name' => 'পাঠক', 'email' => 'pathok@example.test', 'body' => 'প্রশ্ন', 'status' => 'new']);

        Livewire::test(\App\Filament\Resources\ContactMessages\Pages\ListContactMessages::class)
            ->assertTableActionVisible('toSponsor', $m)->assertTableActionHidden('toSponsor', $other)
            ->assertTableActionHasUrl('toSponsor', SponsorResource::getUrl('create').'?from='.$m->id, $m);

        Livewire::withQueryParams(['from' => $m->id])->test(CreateSponsor::class)
            ->assertFormSet(['name' => 'রায় বুকস', 'place' => 'serial', 'status' => 'enquiry'])
            ->call('create')->assertHasNoFormErrors();
        $s = Sponsor::firstOrFail();
        $this->assertSame($m->id, $s->contact_message_id);
        $this->assertStringContainsString('amal@example.test', $s->contact);
        Livewire::test(\App\Filament\Resources\ContactMessages\Pages\ListContactMessages::class)
            ->assertTableActionHasUrl('toSponsor', SponsorResource::getUrl('edit', ['record' => $s]), $m);
        Livewire::test(EditSponsor::class, ['record' => $s->id])->assertActionVisible('enquiry')->mountAction('enquiry')->assertOk();
        // a message that is not a sponsor enquiry fills nothing in
        Livewire::withQueryParams(['from' => $other->id])->test(CreateSponsor::class)->assertFormSet(['name' => null]);
    }
}
