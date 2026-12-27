<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Ai\EditorialWriter;
use App\Ai\IssuePlanner;
use App\Enums\Role;
use App\Filament\Resources\Issues\Pages\EditIssue;
use App\Models\Author;
use App\Models\Issue;
use App\Models\Post;
use App\Models\PostVersion;
use App\Models\Section;
use App\Models\User;
use App\Support\Doors;
use App\Support\HouseAd;
use App\Support\IssueBook;
use App\Support\IssueCover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * D523: the owner's five points about issues (2026-12-27). 1: everything drawn from an issue's pieces follows the
 * pieces it holds now. 2: a new editorial draft from the new selection, on the owner's click. 3: the search in
 * "লেখা বদলান" covers every piece that is in no issue. 4: one house page in every issue. 5: the logo with ™ on the
 * cover of every issue that was not yet out.
 */
class IssueChangesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-27 10:00:00');
        $this->owner = User::factory()->create(['role' => Role::Admin, 'name' => 'সম্পাদক']);
        Section::firstOrCreate(['slug' => 'editorial'], ['name_bn' => 'সম্পাদকীয়', 'format' => 'prose']);
    }

    protected function tearDown(): void
    {
        Claude::$fake = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function piece(string $slug, string $title, string $writer, array $more = [], bool $desk = false): Post
    {
        $author = Author::firstOrCreate(['slug' => 'w-'.md5($writer)], ['display_name' => $writer, 'is_desk' => $desk]);

        return $this->makePost(['slug' => $slug, 'title' => $title, 'published_at' => '2026-12-20 03:30:00'] + $more, $author);
    }

    /** A proposal for January with two pieces, and a third real piece and a desk piece outside it. @return array{0:Issue,1:Post,2:Post,3:Post,4:Post} */
    private function proposal(): array
    {
        $a = $this->piece('rod', 'শীতের রোদ', 'অমল সেন');
        $b = $this->piece('mela', 'মাঘের মেলা', 'বীণা রায়');
        $c = $this->piece('chithi', 'পুরোনো চিঠি', 'চন্দন দাস');
        $d = $this->piece('dinponji', 'সাহিত্য-দিনপঞ্জি', 'হাতপাখা ডেস্ক', [], true);
        $issue = Issue::create(['slug' => '2027-01', 'title' => 'মাঘ সংখ্যা ১৪৩৩', 'status' => 'proposed', 'published_at' => '2027-01-01 03:30:00',
            'ai_plan' => ['post_ids' => [$a->id, $b->id], 'first_ids' => [$a->id, $b->id], 'reason' => 'শীতের লেখা', 'cover_lines' => ['এআই-এর পুরোনো লাইন']]]);

        return [$issue, $a, $b, $c, $d];
    }

    private function panel(Issue $issue): string
    {
        return view('filament.issue-plan', ['issue' => $issue->fresh()])->render();
    }

    private function deskCover(Issue $issue): string
    {
        return view('filament.issue-cover', ['issue' => $issue->fresh()])->render();
    }

    public function test_after_a_swap_the_cover_the_plan_panel_the_preview_and_the_print_show_the_pieces_of_now(): void
    {
        [$issue, $a, $b, $c] = $this->proposal();
        $this->assertSame('শীতের রোদ', IssueCover::of($issue, true)['lines'][0]['t'] ?? null);
        $this->assertStringContainsString('শীতের রোদ', $this->deskCover($issue));
        $this->assertStringNotContainsString('এআই-এর পুরোনো লাইন', $this->panel($issue), 'the AI\'s proposal-time cover text is not shown as the cover');

        IssuePlanner::swap($issue, [$a->id], [$c->id], $this->owner);

        $lines = collect(IssueCover::of($issue->fresh(), true)['lines'])->pluck('t')->all();
        $this->assertSame(['মাঘের মেলা', 'পুরোনো চিঠি'], $lines);
        $cover = $this->deskCover($issue);
        $this->assertStringContainsString('পুরোনো চিঠি', $cover);
        $this->assertStringNotContainsString('শীতের রোদ', $cover);
        $panel = $this->panel($issue);
        $this->assertStringContainsString('data-issue-changes', $panel);
        $this->assertMatchesRegularExpression('/data-issue-now.*মাঘের মেলা.*পুরোনো চিঠি/su', $panel);
        // the preview magazine and the printer's pages
        $this->actingAs($this->owner);
        $this->get('/issue-preview/'.$issue->id.'/')->assertOk()->assertSee('পুরোনো চিঠি')->assertDontSee('শীতের রোদ');
        $this->get('/issue-print/'.$issue->id.'/')->assertOk()->assertSee('পুরোনো চিঠি')->assertDontSee('শীতের রোদ');
    }

    public function test_approving_with_a_piece_unticked_and_moving_a_piece_from_its_own_page_both_reach_the_cover(): void
    {
        [$issue, $a, $b, $c] = $this->proposal();
        IssuePlanner::approve($issue, $this->owner, Carbon::parse('2027-01-01 03:30:00'), [$b->id]);
        $issue = $issue->fresh();
        $this->assertSame([$b->id], array_map('intval', $issue->ai_plan['post_ids']), 'the unticked piece left the stored list too');
        $this->assertNull($a->fresh()->issue_id);
        $this->assertSame(['মাঘের মেলা'], collect(IssueCover::of($issue, true)['lines'])->pluck('t')->all());
        $this->assertStringNotContainsString('শীতের রোদ', $this->deskCover($issue));

        // the piece's own page: its "সংখ্যা" is set to this issue, and another piece is taken away the same way
        $c->forceFill(['issue_id' => $issue->id])->save();
        $b->forceFill(['issue_id' => null])->save();
        $this->assertSame(['পুরোনো চিঠি'], collect(IssueCover::of($issue->fresh(), true)['lines'])->pluck('t')->all());
        $panel = $this->panel($issue);
        $this->assertMatchesRegularExpression('/data-issue-now.*পুরোনো চিঠি/su', $panel);
        $this->assertSame([$c->id], IssuePlanner::chosen($issue->fresh())->pluck('id')->all());
        $this->actingAs($this->owner)->get('/issue-print/'.$issue->id.'/')->assertOk()->assertSee('পুরোনো চিঠি')->assertDontSee('মাঘের মেলা');
        // the e-book's cover is drawn from the same list
        $path = IssueBook::epub($issue->fresh());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $all = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (preg_match('/\.(svg|xhtml)$/', (string) $zip->getNameIndex($i))) {
                $all .= $zip->getFromIndex($i);
            }
        }
        $zip->close();
        @unlink($path);
        $this->assertStringContainsString('পুরোনো চিঠি', $all);
        $this->assertStringNotContainsString('মাঘের মেলা', $all);
    }

    public function test_the_search_finds_every_piece_that_is_in_no_issue_and_never_one_of_another_issue(): void
    {
        [$issue, $a, $b, $c, $d] = $this->proposal();
        $other = Issue::create(['slug' => '2026-12', 'title' => 'পৌষ সংখ্যা', 'status' => 'published', 'published_at' => '2026-12-01 03:30:00']);
        $taken = $this->piece('janla', 'জানলার ধারে', 'অমল সেন', ['issue_id' => $other->id]);
        $later = $this->piece('agami', 'আগামী সপ্তাহের গল্প', 'চন্দন দাস', ['status' => 'scheduled', 'published_at' => '2027-01-02 03:30:00']);
        $draft = $this->piece('khosra', 'এখনও খসড়া লেখা', 'চন্দন দাস', ['status' => 'draft', 'published_at' => null]);
        $no = $this->piece('batil', 'বাতিল লেখা', 'চন্দন দাস', ['status' => 'rejected']);

        $find = fn (string $typed) => IssuePlanner::search($issue->fresh(), $typed)->pluck('id')->all();
        $this->assertSame([$d->id], $find('দিনপঞ্জি'), 'a desk piece is found');
        $this->assertStringContainsString('ডেস্কের লেখা', IssuePlanner::label($d, $issue));
        $this->assertEqualsCanonicalizing([$c->id, $later->id], $find('চন্দন দাস'), 'by the writer\'s name: live and scheduled, not a draft or a rejected piece');
        $this->assertSame([], $find('জানলার'), 'a piece that sits in another issue is not offered');
        $this->assertSame([], $find('শীতের রোদ'), 'nor one this issue already holds');
        $this->assertNotContains($d->id, IssuePlanner::candidates($issue)->pluck('id')->all(), 'the AI\'s own list still has real writers only (D402)');

        // a piece of another issue cannot be added, even when its id is sent by hand
        IssuePlanner::swap($issue, [], [$taken->id, $draft->id, $no->id, $d->id, $later->id], $this->owner);
        $issue = $issue->fresh();
        $this->assertSame([$a->id, $b->id, $d->id, $later->id], array_map('intval', $issue->ai_plan['post_ids']));
        $this->assertSame($other->id, $taken->fresh()->issue_id, 'the other issue keeps its piece');

        // an approved issue from December on shows real writers only, except a desk piece the owner chose by hand
        IssuePlanner::approve($issue, $this->owner, Carbon::parse('2026-12-26 03:30:00'));
        $this->assertContains($d->id, IssueBook::pieces($issue->fresh())->pluck('id')->all());
        $this->assertNotContains('হাতপাখা ডেস্ক', collect(IssueCover::of($issue->fresh())['lines'])->pluck('by')->all(), 'the desk is not named on the cover');
    }

    public function test_the_swap_dialog_opens_searches_and_changes_the_issue(): void
    {
        [$issue, $a, $b, $c, $d] = $this->proposal();
        // an awkward piece in the list must not stop the dialog (D191): no writer, no section, a very long title
        $odd = Post::create(['slug' => 'odd', 'title' => str_repeat('দীর্ঘ ', 60), 'body_html' => '', 'format' => 'prose', 'status' => 'published', 'published_at' => '2026-12-21 03:30:00']);
        $plan = $issue->ai_plan;
        $plan['post_ids'][] = $odd->id;
        $issue->forceFill(['ai_plan' => $plan])->save();
        $this->actingAs($this->owner);
        $page = Livewire::test(EditIssue::class, ['record' => $issue->id])->assertOk()->assertActionVisible('swapPieces')->assertActionVisible('newEditorial');
        $page->mountAction('swapPieces')->assertOk()->assertSee('শীতের রোদ');
        Livewire::test(EditIssue::class, ['record' => $issue->id])->callAction('swapPieces', ['remove' => [$a->id], 'add' => [$d->id]])->assertHasNoActionErrors()->assertNotified();
        $this->assertSame([$b->id, $odd->id, $d->id], array_map('intval', $issue->fresh()->ai_plan['post_ids']));
        $this->assertNotSame([], EditIssue::swapNotes($issue, [$d->id]), 'a desk piece is named before the click');
        $this->assertSame([], EditIssue::swapNotes($issue, [$c->id]));

        // an editor who is not the admin does not get either button
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(EditIssue::class, ['record' => $issue->id])->assertActionHidden('swapPieces')->assertActionHidden('newEditorial');
    }

    public function test_a_new_editorial_draft_is_written_from_the_pieces_of_now_and_never_goes_out_by_itself(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'test-key']);
        [$issue, $a, $b, $c] = $this->proposal();
        $seen = [];
        Claude::$fake = function (string $purpose, string $user) use (&$seen) {
            $seen[] = [$purpose, $user];

            return ['title' => 'খসড়া '.count($seen), 'paragraphs' => ['অনুচ্ছেদ '.count($seen)]];
        };

        // no editorial yet: the draft becomes the issue's editorial
        [$first, $how] = EditorialWriter::redraft($issue, $this->owner, null);
        $this->assertSame('new', $how);
        $this->assertSame('draft', $first->status);
        $this->assertSame($first->id, $issue->fresh()->editorial_post_id);
        $this->assertSame('editorial_draft', $seen[0][0]);
        $this->assertStringContainsString('শীতের রোদ', $seen[0][1]);

        // pieces change; a draft is replaced and its earlier text is kept in the piece's history
        IssuePlanner::swap($issue->fresh(), [$a->id], [$c->id], $this->owner);
        $first->forceFill(['body_html' => '<p>আমার নিজের হাতে লেখা অংশ</p>'])->save();
        [$second, $how] = EditorialWriter::redraft($issue->fresh(), $this->owner, 'চিঠির কথা বলুন');
        $this->assertSame('replaced', $how);
        $this->assertSame($first->id, $second->id);
        $this->assertSame('draft', $second->fresh()->status);
        $this->assertStringContainsString('পুরোনো চিঠি', $seen[1][1]);
        $this->assertStringNotContainsString('শীতের রোদ', $seen[1][1], 'a piece taken out is not given to the editorial');
        $this->assertStringContainsString('চিঠির কথা বলুন', $seen[1][1]);
        $kept = PostVersion::where('post_id', $first->id)->where('kind', 'before_redraft')->first();
        $this->assertNotNull($kept, 'the earlier text can be brought back');
        $this->assertStringContainsString('আমার নিজের হাতে লেখা অংশ', json_encode($kept->getAttributes(), JSON_UNESCAPED_UNICODE));

        // an editorial that is out is never touched: the new draft is a separate piece the issue is not tied to
        $second->forceFill(['status' => 'published', 'published_at' => '2026-12-26 03:30:00', 'body_html' => '<p>প্রকাশিত সম্পাদকীয়</p>'])->save();
        [$third, $how] = EditorialWriter::redraft($issue->fresh(), $this->owner, null);
        $this->assertSame('separate', $how);
        $this->assertNotSame($second->id, $third->id);
        $this->assertSame('draft', $third->status);
        $this->assertSame($second->id, $issue->fresh()->editorial_post_id);
        $this->assertSame('published', $second->fresh()->status);
        $this->assertStringContainsString('প্রকাশিত সম্পাদকীয়', $second->fresh()->body_html);
        $this->assertStringContainsString('হাত পড়বে না', EditIssue::editorialPlan($issue->fresh()));

        // one waiting for its day is not touched either
        $second->forceFill(['status' => 'scheduled', 'published_at' => '2027-01-01 03:30:00'])->save();
        [, $how] = EditorialWriter::redraft($issue->fresh(), $this->owner, null);
        $this->assertSame('separate', $how);
        $this->assertSame('scheduled', $second->fresh()->status);
        $this->assertSame(0, Post::where('section_id', Section::where('slug', 'editorial')->value('id'))->where('status', 'published')->count(), 'nothing was published by the drafts');
    }

    public function test_the_new_editorial_button_says_what_it_will_do_and_takes_nothing_when_the_ai_is_off(): void
    {
        [$issue] = $this->proposal();
        $this->assertStringContainsString('এখনও কোনো সম্পাদকীয় নেই', EditIssue::editorialPlan($issue));
        $draft = $this->piece('ed', 'মাঘের প্রথম সকাল', 'সম্পাদক', ['status' => 'draft', 'published_at' => null, 'section_id' => Section::where('slug', 'editorial')->value('id')]);
        $issue->forceFill(['editorial_post_id' => $draft->id])->save();
        $this->assertStringContainsString('বদলের ইতিহাস', EditIssue::editorialPlan($issue->fresh()));

        config(['ai.enabled' => false]);
        Claude::$fake = fn () => $this->fail('the AI must not be asked when it is off');
        $this->actingAs($this->owner);
        Livewire::test(EditIssue::class, ['record' => $issue->id])->mountAction('newEditorial')->assertOk()->callMountedAction()->assertNotified();
        $this->assertSame('মাঘের প্রথম সকাল', $draft->fresh()->title);
        $this->assertSame(0, PostVersion::where('post_id', $draft->id)->count());
    }

    public function test_every_issue_carries_one_house_page_with_the_six_doors_and_real_numbers(): void
    {
        [$issue, $a, $b] = $this->proposal();
        IssuePlanner::approve($issue, $this->owner, Carbon::parse('2026-12-26 03:30:00'));
        $issue = $issue->fresh();
        $ed = $this->piece('ed', 'সম্পাদকীয়', 'সম্পাদক', ['issue_id' => $issue->id, 'section_id' => Section::where('slug', 'editorial')->value('id')]);
        $issue->forceFill(['editorial_post_id' => $ed->id])->save();
        $ad = HouseAd::data();
        $doors = Doors::list('bn');
        $this->assertCount(6, $ad['doors']);
        $this->assertSame(array_column($doors, 'name'), array_column($ad['doors'], 'name'), 'the doors carry the menu\'s own names');
        foreach ($ad['doors'] as $door) {
            $this->assertStringStartsWith('hatpakha.com', $door['addr']);
            $this->assertStringEndsWith('/', $door['url'], 'real addresses with the trailing slash');
        }
        $pieces = IssueCover::bn((string) Post::published()->count());
        $this->assertContains([$pieces, 'টি লেখা'], $ad['facts'], 'the number is counted, not written');
        $games = count(\App\Support\Arcade::ready());
        if ($games > 0) {
            $this->assertContains([IssueCover::bn((string) $games), 'টি খেলা'], $ad['facts']);
        }
        $this->assertNotContains('জন লেখক', array_column($ad['facts'], 1), 'a number that is zero is left out');

        $page = $this->get('/sonkha/'.$issue->slug.'/')->assertOk()->assertSee(HouseAd::TITLE)->assertSee('data-house="page"', false);
        $this->assertSame(1, substr_count($page->getContent(), 'data-house='), 'one house page, not two');
        foreach ($doors as $door) {
            $page->assertSee($door['name'])->assertSee('href="'.$door['url'].'"', false);
        }
        $mag = $this->get('/sonkha/'.$issue->slug.'/boi/')->assertOk()->assertSee('data-kind="house"', false)->assertSee(HouseAd::TITLE);
        $this->assertSame(1, substr_count($mag->getContent(), 'data-kind="house"'));
        $this->assertLessThan(strpos($mag->getContent(), 'data-kind="back"'), strpos($mag->getContent(), 'data-kind="house"'), 'after the pieces, before the back cover');

        $print = $this->actingAs($this->owner)->get('/issue-print/'.$issue->id.'/')->assertOk()->assertSee('data-anchor="house"', false)
            ->assertSee('hatpakha.com/hatpakhay-ki-ache')->assertSee('data-pn="house"', false)->getContent();
        $this->assertSame(1, substr_count($print, 'data-anchor="house"'), 'exactly one page in print');
        $this->assertMatchesRegularExpression('/data-unit="page"[^>]*data-anchor="house"/', $print, 'a fixed page of its own, not flowing text');
        $list = IssueBook::pieces($issue);
        $this->assertSame(1, IssueBook::HOUSE_PAGES);
        $this->assertSame(IssueBook::printPages(collect()) , IssueBook::printPages(collect(), 0));
        $this->assertGreaterThanOrEqual(IssueBook::HOUSE_PAGES + 1, IssueBook::printPages($list), 'the page is counted in the estimate');

        $path = IssueBook::epub($issue);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $house = $zip->getFromName('OEBPS/house.xhtml');
        $opf = $zip->getFromName('OEBPS/content.opf');
        $zip->close();
        @unlink($path);
        $this->assertNotFalse($house, 'the e-book has the page');
        $this->assertNotFalse(simplexml_load_string($house), 'well-formed XHTML');
        $this->assertStringContainsString(HouseAd::TITLE, $house);
        $this->assertStringContainsString('house.xhtml', $opf);
    }

    public function test_the_logo_is_on_covers_of_issues_not_yet_out_and_published_covers_stay_as_they_were(): void
    {
        $old = Issue::create(['slug' => '2026-11', 'title' => 'হেমন্ত সংখ্যা', 'status' => 'published', 'published_at' => '2026-11-01 03:30:00']);
        $ahead = Issue::create(['slug' => '2027-02', 'title' => 'ফাল্গুন সংখ্যা', 'status' => 'published', 'published_at' => '2027-02-01 03:30:00']);   // approved, its day not come
        $planning = Issue::create(['slug' => '2027-01', 'title' => 'মাঘ সংখ্যা', 'status' => 'planning', 'published_at' => '2027-01-01 03:30:00']);
        $proposed = Issue::create(['slug' => '2027-03', 'title' => 'চৈত্র সংখ্যা', 'status' => 'proposed']);
        // what the release does once to the issues that exist
        $migration = require database_path('migrations/2026_12_27_000100_issue_cover_logo.php');
        $this->assertSame(1, $migration->keepPublishedCovers());

        $draw = fn (Issue $i, string $style = 'fan') => view('partials.issue-cover', ['c' => IssueCover::of($i->fresh()->forceFill(['cover_style' => $style]))])->render();
        foreach (array_keys(IssueCover::STYLES) as $style) {
            $this->assertStringNotContainsString(IssueCover::LOGO, $draw($old, $style), "published cover, {$style}: no logo");
            $this->assertStringNotContainsString('has-logo', $draw($old, $style));
            foreach ([$ahead, $planning, $proposed] as $i) {
                $html = $draw($i, $style);
                $this->assertStringContainsString(IssueCover::LOGO, $html, "{$i->slug}, {$style}: the logo");
                $this->assertMatchesRegularExpression('/class="tm"[^>]*>™</u', $html, 'with the ™ mark');
                $this->assertStringNotContainsString('আবেদন', $html, 'no application number');
            }
        }
        $this->assertFalse(IssueCover::hasLogo($old->fresh()));

        // published later, the planning issue keeps its logo; the old one never gains it, whatever is saved on it
        $planning->forceFill(['status' => 'published', 'published_at' => '2026-12-27 09:00:00'])->save();
        $old->forceFill(['title' => 'হেমন্ত সংখ্যা ১৪৩৩'])->save();
        $this->assertTrue(IssueCover::hasLogo($planning->fresh()));
        $this->assertFalse(IssueCover::hasLogo($old->fresh()));
        $this->assertTrue(IssueCover::hasLogo(Issue::create(['slug' => '2027-04', 'title' => 'নববর্ষ', 'status' => 'planning'])->fresh()), 'a new issue has it from the start');
        $this->get('/sonkha/2026-11/')->assertOk()->assertDontSee('has-logo', false);
        $this->get('/sonkha/2027-01/')->assertOk()->assertSee('has-logo', false);
        $this->get('/sonkha/')->assertOk()->assertSee('has-logo', false);

        // the e-book's cover follows the same rule
        $svg = function (Issue $i) {
            $path = IssueBook::epub($i->fresh());
            $zip = new \ZipArchive();
            $zip->open($path);
            $out = '';
            for ($n = 0; $n < $zip->numFiles; $n++) {
                $out .= $zip->getNameIndex($n)."\n".(str_ends_with((string) $zip->getNameIndex($n), '.svg') ? $zip->getFromIndex($n) : '');
            }
            $zip->close();
            @unlink($path);

            return $out;
        };
        $this->makePost(['slug' => 'o1', 'issue_id' => $old->id, 'published_at' => '2026-10-20 03:30:00']);
        $this->makePost(['slug' => 'p1', 'issue_id' => $planning->id, 'published_at' => '2026-12-20 03:30:00']);
        $this->assertStringNotContainsString('logo-wordmark', $svg($old));
        $this->assertStringContainsString('logo-wordmark', $svg($planning));
    }
}
