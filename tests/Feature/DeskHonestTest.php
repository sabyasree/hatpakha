<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\TeamRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** D512: the desk says what is true: "save" is save, "not this time" is never "cancel", no success while the AI is off, no dead ends. */
class DeskHonestTest extends TestCase
{
    use RefreshDatabase;

    private function desk(Role $role = Role::Admin): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('desk'));

        return $user;
    }

    private function aiOn(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'test-key']);
    }

    public function test_the_save_button_says_save_and_stays_in_view_on_a_piece(): void
    {
        $this->assertSame('সংরক্ষণ', trans('filament-panels::resources/pages/edit-record.form.actions.save.label', [], 'bn'));
        $this->assertSame('বাতিল', trans('filament-panels::resources/pages/edit-record.form.actions.cancel.label', [], 'bn'), 'the form\'s leave button keeps its word');
        $this->desk();
        $post = $this->makePost(['slug' => 'lomba-lekha', 'title' => 'লম্বা লেখা']);
        $page = Livewire::test(\App\Filament\Resources\Posts\Pages\EditPost::class, ['record' => $post->getRouteKey()])->assertOk()->assertSee('সংরক্ষণ');
        $this->assertTrue($page->instance()->areFormActionsSticky());
        $this->assertFalse((new \App\Filament\Resources\Authors\Pages\EditAuthor)->areFormActionsSticky(), 'only the long piece form');
    }

    public function test_declining_a_piece_is_named_not_this_time_everywhere(): void
    {
        $this->desk();
        $writer = User::factory()->create();
        $post = $this->makePost(['slug' => 'draft-x1', 'title' => 'অপেক্ষার গল্প', 'status' => 'pending', 'published_at' => null, 'submitted_at' => now()]);
        $post->forceFill(['submitted_by' => $writer->id])->save();
        Livewire::test(\App\Filament\Resources\Posts\Pages\EditPost::class, ['record' => $post->getRouteKey()])
            ->assertActionHasLabel('reject', 'এবার নয়');
        $labels = collect(\App\Filament\Resources\Posts\Tables\PostsTable::reviewActions())->mapWithKeys(fn ($a) => [$a->getName() => $a->getLabel()]);
        $this->assertSame('এবার নয়', $labels['reject']);
        $this->assertNotContains('বাতিল', $labels->all(), 'বাতিল is the form\'s leave button, never a decision on a piece');
    }

    public function test_asking_for_changes_with_no_ai_letter_says_so_in_bengali(): void
    {
        $this->desk();
        $writer = User::factory()->create();
        $post = $this->makePost(['slug' => 'draft-x2', 'title' => 'রিপোর্ট ছাড়া লেখা', 'status' => 'pending', 'published_at' => null, 'submitted_at' => now()]);
        $post->forceFill(['submitted_by' => $writer->id])->save();
        $page = Livewire::test(\App\Filament\Resources\Posts\Pages\EditPost::class, ['record' => $post->getRouteKey()])
            ->mountAction('requestChanges')->assertActionMounted('requestChanges')
            ->callMountedAction()
            ->assertHasActionErrors(['note']);
        // the desk's own sentence, not the browser's English bubble: the box carries no HTML "required"
        $this->assertSame(['লেখককে কী বদলাতে হবে, এখানে লিখুন; বার্তা ছাড়া পাঠানো যায় না।'], $page->errors()->get('mountedActions.0.data.note'));
        $code = file_get_contents(app_path('Filament/Resources/Posts/Tables/PostsTable.php'));
        $this->assertStringNotContainsString("Textarea::make('note')->label(__('লেখককে বার্তা'))->required()", $code);
        $this->assertStringContainsString('এই লেখার জন্য এআই-এর চিঠি নেই', $code);
        $this->assertSame('pending', $post->fresh()->status);
    }

    public function test_a_button_for_the_ai_team_does_not_claim_success_while_the_ai_is_off(): void
    {
        $this->desk();
        config(['ai.enabled' => false]);
        Livewire::test(\App\Filament\Pages\KidsCorner::class)
            ->callAction('pics')->assertNotified('এখন হলো না')
            ->callAction('voice')->assertNotified('এখন হলো না')
            ->callAction('teach')->callAction('read')
            ->call('makeSamples')->call('revoice');
        Livewire::test(\App\Filament\Pages\RelaunchLetters::class)->call('screenNow')->assertNotified('এখন হলো না');
        Livewire::test(\App\Filament\Pages\AiTeam::class)->call('findTrends')->assertNotified('এখন হলো না');
        $this->assertSame(0, TeamRequest::count(), 'nothing was put on the team\'s list');
        $this->assertSame('এআই বন্ধ আছে।', \App\Filament\Support\AiOff::say(\App\Ai\Claude::blocked()));
        $this->assertStringNotContainsString('AI is switched off', \App\Filament\Support\AiOff::why('designer', 'alphabet'));

        $this->aiOn();
        $this->assertNull(\App\Ai\Claude::blocked());
        Livewire::test(\App\Filament\Pages\KidsCorner::class)->callAction('pics')->assertNotified('এআই দল কাজটি নিয়েছে');
        $this->assertSame(1, TeamRequest::count());
    }

    public function test_an_editor_meets_no_dead_end(): void
    {
        $this->desk(Role::Editor);
        \App\Models\Newsletter::create(['subject' => 'শনিবারের চিঠি', 'intro' => 'ভূমিকা', 'items' => [], 'status' => 'draft', 'audience' => 'readers']);
        Livewire::test(\App\Filament\Pages\Marketing::class)->assertOk()
            ->assertDontSee('/desk/newsletters', false)->assertDontSee('সাপ্তাহিক চিঠি (নিউজলেটার)');
        // a serial proposal with no first episode opens the owner's ধারাবাহিক page: not shown to an editor
        \App\Models\Serial::create(['title' => 'কুয়াশার শহর', 'slug' => 'kuyashar-shohor', 'status' => 'proposed']);
        Livewire::test(\App\Filament\Pages\Dashboard::class)->assertOk()->assertDontSee('কুয়াশার শহর');

        // a refused page is a friendly one, with a way back
        $this->get('/desk/serials')->assertForbidden()
            ->assertSee('এই পাতাটি আপনার জন্য খোলা নেই')->assertSee('আজকের কাজে ফিরুন')->assertSee(url('/desk'), false)
            ->assertDontSee('Forbidden');
        // …and what each role may open has not changed
        $this->assertFalse(\App\Filament\Resources\Serials\SerialResource::canAccess());
        $this->assertFalse(\App\Filament\Resources\Newsletters\NewsletterResource::canAccess());
        $this->assertTrue(\App\Filament\Pages\Marketing::canAccess());
        $this->assertTrue(\App\Filament\Resources\Pages\PageResource::canAccess());

        $this->desk(Role::Admin);
        Livewire::test(\App\Filament\Pages\Marketing::class)->assertSee('সাপ্তাহিক চিঠি (নিউজলেটার)');
        Livewire::test(\App\Filament\Pages\Dashboard::class)->assertSee('কুয়াশার শহর');
        $this->get('/desk/serials')->assertOk();
    }

    public function test_a_refused_page_outside_the_desk_is_as_before(): void
    {
        $response = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            ->render(\Illuminate\Http\Request::create('/account/'), new \Symfony\Component\HttpKernel\Exception\HttpException(403));
        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringNotContainsString('আজকের কাজে ফিরুন', (string) $response->getContent());
    }

    public function test_a_one_click_action_says_what_it_did_and_the_menu_number_follows(): void
    {
        $this->desk();
        $post = $this->makePost(['slug' => 'montobbo', 'title' => 'মন্তব্যের লেখা']);
        $c = \App\Models\Comment::create(['post_id' => $post->id, 'author_name' => 'পাঠক', 'body' => 'ভালো লাগল', 'status' => 'pending']);
        $spam = \App\Models\Comment::create(['post_id' => $post->id, 'author_name' => 'অচেনা', 'body' => 'কিনুন কিনুন', 'status' => 'pending']);
        $this->assertSame('২', \App\Filament\Resources\Comments\CommentResource::getNavigationBadge());
        Livewire::test(\App\Filament\Resources\Comments\Pages\ListComments::class)
            ->callTableAction('approve', $c)->assertNotified('মন্তব্যটি প্রকাশিত হল')->assertDispatched('refresh-sidebar')
            ->callTableAction('spam', $spam)->assertNotified('মন্তব্যটি স্প্যামে রাখা হল');
        $this->assertSame('approved', $c->fresh()->status);
        $this->assertNull(\App\Filament\Resources\Comments\CommentResource::getNavigationBadge());

        $m = \App\Models\ContactMessage::create(['kind' => 'contact', 'name' => 'রমা', 'email' => 'roma@example.test', 'topic' => 'general', 'body' => 'একটি প্রশ্ন', 'status' => 'new']);
        Livewire::test(\App\Filament\Resources\ContactMessages\Pages\ListContactMessages::class)
            ->callTableAction('closed', $m)->assertNotified('বার্তাটি "হয়ে গেছে" হিসেবে রাখা হল')->assertDispatched('refresh-sidebar');
        $this->assertSame('closed', $m->fresh()->status);

        \App\Models\SiteError::create(['hash' => str_repeat('a', 40), 'area' => 'site', 'what' => 'RuntimeException', 'message' => 'x', 'place' => 'app/X.php:1', 'count' => 1, 'last_at' => now(), 'first_at' => now()]);
        Livewire::test(\App\Filament\Resources\SiteErrors\Pages\ListSiteErrors::class)
            ->callAction('seenAll')->assertNotified('১টি ত্রুটি "দেখেছি" হিসেবে রাখা হল')->assertDispatched('refresh-sidebar');
        $this->assertSame(0, \App\Models\SiteError::whereNull('seen_at')->count());
    }

    public function test_the_upload_box_and_the_create_another_button_speak_the_desks_language(): void
    {
        $upload = \Filament\Forms\Components\FileUpload::make('file');
        $this->assertStringContainsString('ফাইল টেনে এখানে আনুন', (string) $upload->getPlaceholder());
        $this->assertSame('তৈরি করে আরেকটি', trans('filament-panels::resources/pages/create-record.form.actions.create_another.label', [], 'bn'));
    }
}
