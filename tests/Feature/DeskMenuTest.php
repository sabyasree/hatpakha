<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Support\DeskMenu;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D512: the desk's menu, as the owner approved it: seven groups, their order, the names in both languages. */
class DeskMenuTest extends TestCase
{
    use RefreshDatabase;

    /** group => [Bengali entry => English entry], in the order shown. The first key of each group is [bn group => en group]. */
    private const MENU = [
        ['আপনার সিদ্ধান্ত', 'Your decisions', [
            'লেখা' => 'Pieces', 'ধারাবাহিক' => 'Serials', 'মন্তব্য' => 'Comments', 'পাঠকের বার্তা' => "Readers' messages",
            'লেখকদের প্রশ্ন' => "Writers' questions", 'যাচাইকারীর মতামত' => "Reviewers' feedback", 'ছবি অনুমোদন' => 'Pictures to approve', 'আড্ডা' => 'Adda',
        ]],
        ['সংখ্যা ও প্রকাশ', 'Issues and publishing', [
            'প্রকাশের পরিকল্পনা' => 'Publishing planner', 'সংখ্যা' => 'Issues', 'সম্পাদকীয়' => 'Editorials', 'ই-বুক (মাসের পত্রিকা)' => 'Monthly e-book',
            'পাঠকের কলম' => "Readers' corner", 'সংকলন' => 'Collections', 'প্রতিযোগিতা' => 'Contests', 'সম্পাদকের টীকা' => "Editor's notes",
        ]],
        ['লেখক', 'Writers', [
            'লেখক' => 'Writers', 'লেখকদের আমন্ত্রণ' => 'Invitations to writers', 'পুরনো লেখকদের চিঠি' => 'Letters to past writers',
            'সম্মানিত লেখক' => 'Honoured writers', 'শংসাপত্র' => 'Certificates', 'লেখকের বই ও অন্যত্র লেখা' => "Writers' books and pieces elsewhere",
        ]],
        ['চিঠি ও প্রচার', 'Letters and promotion', [
            'পাঠকের চিঠি' => 'Newsletters', 'গ্রাহক তালিকা' => 'Subscribers', 'মার্কেটিং' => 'Marketing', 'ফোনে খবর' => 'Phone notifications',
            'পাঠানো চিঠি' => 'Sent letters', 'ই-মেলের নমুনা' => 'E-mail templates',
        ]],
        ['ছোটরা, শেখা ও খেলা', 'Children, learning and games', [
            'ছোটদের হাতপাখা' => 'Hatpakha for children', 'রং করার ছবি' => 'Coloring pages', 'ছাপার পাতার গ্রাহক' => 'Printables subscribers',
            'বাংলা শিখি: রেকর্ডিং' => 'Learn Bengali: recordings', 'বাংলা শিখি: লেখার ক্রম' => 'Learn Bengali: stroke order', 'জেনে রাখুন' => 'Good to know',
            'খেলা: কুইজ ও দল' => 'Games: quiz and teams', 'খেলার সেরা তালিকা' => 'Games leaderboard', 'শব্দের অভিযোগ' => 'Word reports',
        ]],
        ['রিপোর্ট ও খাতা', 'Reports and records', [
            'সাপ্তাহিক রিপোর্ট' => 'Weekly report', 'লেখার হিসাব' => 'Piece numbers', 'পাঠক কী বলছেন' => 'What readers tell us',
            'স্পনসর ও আয়' => 'Sponsors and income',
            'সাইটের ত্রুটি' => 'Site errors', 'কাজের খাতা' => 'Activity log',
        ]],
        ['সেটিং ও এআই', 'Settings and AI', [
            'নিজে থেকে চলা কাজ' => 'Jobs that run by themselves', 'এআই দল' => 'AI team', 'এআই দলের অফিস' => 'AI team office',
            'এআই সেটিং ও খরচ' => 'AI settings and cost', 'দুই এআই-এর তুলনা' => 'Compare two AIs', 'লেখার নির্দেশিকা' => 'Writing rules',
            'ব্যবহারকারী' => 'Users', 'বিভাগ' => 'Sections', 'সাইটের পাতা' => 'Site pages', 'পুরনো ঠিকানা' => 'Old addresses (redirects)',
        ]],
    ];

    /** @return array<int, array{0: ?string, 1: array<int, string>}> */
    private function menu(): array
    {
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        app()->forgetScopedInstances();   // the menu is built once per request: build it again for this language
        app()->forgetInstance(\Filament\Navigation\NavigationManager::class);

        return collect(Filament::getNavigation())
            ->map(fn ($group) => [$group->getLabel(), collect($group->getItems())->map(fn ($item) => $item->getLabel())->values()->all()])
            ->values()->all();
    }

    public function test_the_menu_is_the_approved_one_in_bengali_and_in_english(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        $bn = $this->menu();
        $this->assertSame([null, ['আজকের কাজ', 'ডেস্ক সহায়িকা']], $bn[0], 'the first screen and the guide stand above the groups');
        foreach (self::MENU as $i => [$group, , $items]) {
            $this->assertSame([$group, array_keys($items)], $bn[$i + 1]);
        }
        $this->assertCount(count(self::MENU) + 1, $bn);

        app()->setLocale('en');
        \App\Support\Bn::$latin = true;
        $en = $this->menu();
        \App\Support\Bn::$latin = false;
        $this->assertSame([null, ["Today's work", 'Desk guide']], $en[0]);
        foreach (self::MENU as $i => [, $group, $items]) {
            $this->assertSame([$group, array_values($items)], $en[$i + 1]);
        }
        foreach ($en as [, $items]) {
            foreach ($items as $label) {
                $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $label, 'a menu entry left in Bengali in the English desk');
            }
        }
    }

    public function test_three_groups_are_folded_and_every_group_is_registered(): void
    {
        $this->assertSame(array_column(self::MENU, 0), array_keys(DeskMenu::GROUPS));
        $this->assertSame(['ছোটরা, শেখা ও খেলা', 'রিপোর্ট ও খাতা', 'সেটিং ও এআই'], array_keys(array_filter(DeskMenu::GROUPS)));
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->menu();
        foreach (Filament::getNavigation() as $group) {
            if ($group->getLabel() !== null) {
                $this->assertSame(DeskMenu::GROUPS[$group->getLabel()], $group->isCollapsed(), $group->getLabel());
            }
        }
        // A folded group opens itself when the current page is in it (public/js/desk-menu.js).
        $this->assertStringContainsString('fi-sidebar-item.fi-active', file_get_contents(public_path('js/desk-menu.js')));
    }

    public function test_no_text_points_to_a_menu_name_that_is_gone(): void
    {
        $gone = ['প্রশাসন →', 'হিসাব ও খাতা', 'সাইটের স্বাস্থ্যে', 'চিঠির তালিকা', 'এআই সহকারী', "'এআই পরীক্ষা'"];
        $files = array_merge(
            glob(app_path('{Filament,Support,Ai,Models,Notifications,Http/Controllers}/{*,*/*,*/*/*,*/*/*/*}.php'), GLOB_BRACE),
            glob(resource_path('views/filament/{*,*/*}.blade.php'), GLOB_BRACE),
        );
        $found = [];
        foreach ($files as $f) {
            $text = file_get_contents($f);
            foreach ($gone as $old) {
                if (str_contains($text, $old)) {
                    $found[] = basename($f).': '.$old;
                }
            }
        }
        $this->assertSame([], $found);
    }
}
