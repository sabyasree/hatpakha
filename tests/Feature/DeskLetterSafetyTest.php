<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\PrintableSubscriber;
use App\Models\User;
use App\Support\NewsletterSender;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** D512: a bulk letter says who gets it, whether this version was tested, never goes with unsaved words, and the printables list needs the postal address. */
class DeskLetterSafetyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-26 10:00:00');
        config(['mail.default' => 'smtp', 'mail.off_live' => 'allow', 'mail.postal_address' => null]);
        Mail::fake();
        $this->owner = User::factory()->create(['role' => Role::Admin, 'email' => 'owner@example.test', 'mail_opt_out' => true]);
        $this->actingAs($this->owner);
        Filament::setCurrentPanel(Filament::getPanel('desk'));
        NewsletterSubscriber::create(['email' => 'reader@example.test', 'status' => 'subscribed', 'consented_at' => now()]);
        PrintableSubscriber::create(['email' => 'parent@example.com', 'lang' => 'en', 'status' => 'subscribed', 'token' => str_repeat('p', 40), 'source_kind' => 'pack', 'consented_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function letter(string $audience = 'readers'): Newsletter
    {
        return Newsletter::create(['audience' => $audience, 'subject' => 'শীতের চিঠি', 'intro' => 'প্রিয় পাঠক, শীত এল।', 'items' => [], 'closing' => 'ভালো থাকবেন', 'status' => 'draft', 'source' => 'owner']);
    }

    public function test_the_send_question_says_whether_this_version_was_tested(): void
    {
        $n = $this->letter();
        $this->assertNull(NewsletterSender::lastTest($n));
        $facts = EditNewsletter::sendFacts($n);
        $html = view('filament.newsletter-send', $facts)->render();
        $this->assertStringContainsString('এই চিঠির কোনো পরীক্ষার চিঠি পাঠানো হয়নি।', $html);
        $this->assertStringContainsString('পাঠক (যাঁরা চিঠি চেয়েছেন)', $html);
        $this->assertStringContainsString('এটি পত্রিকার তালিকা।', $html);
        $this->assertStringContainsString('প্রিয় পাঠক, শীত এল।', $html, 'the e-mail itself is in the question');

        NewsletterSender::test($n, $this->owner, 'me@example.test');
        Mail::assertSent(NewsletterMail::class, 1);
        $test = NewsletterSender::lastTest($n);
        $this->assertTrue($test['same']);
        $this->assertSame('me@example.test', $test['to']);
        $this->assertStringContainsString('এই সংস্করণটিই পাঠানো হয়েছিল', view('filament.newsletter-send', EditNewsletter::sendFacts($n))->render());

        // the words change after the test: the question says this version was not tested
        $n->update(['intro' => 'প্রিয় পাঠক, বসন্ত এল।']);
        $this->assertFalse(NewsletterSender::lastTest($n->fresh())['same']);
        $this->assertStringContainsString('পরীক্ষার চিঠির পরে চিঠিটি বদলেছে', view('filament.newsletter-send', EditNewsletter::sendFacts($n->fresh()))->render());
        $this->assertSame([], \App\Filament\Support\Safe::$failed);
    }

    public function test_send_saves_first_and_an_untested_version_needs_a_tick(): void
    {
        $n = $this->letter();
        $page = Livewire::test(EditNewsletter::class, ['record' => $n->id])
            ->fillForm(['subject' => 'শীতের চিঠি, নতুন শিরোনাম'])
            ->mountAction('send');
        $this->assertSame('শীতের চিঠি, নতুন শিরোনাম', $n->fresh()->subject, 'the form is saved when the question opens: what is confirmed is what is stored');
        $this->assertSame('draft', $n->fresh()->status);

        $page->callMountedAction()->assertHasActionErrors(['untested']);
        $this->assertSame('draft', $n->fresh()->status, 'no tick, no send');

        $page->fillForm(['untested' => true])->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('queued', $n->fresh()->status);
        $this->assertSame(1, $n->fresh()->recipients);
        Mail::assertNothingSent();   // queued only; the scheduler sends
    }

    public function test_a_tested_version_asks_for_no_tick(): void
    {
        $n = $this->letter();
        NewsletterSender::test($n, $this->owner);
        Livewire::test(EditNewsletter::class, ['record' => $n->id])->callAction('send')->assertHasNoActionErrors();
        $this->assertSame('queued', $n->fresh()->status);
    }

    public function test_a_letter_to_the_printables_list_is_blocked_without_the_postal_address(): void
    {
        $n = $this->letter('pl_all');
        $this->assertNotNull($why = NewsletterSender::blocked($n));
        $this->assertStringContainsString('MAIL_POSTAL_ADDRESS', $why);
        $html = view('filament.newsletter-send', EditNewsletter::sendFacts($n))->render();
        $this->assertStringContainsString('এই চিঠি এখন পাঠানো যাবে না।', $html);
        $this->assertStringContainsString('এঁরা পত্রিকার পাঠক নন।', $html);

        Livewire::test(EditNewsletter::class, ['record' => $n->id])->callAction('send')->assertNotified('পাঠানো হয়নি');
        $this->assertSame('draft', $n->fresh()->status);
        try {
            NewsletterSender::queue($n->fresh(), $this->owner);
            $this->fail('the sender itself must refuse');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(0, \App\Models\NewsletterDelivery::count());

        // the magazine's own list is never blocked by this
        $this->assertNull(NewsletterSender::blocked($this->letter('readers')));

        config(['mail.postal_address' => '12 Example Road, Test Town']);
        $this->assertNull(NewsletterSender::blocked($n));
        Livewire::test(EditNewsletter::class, ['record' => $n->id])->callAction('send', ['untested' => true]);
        $this->assertSame('queued', $n->fresh()->status);
        $this->assertSame(1, $n->fresh()->recipients);
    }

    public function test_the_two_lists_stand_apart_in_the_audience_choice_and_copy_asks_first(): void
    {
        $n = $this->letter();
        Livewire::test(EditNewsletter::class, ['record' => $n->id])->assertOk()
            ->assertSee('আলাদা তালিকা: অভিভাবক ও শিক্ষক, পত্রিকার পাঠক নন')->assertSee('পত্রিকার তালিকা');

        // "কপি করুন" on the list asks first, like the one inside a letter
        Livewire::test(ListNewsletters::class)->assertTableActionExists('duplicate', fn ($action) => $action->isConfirmationRequired())
            ->callTableAction('duplicate', $n)->assertNotified('কপি তৈরি হয়েছে; এখন এটি খসড়া');
        $this->assertSame(2, Newsletter::where('subject', 'শীতের চিঠি')->count());
    }
}
