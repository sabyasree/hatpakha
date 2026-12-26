<?php

namespace Tests\Feature;

use App\Ai\ReviewSchema;
use App\Enums\Role;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Tables\PostsTable;
use App\Models\AiReview;
use App\Models\Author;
use App\Models\Post;
use App\Models\SiteError;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D191 (owner, 2026-11-14: "how to make sure this kind of thing will not happen"): tidy examples hide errors. These
 * are deliberately awkward pieces, the kinds real writers send, and every desk screen and dialog for a piece is opened
 * against each of them. A new desk dialog or a new kind of awkward piece is added here.
 */
class MessyPiecesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: array, 1: list<array>, 2: bool}> name => [post fields, AI edits, has a writer account] */
    private function pieces(): array
    {
        $long = str_repeat('অনেক লম্বা একটা শিরোনাম যা থামতেই চায় না ', 8);

        return [
            'a poem whose fix spans two lines' => [['title' => 'বৃষ্টি', 'body_html' => "<p>আমি করিনা<br>ভয় ,মেঘলা আকাশ।</p>"], [['original' => "করিনা\nভয় ,", 'replacement' => "করি না\nভয়,", 'kind' => 'spacing']], true],
            'a fix with an arrow and quotes in it' => [['title' => 'তীর → চিহ্ন', 'body_html' => '<p>সে বলল "যাও → ওদিকে" আর \'থামো\'।</p>'], [['original' => '"যাও → ওদিকে"', 'replacement' => '“যাও → ওদিকে”', 'kind' => 'punctuation']], true],
            'a very long title, no writer account' => [['title' => mb_substr($long, 0, 380), 'body_html' => '<p>ছোট লেখা।</p>'], [], false],
            'English and Bengali mixed, with markup-like text' => [['title' => 'A day in কলকাতা <b>bold</b> & more', 'body_html' => '<p>Mixed text &lt;script&gt;alert(1)&lt;/script&gt; আর বাংলা। 5 < 6 &amp; 7 > 3.</p>'], [['original' => 'আর বাংলা।', 'replacement' => 'আর বাংলা ।', 'kind' => 'spacing']], true],
            'an empty body' => [['title' => 'ফাঁকা', 'body_html' => ''], [], true],
            'one enormous paragraph with emoji' => [['title' => 'লম্বা 😀', 'body_html' => '<p>'.str_repeat('একটানা লেখা 😀 থামা নেই ', 900).'</p>'], [['original' => 'একটানা লেখা', 'replacement' => 'এক টানা লেখা', 'kind' => 'spelling']], true],
            'no AI report at all' => [['title' => 'রিপোর্ট নেই', 'body_html' => '<p>এআই এখনও পড়েনি।</p>'], null, true],
            'an AI report with almost nothing in it' => [['title' => 'আধখানা রিপোর্ট', 'body_html' => '<p>কিছু কথা।</p>'], 'bare', true],
        ];
    }

    private function make(string $name, array $fields, $edits, bool $account, string $status): Post
    {
        static $n = 0;
        $n++;
        $writer = $account ? User::factory()->create(['role' => Role::Writer]) : null;
        $author = Author::create(['slug' => 'lekhok-'.$n, 'display_name' => 'lekhok_'.$n.'@example.com', 'user_id' => $writer?->id]);
        $post = $this->makePost(['slug' => 'messy-'.$n, 'status' => $status, 'published_at' => $status === 'published' ? now()->subDay() : null] + $fields, $author);
        $post->forceFill(['submitted_by' => $writer?->id, 'submitted_at' => now()->subDay()])->saveQuietly();
        if ($edits === 'bare') {
            AiReview::create(['post_id' => $post->id, 'provider' => 'anthropic', 'model' => 'm', 'status' => 'done', 'score' => null, 'report' => ['decision' => 'changes']]);
        } elseif (is_array($edits)) {
            AiReview::create(['post_id' => $post->id, 'provider' => 'anthropic', 'model' => 'm', 'status' => 'done', 'score' => 7,
                'report' => ReviewSchema::normalise(['quality_score' => 7, 'summary' => 'ঠিক আছে', 'genre' => 'কবিতা', 'strengths' => [], 'suggestions' => ['আর একবার দেখুন'], 'edits' => $edits,
                    'decision' => 'changes', 'note_to_writer' => "প্রথম লাইন\n\nদ্বিতীয় অনুচ্ছেদ", 'excerpt' => '', 'suggested_section' => 'poetry', 'tags' => [], 'seo_title' => '', 'seo_description' => '',
                    'policy_flags' => [], 'fits_magazine' => true, 'fit_reason' => ''])]);
        }

        return $post->fresh();
    }

    /** D338 (owner: "I can't remove the space between the lines"; "invisible zero-width spaces, I can't fix it"). */
    public function test_lines_one_per_paragraph_join_into_stanzas_and_invisible_spaces_go(): void
    {
        $html = "<p>প্রথম স্তবকের এক<br>প্রথম স্তবকের দুই</p><p>একা এক</p><p>\u{200B}</p><p>একা দুই</p><p>\u{FEFF}একা তিন</p>";
        $blank = \App\Support\BodyFormatter::joinLines($html, 'blank');
        $this->assertSame("<p>প্রথম স্তবকের এক<br>প্রথম স্তবকের দুই<br>একা এক</p>\n<p>একা দুই<br>একা তিন</p>", $blank);
        $single = \App\Support\BodyFormatter::joinLines($html, 'single');
        $this->assertSame("<p>প্রথম স্তবকের এক<br>প্রথম স্তবকের দুই</p>\n<p>একা এক<br>একা দুই<br>একা তিন</p>", $single);
        $all = \App\Support\BodyFormatter::joinLines($html, 'all');
        $this->assertSame(1, substr_count($all, '<p>'));
        foreach ([$blank, $single, $all] as $out) {
            $this->assertStringNotContainsString("\u{200B}", $out);
            $this->assertStringNotContainsString("\u{FEFF}", $out);
            $this->assertSame(\App\Support\BodyFormatter::letters($html), \App\Support\BodyFormatter::letters($out), 'not a letter changes');
        }
        // joining letters (ZWJ/ZWNJ) shape Bengali and always stay
        $this->assertStringContainsString("র\u{200D}্য", \App\Support\BodyFormatter::joinLines("<p>র\u{200D}্য</p>", 'all'));

        // every save drops invisible spaces, so an "empty" paragraph that held one goes too
        $post = $this->makePost(['body_html' => "<p>এক</p><p>\u{200B}</p><p>দুই</p>"]);
        $this->assertStringNotContainsString("\u{200B}", $post->fresh()->body_html);

        // the button sits beside the text box on the edit page
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        $poem = $this->makePost(['body_html' => '<p>এক</p><p>দুই</p><p>তিন</p>']);
        \Livewire\Livewire::test(EditPost::class, ['record' => $poem->id])->assertOk()->assertSee('লাইনের ফাঁক সরান')
            ->callAction(\Filament\Actions\Testing\TestAction::make('joinLines')->schemaComponent('body_html'), data: ['mode' => 'all'])
            ->assertHasNoErrors();
        $this->assertSame('<p>এক<br>দুই<br>তিন</p>', $poem->fresh()->body_html);
    }

    /** D334: a long serial episode (Bengali goes as \\uXXXX, six bytes a letter) passed Livewire's 1 MB limit on save. */
    public function test_a_long_piece_can_be_saved_from_the_desk_but_a_huge_request_is_still_refused(): void
    {
        $send = fn (int $bytes) => $this->withHeaders(['X-Livewire' => 'true'])->postJson(\Livewire\Mechanisms\HandleRequests\EndpointResolver::updatePath(), ['components' => [[
            'snapshot' => json_encode(['data' => [], 'memo' => ['id' => 'x', 'name' => 'x'], 'checksum' => 'x']),
            'updates' => ['data.body_html' => str_repeat('ক', intdiv($bytes, 6))], 'calls' => [],
        ]]]);
        $before = SiteError::count();
        $send(2_000_000);   // the size of the episode that failed
        $this->assertSame(0, SiteError::where('message', 'like', '%payload is too large%')->count(), 'A 2 MB save passes the size guard');
        $send(7_000_000);
        $this->assertSame(1, SiteError::where('message', 'like', '%payload is too large%')->count(), 'Far larger requests are still refused');
        $this->assertGreaterThan($before, SiteError::count());
    }

    public function test_every_desk_dialog_for_a_piece_opens_for_every_awkward_piece(): void
    {
        $owner = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($owner);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \App\Filament\Support\Safe::$failed = [];
        $names = array_merge(array_map(fn ($a) => $a->getName(), PostsTable::reviewActions()), ['history']);
        $this->assertContains('requestChanges', $names);

        foreach ($this->pieces() as $label => [$fields, $edits, $account]) {
            foreach (['pending', 'changes', 'published'] as $status) {
                $post = $this->make($label, $fields, $edits, $account, $status);
                $page = \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->assertOk();
                // D512: the question "সংরক্ষণ" asks when the status drop-down would put the piece before readers, or take it away
                try {
                    $page->set('data.status', $status === 'published' ? 'draft' : 'published')
                        ->mountAction(\Filament\Actions\Testing\TestAction::make('save')->schemaComponent('form-actions', schema: 'content'))->assertOk();
                    $this->assertNotNull((fn () => $this->saveQuestion())->call($page->instance()));
                    $this->assertSame($status, $post->fresh()->status, 'asking changes nothing');
                } catch (\PHPUnit\Framework\AssertionFailedError $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    $this->fail("“save question” on “{$label}” ({$status}): ".$e::class.': '.mb_substr($e->getMessage(), 0, 300));
                }
                foreach ($names as $action) {
                    try {
                        // Opening is what broke; a dialog not offered for this piece simply does not open.
                        \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->mountAction($action)->assertOk();
                    } catch (\Throwable $e) {
                        $this->fail("“{$action}” on “{$label}” ({$status}): ".$e::class.': '.mb_substr($e->getMessage(), 0, 300));
                    }
                }
            }
        }
        // D478: "আগের সিদ্ধান্ত বহাল রাখুন" opens for every awkward piece that was selected earlier and sent again,
        // with or without the text that had been selected kept in the history
        foreach ($this->pieces() as $label => [$fields, $edits, $account]) {
            if (! $account) {
                continue;   // only a writer with an account can take a piece back
            }
            $post = $this->make($label, $fields, $edits, $account, 'pending');
            if ($edits !== null) {
                \App\Models\PostVersion::create(['post_id' => $post->id, 'kind' => 'withdrawn', 'title' => 'আগের <i>শিরোনাম</i>', 'body_html' => '<p>আগের লেখা &amp; আরও</p>', 'created_at' => now()->subHour()]);
            }
            \App\Models\AuditLog::record('submission.withdrawn', $post, ['was' => 'scheduled'] + ($edits === 'bare' ? [] : ['at' => now()->addDays(2)->toIso8601String()]));
            try {
                \Livewire\Livewire::test(EditPost::class, ['record' => $post->id])->assertOk()->assertActionVisible('keepDecision')->mountAction('keepDecision')->assertOk()->assertActionMounted('keepDecision');
            } catch (\Throwable $e) {
                $this->fail("“keepDecision” on “{$label}”: ".$e::class.': '.mb_substr($e->getMessage(), 0, 300));
            }
        }
        // D404: the planner's week and month, its piece card and "বসান" open for every awkward piece
        $planner = \Livewire\Livewire::withQueryParams(['from' => now('Asia/Kolkata')->subDay()->format('Y-m-d')])->test(\App\Filament\Pages\Planner::class)->assertOk();
        foreach (Post::all() as $p) {
            $p->status === 'published' ? $planner->mountAction('detail', ['key' => 'post-'.$p->id])->assertOk()->unmountAction()
                : ($p->status === 'pending' ? $planner->mountAction('place', ['id' => $p->id])->assertOk()->unmountAction() : null);
        }
        \Livewire\Livewire::withQueryParams(['view' => 'month'])->test(\App\Filament\Pages\Planner::class)->assertOk();
        \Livewire\Livewire::test(ListPosts::class)->assertOk()->set('activeTab', 'all')->assertOk()->set('activeTab', 'confirm')->assertOk();   // D280: with the writer (agree or change)

        // D230 (owner: a piece that was out still sat under "সময় ঠিক করা"): opening the list puts it right, with no wait for the ten-minute job.
        $out = $this->makePost(['slug' => 'out-already', 'title' => 'জ্যোৎস্না আটকে আছে', 'status' => 'scheduled', 'published_at' => now()->subHour()]);
        $later = $this->makePost(['slug' => 'not-yet', 'title' => 'কাল বেরোবে', 'status' => 'scheduled', 'published_at' => now()->addDay()]);
        \Livewire\Livewire::test(ListPosts::class)->set('activeTab', 'scheduled')->assertSee('কাল বেরোবে')->assertDontSee('জ্যোৎস্না আটকে আছে')
            ->set('activeTab', 'published')->assertSee('জ্যোৎস্না আটকে আছে')->assertDontSee('কাল বেরোবে');
        $this->assertSame(['published', 'scheduled'], [$out->fresh()->status, $later->fresh()->status]);
        $this->assertSame([], \App\Filament\Support\Safe::$failed, 'No part of a dialog was replaced by the "could not be shown" line');
        $this->assertSame(0, SiteError::count(), 'Nothing was swallowed on the way: '.SiteError::pluck('message')->implode(' | '));
    }

    public function test_awkward_pieces_show_on_the_site_and_in_the_writers_own_pages(): void
    {
        foreach ($this->pieces() as $label => [$fields, $edits, $account]) {
            $live = $this->make($label, $fields, $edits, $account, 'published');
            $this->get($live->url())->assertOk();
            $back = $this->make($label, $fields, $edits, $account, 'changes');
            $back->forceFill(['review_note' => "একটু দেখুন\n\n— সম্পাদক"])->saveQuietly();
            if ($back->submitted_by) {
                $this->actingAs(User::find($back->submitted_by));
                $this->get('/account/')->assertOk();
                $this->get('/submit/'.$back->id.'/')->assertOk();
                auth()->logout();
            }
        }
        $this->get('/')->assertOk();
        $this->get('/archive/')->assertOk();
        $this->get('/feed/')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->assertSame(0, SiteError::count(), SiteError::pluck('message')->implode(' | '));
    }

    public function test_errors_are_kept_once_per_kind_without_personal_details_and_reach_the_owner(): void
    {
        $boom = fn () => report(new \RuntimeException('Mail to reader@example.com failed (Connection: mysql, SQL: select secret)'));
        $boom();
        $boom();
        $e = SiteError::firstOrFail();
        $this->assertSame(1, SiteError::count(), 'The same error from the same line is one row');
        $this->assertSame(2, $e->count);
        $this->assertStringNotContainsString('reader@example.com', $e->message);
        $this->assertStringNotContainsString('select secret', $e->message);
        $this->assertStringStartsWith('tests/Feature/MessyPiecesTest.php:', $e->place);
        $this->assertSame(1, \App\Support\SiteErrors::lastDay()['new']);
        $this->assertSame(1, \App\Ai\Brief::today()['errors_new']);

        $owner = User::factory()->create(['role' => Role::Admin]);
        $this->assertStringContainsString('নতুন রকমের ত্রুটি', implode(' ', array_map('strval', (new \App\Notifications\EditorBrief(\App\Ai\Brief::today()))->toMail($owner)->introLines)));
        $this->actingAs($owner);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        $this->assertSame('১', \App\Filament\Resources\SiteErrors\SiteErrorResource::getNavigationBadge());
        \Livewire\Livewire::test(\App\Filament\Resources\SiteErrors\Pages\ListSiteErrors::class)->assertSee('Mail to …@… failed')->callTableAction('seen', $e);
        $this->assertNull(\App\Filament\Resources\SiteErrors\SiteErrorResource::getNavigationBadge());

        // A part of a dialog that cannot be drawn says so and lets the rest work.
        $html = (string) \App\Filament\Support\Safe::view('filament.no-such-view');
        \App\Filament\Support\Safe::$failed = [];
        $this->assertStringContainsString('এই অংশটি এখন দেখানো গেল না', $html);
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(\App\Filament\Resources\SiteErrors\SiteErrorResource::canAccess(), 'Admins only');
    }

    /** D197 (owner: "no option to see the likes or visits for the pieces as an admin"). */
    public function test_the_desk_shows_what_readers_did_with_each_piece(): void
    {
        $busy = $this->makePost(['slug' => 'busy', 'title' => 'অনেকে পড়েছেন']);
        $quiet = $this->makePost(['slug' => 'quiet', 'title' => 'কম পড়া']);
        $this->makePost(['slug' => 'draft-x', 'title' => 'খসড়া', 'status' => 'draft', 'published_at' => null]);
        $busy->forceFill(['likes_count' => 7])->saveQuietly();
        \Illuminate\Support\Facades\DB::table('post_views')->insert([
            ['post_id' => $busy->id, 'day' => now()->toDateString(), 'views' => 40, 'search' => 10, 'social' => 5, 'internal' => 0],
            ['post_id' => $busy->id, 'day' => now()->subDays(90)->toDateString(), 'views' => 100, 'search' => 0, 'social' => 0, 'internal' => 0],
            ['post_id' => $quiet->id, 'day' => now()->toDateString(), 'views' => 3, 'search' => 0, 'social' => 0, 'internal' => 0],
        ]);
        $reader = User::factory()->create();
        \Illuminate\Support\Facades\DB::table('saved_posts')->insert(['user_id' => $reader->id, 'post_id' => $busy->id, 'created_at' => now()]);
        \Illuminate\Support\Facades\DB::table('reading_history')->insert(['user_id' => $reader->id, 'post_id' => $busy->id, 'progress' => 100, 'read_at' => now()]);

        $row = \App\Filament\Resources\PieceStats\PieceStatResource::getEloquentQuery()->find($busy->id);
        $this->assertSame([40, 140, 7, 1, 1, 10, 5], [(int) $row->views_30, (int) $row->views_all, (int) $row->likes_count, (int) $row->saves_n, (int) $row->finished_n, (int) $row->from_search, (int) $row->from_social]);

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Resources\PieceStats\Pages\ListPieceStats::class)
            ->assertSee('৪৩ বার খোলা হয়েছে')->assertCanSeeTableRecords([$busy, $quiet], inOrder: true)->assertDontSee('খসড়া')
            ->sortTable('views_30', 'asc')->assertCanSeeTableRecords([$quiet, $busy], inOrder: true)
            ->sortTable('likes_count', 'desc')->assertCanSeeTableRecords([$busy, $quiet], inOrder: true);
    }
}
