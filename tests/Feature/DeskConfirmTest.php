<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Issues\Pages\EditIssue;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** D512: what reaches people, or gives someone the desk, asks first: a role, the status drop-down of a piece and of an issue, the adda switches. */
class DeskConfirmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Filament::setCurrentPanel(Filament::getPanel('desk'));
    }

    /** The form's own save button (it lives in the form's footer). */
    private static function saveButton(): \Filament\Actions\Testing\TestAction
    {
        return \Filament\Actions\Testing\TestAction::make('save')->schemaComponent('form-actions', schema: 'content');
    }

    public function test_giving_someone_the_desk_asks_first_and_is_logged(): void
    {
        $person = User::factory()->create(['name' => 'রিনা সেন', 'role' => Role::Writer]);

        // Enter in a text box (a plain save) cannot give the desk
        Livewire::test(EditUser::class, ['record' => $person->id])
            ->fillForm(['role' => 'editor'])->call('save')->assertNotified('এখনও সংরক্ষণ হয়নি');
        $this->assertSame(Role::Writer, $person->fresh()->role);

        // the save button asks, and names the consequence
        $page = Livewire::test(EditUser::class, ['record' => $person->id])->fillForm(['role' => 'editor']);
        $this->assertTrue($page->instance()->givesDeskAccess());
        $question = (fn () => $this->saveQuestion())->call($page->instance());
        $this->assertStringContainsString('রিনা সেন', $question[0]);
        $this->assertStringContainsString('সম্পাদক', $question[0]);
        $this->assertStringContainsString('ডেস্ক খুলতে পারবেন', $question[1]);
        $page->mountAction(self::saveButton())->assertActionMounted(self::saveButton());
        $this->assertSame(Role::Writer, $person->fresh()->role, 'nothing changes until the answer');
        $page->callMountedAction()->assertHasNoFormErrors();
        $this->assertSame(Role::Editor, $person->fresh()->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.role_changed', 'subject_id' => $person->id]);

        // admin: the question says what an admin can do
        $page = Livewire::test(EditUser::class, ['record' => $person->id])->fillForm(['role' => 'admin']);
        $this->assertStringContainsString('অ্যাডমিন সবকিছু করতে পারেন', (fn () => $this->saveQuestion())->call($page->instance())[1]);

        // a role without the desk, or no change of role, saves as before
        $reader = User::factory()->create(['role' => Role::Reader]);
        Livewire::test(EditUser::class, ['record' => $reader->id])->fillForm(['role' => 'writer', 'name' => 'নতুন নাম'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(Role::Writer, $reader->fresh()->role);
        Livewire::test(EditUser::class, ['record' => $person->id])->fillForm(['name' => 'রিনা সেনগুপ্ত'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('রিনা সেনগুপ্ত', $person->fresh()->name);
    }

    public function test_an_admin_can_reset_two_step_sign_in_from_the_desk(): void
    {
        $editor = User::factory()->create(['role' => Role::Editor]);
        $editor->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP', 'app_authentication_recovery_codes' => ['x'], 'has_email_authentication' => true])->save();
        Livewire::test(EditUser::class, ['record' => $editor->id])
            ->assertActionVisible('reset2fa')
            ->assertActionExists('reset2fa', fn ($action) => $action->isConfirmationRequired())
            ->callAction('reset2fa')->assertNotified('২-ধাপ যাচাই মুছে দেওয়া হয়েছে');
        $editor->refresh();
        $this->assertNull($editor->app_authentication_secret);
        $this->assertNull($editor->app_authentication_recovery_codes);
        $this->assertFalse((bool) $editor->has_email_authentication);
        $this->assertNotNull($editor->password, 'the password is not touched');
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.2fa_reset', 'subject_id' => $editor->id]);
        // nothing to reset, or your own account: no button (your own is on the profile page)
        Livewire::test(EditUser::class, ['record' => $editor->id])->assertActionHidden('reset2fa');
        auth()->user()->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        Livewire::test(EditUser::class, ['record' => auth()->id()])->assertActionHidden('reset2fa');
        // …and it is the owner's button only
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(\App\Filament\Resources\Users\UserResource::canAccess());
    }

    public function test_publishing_a_piece_by_the_status_drop_down_asks_first(): void
    {
        $writer = User::factory()->create();
        $post = $this->makePost(['slug' => 'draft-q1', 'title' => 'অপেক্ষার লেখা', 'status' => 'pending', 'published_at' => null, 'submitted_at' => now()]);
        $post->forceFill(['submitted_by' => $writer->id])->save();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['status' => 'published'])->call('save')->assertNotified('এখনও সংরক্ষণ হয়নি');
        $this->assertSame('pending', $post->fresh()->status);

        $page = Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->fillForm(['status' => 'published']);
        $question = (fn () => $this->saveQuestion())->call($page->instance());
        $this->assertStringContainsString('অপেক্ষার লেখা', $question[0]);
        $this->assertStringContainsString('লেখক কোনো ই-মেল পান না', $question[1]);
        $this->assertStringContainsString('মনোনীত', $question[1]);
        $page->mountAction(self::saveButton())->callMountedAction()->assertHasNoFormErrors();
        $this->assertSame('published', $post->fresh()->status);

        // taking it away from readers asks too
        $page = Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->fillForm(['status' => 'draft']);
        $page->call('save')->assertNotified('এখনও সংরক্ষণ হয়নি');
        $this->assertSame('published', $post->fresh()->status);
        $this->assertStringContainsString('সাইটে আর দেখা যাবে না', (fn () => $this->saveQuestion())->call($page->instance())[1]);
        $page->mountAction(self::saveButton())->callMountedAction();
        $this->assertSame('draft', $post->fresh()->status);

        // an ordinary edit saves without a question
        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->fillForm(['title' => 'অপেক্ষার লেখা, নতুন নাম'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('অপেক্ষার লেখা, নতুন নাম', $post->fresh()->title);
        // the desk's own piece: no word about a writer
        $own = $this->makePost(['slug' => 'nijer-lekha', 'title' => 'ডেস্কের লেখা', 'status' => 'draft', 'published_at' => null]);
        $page = Livewire::test(EditPost::class, ['record' => $own->getRouteKey()])->fillForm(['status' => 'published']);
        $this->assertStringContainsString('এই পথে কাউকে ই-মেল যায় না', (fn () => $this->saveQuestion())->call($page->instance())[1]);
    }

    public function test_publishing_an_issue_by_the_status_drop_down_asks_first(): void
    {
        $issue = Issue::create(['slug' => '2027-01', 'title' => 'মাঘ সংখ্যা', 'kind' => 'monthly', 'status' => 'planning', 'theme_key' => array_key_first(\App\Filament\Resources\Issues\Schemas\IssueForm::THEMES)]);
        Livewire::test(EditIssue::class, ['record' => $issue->getRouteKey()])
            ->fillForm(['status' => 'published'])->call('save')->assertNotified('এখনও সংরক্ষণ হয়নি');
        $this->assertSame('planning', $issue->fresh()->status);

        $page = Livewire::test(EditIssue::class, ['record' => $issue->getRouteKey()])->fillForm(['status' => 'published']);
        $question = (fn () => $this->saveQuestion())->call($page->instance());
        $this->assertStringContainsString('মাঘ সংখ্যা', $question[0]);
        $this->assertStringContainsString('সংখ্যা প্রকাশ করুন', $question[1]);
        $page->mountAction(self::saveButton())->callMountedAction();
        $this->assertSame('published', $issue->fresh()->status);

        Livewire::test(EditIssue::class, ['record' => $issue->getRouteKey()])->fillForm(['title' => 'মাঘ সংখ্যা ১৪৩৩'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('মাঘ সংখ্যা ১৪৩৩', $issue->fresh()->title);
    }

    public function test_the_adda_switches_and_the_pinned_talk_ask_first(): void
    {
        $view = file_get_contents(resource_path('views/filament/pages/writers-room.blade.php'));
        foreach (['toggleJob(', 'toggleAuto', 'openHour'] as $call) {
            $this->assertMatchesRegularExpression('/wire:click="'.preg_quote($call, '/').'[^"]*"\s+wire:confirm=/u', $view, $call.' asks first');
        }
        Livewire::test(\App\Filament\Pages\WritersRoomDesk::class)->assertOk()
            ->assertSeeHtml('wire:confirm="এই কাজটি নিজে থেকে হওয়া বন্ধ করবেন?"')
            ->assertSeeHtml('খোলা আড্ডার একদম উপরে এক সপ্তাহ থাকবে');
    }
}
