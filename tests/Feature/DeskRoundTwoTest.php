<?php

namespace Tests\Feature;

use App\Ai\Team;
use App\Enums\Role;
use App\Filament\Pages\HandoverPage;
use App\Filament\Pages\HealthReport;
use App\Filament\Pages\NewsletterList;
use App\Filament\Pages\Planner;
use App\Filament\Resources\PieceStats\Pages\ListPieceStats;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\CsvExport;
use App\Filament\Support\Done;
use App\Filament\Support\OtherSwitches;
use App\Filament\Support\Tech;
use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\NewsletterSubscriber;
use App\Models\PrintableSubscriber;
use App\Models\User;
use App\Support\HealthReport as Report;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** D515: the second desk round (CSV files, the switches read as switches, the decision under the text, plain words before server words). */
class DeskRoundTwoTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00', 'Asia/Kolkata'));
        $this->owner = User::factory()->create(['role' => Role::Admin, 'email' => 'owner@example.test', 'created_at' => '2026-01-01 00:00:00']);
        $this->actingAs($this->owner);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function body($response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }

    public function test_a_csv_file_is_for_admins_only_is_logged_and_never_runs_a_formula(): void
    {
        $response = CsvExport::download('x.csv', ['name', 'n'], [['=HYPERLINK("x")', 3], ['কবিতা', -4]], 'test-list', 2);
        $csv = $this->body($response);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('কবিতা,-4', $csv);
        $log = AuditLog::where('action', 'desk.exported')->sole();
        $this->assertSame('test-list', $log->meta['what'] ?? $log->context['what'] ?? null);

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        try {
            CsvExport::download('x.csv', ['a'], [], 'test-list', 0);
            $this->fail('an editor must not get a file');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame(1, AuditLog::where('action', 'desk.exported')->count());
        Livewire::test(ListPieceStats::class)->assertOk()->assertActionHidden('export');
    }

    public function test_the_three_lists_come_down_as_files_and_the_two_address_lists_stay_apart(): void
    {
        $this->makePost(['title' => 'নদীর নাম', 'slug' => 'nodir-nam']);
        NewsletterSubscriber::create(['email' => 'reader@example.test', 'status' => 'subscribed', 'consented_at' => now()]);
        PrintableSubscriber::create(['email' => 'parent@example.test', 'lang' => 'en', 'status' => 'subscribed', 'token' => str_repeat('a', 40),
            'source_kind' => 'pack', 'source_path' => '/coloring-pages/animals/', 'consented_at' => now()]);

        Livewire::test(HealthReport::class)->assertSeeHtml('data-health-export')->call('export')
            ->assertFileDownloaded('hatpakha-report-2026-12-21-2026-12-26.csv');
        $rows = HealthReport::exportRows(Report::build('week', 0));
        $this->assertGreaterThan(20, count($rows));
        foreach ($rows as $row) {
            $this->assertCount(3, $row);
            $this->assertStringNotContainsString('@', (string) $row[2], 'the report file names nobody');
        }

        Livewire::test(ListPieceStats::class)->assertActionVisible('export')->callAction('export')->assertFileDownloaded('hatpakha-pieces.csv');

        $page = Livewire::test(NewsletterList::class)->assertActionVisible('export')->callAction('export')->assertFileDownloaded('hatpakha-magazine-letter-list.csv');
        $csv = base64_decode($page->effects['download']['content']);
        $this->assertStringContainsString('reader@example.test,magazine', $csv);
        $this->assertStringContainsString('owner@example.test,magazine,account', $csv);
        $this->assertStringNotContainsString('parent@example.test', $csv, 'the printables list is another list with its own file');

        $what = AuditLog::where('action', 'desk.exported')->orderBy('id')->get()->map(fn ($l) => ($l->meta ?? $l->context)['what'])->all();
        $this->assertSame(['report:week:2026-12-21', 'pieces', 'magazine-letter-list'], $what);
    }

    public function test_the_weekly_report_counts_waiting_pieces_as_the_menu_does(): void
    {
        $writer = User::factory()->create(['role' => Role::Writer]);
        $new = $this->makePost(['status' => 'pending', 'published_at' => null]);
        $new->forceFill(['submitted_by' => $writer->id, 'submitted_at' => '2026-12-24 10:00:00'])->saveQuietly();
        $this->makePost(['status' => 'pending', 'published_at' => null]);   // an old imported one: no submitter

        $r = Report::build('week', 0);
        $this->assertSame(1, $r['publishing']['waiting']);
        $this->assertSame(1, $r['publishing']['waiting_old']);
        $this->assertSame('১', (string) PostResource::getNavigationBadge());
        $todo = collect($r['todo'])->firstWhere('url', '/desk/posts');
        $this->assertSame(1, $todo['n']);
        Livewire::test(HealthReport::class)->assertSeeHtml('data-health-old')->assertSee('পুরনো জমা (আলাদা তালিকা, উপরের সংখ্যায় ধরা নেই)');
    }

    public function test_the_month_end_estimate_is_one_sum(): void
    {
        AiUsage::create(['provider' => 'anthropic', 'model' => 'x', 'purpose' => 'review', 'cost_usd' => 7])->forceFill(['created_at' => '2026-12-24 06:00:00'])->saveQuietly();
        AiUsage::create(['provider' => 'anthropic', 'model' => 'x', 'purpose' => 'review', 'cost_usd' => 3])->forceFill(['created_at' => '2026-12-02 06:00:00'])->saveQuietly();
        AiUsage::create(['provider' => 'anthropic', 'model' => 'x', 'purpose' => 'review', 'cost_usd' => 50])->forceFill(['created_at' => '2026-11-29 06:00:00'])->saveQuietly();
        // December so far 10; the last seven days 7, so 1 a day for the five days left
        $this->assertSame(15.0, Team::forecast());
        $this->assertSame(15.0, Team::forecast(Carbon::parse('2026-12-26 06:30:00', 'UTC')));
        foreach (['Filament/Pages/AiTeam.php', 'Support/TeamOffice.php', 'Ai/Chief.php'] as $file) {
            $this->assertStringContainsString('Team::forecast(', file_get_contents(app_path($file)), $file.' shows the same estimate');
        }
    }

    public function test_the_handover_page_has_real_switches_and_lists_the_switches_kept_elsewhere(): void
    {
        $rows = OtherSwitches::all();
        $this->assertGreaterThanOrEqual(8, count($rows));
        foreach ($rows as $row) {
            $this->assertStringStartsWith('http', $row['url']);
            $this->assertIsBool($row['on']);
        }
        $this->assertContains('শংসাপত্র', array_column($rows, 'page'));
        $this->assertNotContains('মার্কেটিং', array_column($rows, 'page'), 'a channel that is not set up has no switch to show');

        Livewire::test(HandoverPage::class)->assertOk()->assertSeeHtml('role="switch"')->assertSeeHtml('aria-checked=')
            ->assertSeeHtml('data-other-switches')->assertSee('অন্য পাতার সুইচ')->assertSee('শংসাপত্র নিজে থেকে দেওয়া');
        $blade = file_get_contents(resource_path('views/filament/pages/handover.blade.php'));
        $this->assertSame(substr_count($blade, 'role="switch"'), substr_count($blade, 'wire:confirm='), 'every switch asks first');
    }

    public function test_the_decision_buttons_also_stand_under_the_text_of_a_waiting_piece_only(): void
    {
        $writer = User::factory()->create(['role' => Role::Writer]);
        $post = $this->makePost(['status' => 'pending', 'published_at' => null]);
        $post->forceFill(['submitted_by' => $writer->id, 'submitted_at' => '2026-12-24 10:00:00'])->saveQuietly();
        Livewire::test(EditPost::class, ['record' => $post->id])->assertOk()->assertSeeHtml('data-decide-here')
            ->assertSeeHtml("mountAction('approve')")->assertSeeHtml("mountAction('requestChanges')")->assertSeeHtml("mountAction('reject')")
            ->assertActionVisible('approve')->assertActionVisible('requestChanges')->assertActionVisible('reject');

        $out = $this->makePost();
        Livewire::test(EditPost::class, ['record' => $out->id])->assertOk()->assertDontSeeHtml('data-decide-here');
    }

    public function test_the_waiting_tab_leaves_out_the_columns_that_are_empty_there(): void
    {
        $this->makePost();
        Livewire::test(ListPosts::class)->assertOk()
            ->assertTableColumnHidden('published_at')->assertTableColumnHidden('audit_label')->assertTableColumnHidden('backlog_tier')
            ->set('activeTab', 'published')
            ->assertTableColumnVisible('published_at')->assertTableColumnVisible('audit_label')->assertTableColumnVisible('backlog_tier');
    }

    public function test_a_crowded_day_in_the_planner_shows_five_and_a_more_button(): void
    {
        foreach (range(1, 7) as $i) {
            $this->makePost(['title' => 'ভোরের লেখা '.$i, 'slug' => 'bhor-'.$i, 'status' => 'scheduled', 'published_at' => Carbon::parse('2026-12-27 05:1'.$i.':00', 'Asia/Kolkata')]);
        }
        $html = Livewire::test(Planner::class)->assertOk()->html();
        $this->assertStringContainsString('data-pl-more', $html);
        $this->assertStringContainsString('+ আরও ২', $html);
        $this->assertSame(5, Planner::OTHER_SHOWN);
    }

    public function test_a_sent_message_says_when_this_is_not_the_live_site(): void
    {
        config(['app.url' => 'https://hatpakha.com', 'mail.off_live' => null]);
        $this->assertNull(Done::offLive());
        $this->assertSame('লেখককে জানানো হলো।', Done::offLive('লেখককে জানানো হলো।'), 'the live site adds nothing');
        config(['app.url' => 'https://staging.hatpakha.com']);
        $this->assertFalse(\App\Support\MailGuard::live());
        $this->assertStringContainsString('এটি আসল সাইট নয়', (string) Done::offLive());
        $this->assertStringStartsWith('লেখককে জানানো হলো। এটি আসল সাইট নয়', (string) Done::offLive('লেখককে জানানো হলো।'));
    }

    public function test_server_words_are_folded_behind_a_plain_sentence(): void
    {
        $this->assertSame('', (string) Tech::fold(null));
        $html = (string) Tech::fold('cURL error 28: <script>alert(1)</script>');
        $this->assertStringContainsString('<details data-tech', $html);
        $this->assertStringContainsString('কারিগরি তথ্য', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString(' open', explode('>', $html)[0]);

        // the desk's pages no longer print an error column or a setting's name in the running sentence
        foreach (glob(resource_path('views/filament/{*,*/*}.blade.php'), GLOB_BRACE) as $file) {
            $blade = file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/\{\{\s*\$[a-zA-Z>-]*(_error|->error)\s*\}\}/', $blade, basename($file).' prints a server message as it came');
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/u", $blade, $m);
            foreach ($m[1] as $text) {
                $this->assertDoesNotMatchRegularExpression('/ENV_FILE|docs\/[A-Z]+\.md/', $text, basename($file).': '.$text);
            }
        }
    }

    public function test_the_reader_signals_page_shows_the_four_counts_that_had_no_page(): void
    {
        $post = $this->makePost(['title' => 'শেয়ারের লেখা']);
        DB::table('share_visits')->insert(['post_id' => $post->id, 'via' => 'w', 'day' => '2026-12-25', 'visits' => 9]);
        DB::table('learn_downloads')->insert(['day' => '2026-12-25', 'file' => 'first-letters-1-a4', 'count' => 4]);
        $more = \App\Support\ReaderSignals::more('2026-12-01', Carbon::parse('2026-12-01'));
        $this->assertSame(9, $more['via']['w'] ?? null);
        $this->assertSame('শেয়ারের লেখা', $more['shared'][0]['title']);
        $this->assertSame([[], 0, 4], [$more['sheets'], $more['sheetsTotal'], $more['sheetsOld']], 'The old count was mostly programs (D529)');
        DB::table('learn_downloads')->insert(['day' => '2026-12-29', 'file' => 'kar-1-a4', 'count' => 3]);
        $more = \App\Support\ReaderSignals::more('2026-12-01', Carbon::parse('2026-12-01'));
        $this->assertSame([3, 3, 4], [$more['sheets'][0]['n'], $more['sheetsTotal'], $more['sheetsOld']]);
        Livewire::test(\App\Filament\Pages\ReaderSignalsPage::class)->assertOk()->assertSeeHtml('data-signals-more')->assertSee('শেয়ার করা লিংক ধরে কত জন এলেন');
    }
}
