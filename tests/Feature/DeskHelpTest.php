<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\DeskGuide;
use App\Filament\Support\DeskHelp;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** D512: the desk's guide names only what is really in the menu, in both languages, and shows an editor only what an editor can open. */
class DeskHelpTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0:string,1:?string,2:string}> the menu as this person sees it, in this language */
    private function menu(): array
    {
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        app()->forgetScopedInstances();
        app()->forgetInstance(\Filament\Navigation\NavigationManager::class);

        return DeskGuide::menu();
    }

    public function test_every_menu_path_the_guide_names_exists(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $admin = $this->menu();
        $rows = array_merge(DeskHelp::features(), DeskHelp::reports());
        $this->assertGreaterThan(40, count(DeskHelp::features()));
        $this->assertGreaterThan(12, count(DeskHelp::reports()));
        foreach ($rows as $row) {
            $this->assertArrayHasKey($row['menu'], $admin, 'the guide names a menu entry that is not in the menu: '.$row['menu']);
            $this->assertStringStartsWith('http', $admin[$row['menu']][2]);
            $this->assertContains($row['who'], ['admin', 'editor']);
            foreach (array_filter([$row['name'], $row['does'] ?? null, $row['when'] ?? null, $row['auto'] ?? null, $row['answers'] ?? null]) as $pair) {
                $this->assertCount(2, $pair);
                $this->assertMatchesRegularExpression('/[\x{0980}-\x{09FF}]/u', $pair[0], 'Bengali first: '.$pair[0]);
                $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $pair[1], 'English second: '.$pair[1]);
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|\.\.\./', $pair[0].$pair[1], 'no placeholders');
            }
            $this->assertArrayHasKey($row['job'] ?? 'editorial', DeskHelp::JOBS);
        }
        // every job has entries
        foreach (array_keys(DeskHelp::JOBS) as $job) {
            $this->assertNotEmpty(array_filter(DeskHelp::features(), fn ($f) => $f['job'] === $job));
        }

        // an editor: every line not marked "admin" is a page an editor can open
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $editor = $this->menu();
        foreach ($rows as $row) {
            if ($row['who'] === 'editor') {
                $this->assertArrayHasKey($row['menu'], $editor, 'marked for editors, but an editor cannot open it: '.$row['menu']);
            } else {
                $this->assertArrayNotHasKey($row['menu'], array_diff_key($editor, [DeskHelp::FIRST_SCREEN => 0]), 'marked admin only, but an editor has it in the menu: '.$row['menu']);
            }
        }
    }

    public function test_the_guide_page_shows_in_both_languages_and_hides_admin_lines_from_an_editor(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->menu();
        $page = Livewire::test(DeskGuide::class)->assertOk()
            ->assertSee('সম্পাদনার কাজ')->assertSee('প্রচার ও পাঠক বাড়ানো')->assertSee('প্রশাসন ও দেখভাল')
            ->assertSee('মনোনীত, বদল চাই, এবার নয়')->assertSee('স্পনসরের খাতা')->assertSee('২-ধাপ যাচাই নতুন করে চালু করান')->assertSee('এখনই ব্যাকআপ নিন')
            ->assertSee('না, শুধু আপনার হাতে।')->assertSeeHtml('data-guide-reports')->assertSee('সাপ্তাহিক রিপোর্ট (সপ্তাহ বা মাস)');
        $guide = $page->instance()->guide();
        $this->assertSame(['editorial', 'marketing', 'admin'], array_keys($guide['jobs']));
        foreach ($guide['jobs'] as $job) {
            foreach ($job['rows'] as $row) {
                $this->assertNotNull($row['where']['url'], 'an admin can open every place the guide names: '.$row['name']);
            }
        }
        $this->assertSame('রিপোর্ট ও খাতা', collect($guide['jobs']['marketing']['rows'])->firstWhere('name', 'স্পনসরের খাতা')['where']['group']);

        app()->setLocale('en');
        $this->menu();
        Livewire::test(DeskGuide::class)->assertOk()->assertSee('Editorial work')->assertSee('Approve, Request changes, Not this time')
            ->assertSee('The sponsor record')->assertSee('Reports and records')->assertSee('No, only by your hand.')->assertDontSee('সম্পাদনার কাজ');
        app()->setLocale('bn');

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->menu();
        Livewire::test(DeskGuide::class)->assertOk()->assertSee('মনোনীত, বদল চাই, এবার নয়')
            ->assertDontSee('স্পনসরের খাতা')->assertDontSee('২-ধাপ যাচাই নতুন করে চালু করান')->assertDontSee('শুধু অ্যাডমিন')->assertDontSee('কাজের খাতা');
        // not the desk: no page
        $this->actingAs(User::factory()->create(['role' => Role::Writer]));
        $this->assertFalse(DeskGuide::canAccess());
    }
}
