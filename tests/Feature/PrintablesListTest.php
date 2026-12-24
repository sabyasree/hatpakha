<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\PrintablesSubscribers;
use App\Mail\NewsletterMail;
use App\Models\ColoringPage;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\PrintableSubscriber;
use App\Models\User;
use App\Notifications\PrintablesLink;
use App\Support\ColoringPages;
use App\Support\KidsLearning;
use App\Support\NewsletterSender;
use App\Support\PrintablesList;
use App\Support\TracingSheets;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * D469: the parents-and-teachers list for free printables. A single sheet needs no sign-up; a whole category at once
 * (the pack) is sent by e-mail. The list is apart from the magazine's; an address that left is never mailed again; the
 * counter keeps totals only; letters go only on the owner's click.
 */
class PrintablesListTest extends TestCase
{
    use RefreshDatabase;

    private string $art;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00', 'Asia/Kolkata'));
        ColoringPages::$dir = 'media/coloring-test';
        ColoringPages::$shareDir = 'images/coloring-test';
        ColoringPages::$art = $this->art = sys_get_temp_dir().'/hp-pl-art-'.getmypid().'-'.mt_rand();
        mkdir($this->art, 0777, true);
        config(['mail.postal_address' => null]);
    }

    protected function tearDown(): void
    {
        foreach ([public_path('media/coloring-test'), public_path('images/coloring-test'), $this->art] as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        ColoringPages::$dir = 'media/coloring';
        ColoringPages::$shareDir = 'images/coloring';
        ColoringPages::$art = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Art files for the first $n planned pictures of a category, loaded as published pictures. */
    private function pictures(string $category = 'animals', int $n = 5): \Illuminate\Support\Collection
    {
        $rows = array_slice(array_values(array_filter(ColoringPages::plan(), fn ($r) => $r['category'] === $category)), 0, $n);
        foreach ($rows as $r) {
            file_put_contents($this->art.'/'.$r['slug'].'.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>'.e($r['title']).'</title>'
                .'<g fill="none" stroke="#000" stroke-width="9" stroke-linecap="round" stroke-linejoin="round">'
                .'<circle cx="425" cy="520" r="260"/><path d="M300 620 Q425 720 550 620"/><circle cx="340" cy="450" r="14" fill="#000"/><rect x="120" y="900" width="610" height="90" fill="#fff"/></g></svg>');
        }
        ColoringPages::sync();

        return ColoringPage::approved()->whereIn('slug', array_column($rows, 'slug'))->orderBy('id')->get();
    }

    private function subscriber(array $with = []): PrintableSubscriber
    {
        static $i = 0;

        return PrintableSubscriber::create($with + ['email' => 'parent'.(++$i).'@example.com', 'lang' => 'en', 'status' => 'subscribed', 'token' => str_pad((string) $i, 40, 'a', STR_PAD_LEFT),
            'source_kind' => 'pack', 'source_path' => '/coloring-pages/animals/', 'consented_at' => Carbon::parse('2026-12-20 09:00:00')]);
    }

    private function ask(array $with = [])
    {
        return $this->from('/coloring-pages/animals/')->post('/printables/list', $with + ['email' => 'mum@example.com', 'kind' => 'pack', 'lang' => 'en', 'category' => 'animals', 'path' => '/coloring-pages/animals/']);
    }

    public function test_the_category_page_offers_the_pack_and_single_sheets_stay_free(): void
    {
        $this->pictures();
        $html = $this->get('/coloring-pages/animals/')->assertOk()->getContent();
        $this->assertStringContainsString('id="pack"', $html);
        $this->assertStringContainsString('Animal Coloring Pages: get all 5 pictures in one go', $html);
        $this->assertStringContainsString('For parents and teachers (18+)', $html);
        $this->assertStringContainsString(e(PrintablesList::consent('en')), $html);
        $this->assertStringContainsString('about twice a month', $html);
        $this->assertStringContainsString('/privacy-policy/', $html);
        $this->assertStringContainsString('name="website"', $html);                       // the spam trap
        $this->assertStringContainsString('Single pictures stay free to print with no sign-up.', $html);
        $this->assertStringNotContainsString('name="name"', $html);                          // no name is asked
        // one picture: still its Print and Download, and no e-mail field in the way
        $one = $this->get($this->pictures()->first()->url())->assertOk()->getContent();
        $this->assertStringContainsString('data-cl-print', $one);
        $this->assertStringContainsString('data-pl-join', $one);                             // the card is in the page …
        $this->assertMatchesRegularExpression('/<aside id="pl-join"[^>]* hidden\s*>/', $one);   // … hidden until a print or download
        // one line from a picture to the whole set: the category's e-mail block (the script turns it into the pack for a key holder)
        $this->assertMatchesRegularExpression('#<a href="[^"]*/coloring-pages/animals/\#pack" class="cl-all-link" data-pl-pack-link data-pl-url="[^"]*/coloring-pages/animals/all/">Get all 5 pictures in one go: Animal Coloring Pages →</a>#', $one);
        preg_match('/<article\b.*?<\/article>/s', $one, $m);
        $this->assertStringNotContainsString('<form', $m[0], 'The picture\'s own article holds no form');
    }

    public function test_the_answer_is_the_same_for_a_known_and_an_unknown_address_and_one_mail_carries_the_pack_link(): void
    {
        Notification::fake();
        $this->pictures();
        $known = $this->subscriber(['email' => 'known@example.com', 'status' => 'bounced']);

        $new = $this->ask();
        $old = $this->ask(['email' => 'Known@Example.com']);
        $new->assertRedirect('/coloring-pages/animals#pack');
        $this->assertSame($new->headers->get('Location'), $old->headers->get('Location'));
        // the same sentence for both, each with the address as it was typed (so a slip is seen)
        $this->assertSame(PrintablesList::answer('en', 'known@example.com'), session('printables_list'));
        $this->assertSame('We sent the link to mum@example.com. Not there in a few minutes? Look in the spam folder. Wrong address? Enter it again below.', PrintablesList::answer('en', ' Mum@Example.com'));
        $back = $this->withSession(['printables_list' => PrintablesList::answer('en', 'mum@example.com')])->get('/coloring-pages/animals/')->getContent();
        $this->assertStringContainsString('We sent the link to mum@example.com.', $back);
        $this->assertStringContainsString('name="email"', $back, 'The form stays for another try');

        // one mail, to the new address only: an address whose mail came back is never mailed again
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 1);
        $s = PrintableSubscriber::where('email', 'mum@example.com')->firstOrFail();
        $this->assertSame(['unconfirmed', 'en', 'pack', '/coloring-pages/animals/'], [$s->status, $s->lang, $s->source_kind, $s->source_path]);
        $this->assertSame(PrintablesList::consent('en'), $s->consent_text);
        $this->assertNull($s->consented_at);
        $this->assertSame(40, strlen($s->token));
        $this->assertSame('bounced', $known->fresh()->status);
        $this->assertSame(0, NewsletterSubscriber::count(), 'The magazine list is never touched');

        $mail = (new PrintablesLink($s, 'animals'))->toMail(null);
        $this->assertSame('Your Animals coloring pack', $mail->subject);
        $html = (string) $mail->render();
        $this->assertStringContainsString('/coloring-pages/animals/all/?k='.$s->token, $html);
        $this->assertStringContainsString('/newsletter/unsubscribe/p/'.$s->id, $html);
        $this->assertStringContainsString('/printables/library/?k='.$s->token, $html);
        $this->assertStringContainsString('Hatpakha', $html);
        $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $html, 'An English mail has no Bengali in it');
        $headers = new \Symfony\Component\Mime\Email;
        foreach ($mail->callbacks as $cb) {
            $cb($headers);
        }
        $this->assertStringContainsString('/newsletter/unsubscribe/p/'.$s->id, $headers->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $headers->getHeaders()->get('List-Unsubscribe-Post')->getBodyAsString());

        // a Bengali page gets Bengali words
        $bn = (new PrintablesLink($this->subscriber(['lang' => 'bn']), null))->toMail(null);
        $this->assertMatchesRegularExpression('/[\x{0980}-\x{09FF}]/u', $bn->subject);
        $this->assertStringContainsString('/printables/library/?k=', (string) $bn->render());
    }

    public function test_the_postal_address_is_printed_only_when_it_is_set(): void
    {
        $s = $this->subscriber();
        $this->assertStringNotContainsString('Example Road', (string) (new PrintablesLink($s, null))->toMail(null)->render());
        config(['mail.postal_address' => '12 Example Road, Test Town']);
        $this->assertStringContainsString('12 Example Road, Test Town', (string) (new PrintablesLink($s, null))->toMail(null)->render());
    }

    public function test_a_bad_address_a_filled_trap_and_a_quick_second_ask_send_nothing(): void
    {
        Notification::fake();
        $this->pictures();
        $this->ask(['email' => 'not-an-address'])->assertSessionHasErrorsIn('printables', 'email');
        $this->ask(['email' => ['a@example.com']])->assertSessionHasErrorsIn('printables', 'email');
        $this->ask(['website' => 'http://spam.example'])->assertSessionHas('printables_list');
        Notification::assertNothingSent();
        $this->assertSame(0, PrintableSubscriber::count());

        $this->ask();
        $this->ask();   // the same address again at once: no second mail
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 1);
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:03:00', 'Asia/Kolkata'));
        $this->ask();   // three minutes later: the link again
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 2);
        $this->assertSame(1, PrintableSubscriber::count());
    }

    public function test_opening_the_link_confirms_and_a_confirmed_subscriber_gets_the_link_again(): void
    {
        Notification::fake();
        $this->pictures();
        $this->ask(['role' => 'teacher']);
        $s = PrintableSubscriber::firstOrFail();
        $this->assertSame('teacher', $s->role);

        $page = $this->get('/coloring-pages/animals/all/?k='.$s->token)->assertOk();
        $s->refresh();
        $this->assertSame('subscribed', $s->status);
        $this->assertNotNull($s->consented_at);
        $this->assertSame(1, $s->packs_opened);
        $this->assertNotNull($s->last_seen_at);

        $html = $page->getContent();
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));
        $this->assertStringContainsString('Print all (5 sheets)', $html);
        $this->assertStringContainsString('Download all (ZIP)', $html);
        $this->assertSame(5, substr_count($html, 'data-cl-sheet'));
        $this->assertStringContainsString('data-pl-token="'.$s->token.'"', $html);
        $this->assertStringContainsString('/printables/library/?k='.$s->token, $html);
        $this->assertStringNotContainsString('adsbygoogle', $html);

        Carbon::setTestNow(Carbon::parse('2026-12-23 10:05:00', 'Asia/Kolkata'));
        $this->ask();   // confirmed, asks again: simply the link again
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 2);
        $this->assertSame('subscribed', $s->fresh()->status);
    }

    public function test_the_pack_page_refuses_without_a_key_and_the_key_of_someone_who_left(): void
    {
        $this->pictures();
        $this->get('/coloring-pages/animals/all/')->assertRedirect('/coloring-pages/animals/#pack');
        $this->get('/coloring-pages/animals/all/?k='.str_repeat('z', 40))->assertRedirect('/coloring-pages/animals/#pack');
        $this->get('/coloring-pages/animals/all/?k[]=x')->assertRedirect('/coloring-pages/animals/#pack');
        $gone = $this->subscriber(['status' => 'unsubscribed']);
        $this->get('/coloring-pages/animals/all/?k='.$gone->token)->assertRedirect('/coloring-pages/animals/#pack');
        $this->assertSame(0, $gone->fresh()->packs_opened);
        $this->get('/coloring-pages/no-such-category/all/?k='.$gone->token)->assertNotFound();
        // "all" is the pack, never a picture; it is not in the sitemap
        $this->assertSame('coloring.pack', app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/coloring-pages/animals/all'))->getName());
        $this->assertStringNotContainsString('/all/', implode(' ', array_map(fn ($u) => is_array($u) ? (string) ($u['loc'] ?? $u[0] ?? '') : (string) $u, ColoringPages::sitemap())));
    }

    public function test_the_library_lists_every_pack_for_a_subscriber_and_asks_for_an_address_otherwise(): void
    {
        $this->pictures('animals', 5);
        $s = $this->subscriber(['status' => 'unconfirmed', 'consented_at' => null]);
        $page = $this->get('/printables/library/?k='.$s->token)->assertOk();
        $this->assertStringContainsString('/coloring-pages/animals/all/?k='.$s->token, $page->getContent());
        $this->assertStringContainsString('noindex', $page->getContent());
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));
        $this->assertSame('subscribed', $s->fresh()->status, 'The library link confirms too');
        $this->assertSame(0, $s->fresh()->packs_opened);

        $none = $this->get('/printables/library/')->assertOk()->getContent();
        $this->assertStringNotContainsString('/all/?k=', $none);
        $this->assertStringContainsString('action="'.url('/printables/list').'/"', $none);
        $gone = $this->subscriber(['status' => 'unsubscribed']);
        $this->assertStringNotContainsString('/all/?k=', $this->get('/printables/library/?k='.$gone->token)->assertOk()->getContent());
    }

    public function test_the_counter_takes_only_known_actions_and_this_sites_page_addresses_and_adds_up(): void
    {
        foreach (['print', 'print', 'download'] as $a) {
            $this->post('/printables/count', ['a' => $a, 'p' => '/coloring-pages/animals/bear-coloring-page/'])->assertNoContent();
        }
        $this->post('/printables/count', ['a' => 'zip', 'p' => '/coloring-pages/animals/all/'])->assertNoContent();
        foreach ([['view', '/coloring-pages/'], ['print', 'https://evil.example/x/'], ['print', '/a/../b/'], ['print', '/no-slash'], ['print', '/Caps/'], ['print', '/a/?q=1'],
            ['print', '/'.str_repeat('a', 130).'/'], ['print', '//evil.example/'], ['', '/kids/']] as [$a, $p]) {
            $this->post('/printables/count', ['a' => $a, 'p' => $p])->assertNoContent();
        }
        $this->post('/printables/count', ['a' => 'print', 'p' => '/kids/'], ['Origin' => 'https://evil.example'])->assertNoContent();   // another site's page
        $this->post('/printables/count', ['a' => ['print'], 'p' => ['/kids/']])->assertNoContent();   // not text at all
        $rows = DB::table('print_counts')->orderBy('path')->orderBy('action')->get()->map(fn ($r) => [$r->day, $r->path, $r->action, (int) $r->count])->all();
        $this->assertSame([
            ['2026-12-23', '/coloring-pages/animals/all/', 'zip', 1],
            ['2026-12-23', '/coloring-pages/animals/bear-coloring-page/', 'download', 1],
            ['2026-12-23', '/coloring-pages/animals/bear-coloring-page/', 'print', 2],
        ], $rows);
        $this->assertSame(['day', 'path', 'action', 'count'], array_values(array_diff(\Illuminate\Support\Facades\Schema::getColumnListing('print_counts'), ['id'])), 'No IP, cookie or identifier is kept');

        PrintablesList::count('print', '/kids/', Carbon::parse('2026-12-10'));   // older than a week
        $top = PrintablesList::top(7, 20, Carbon::parse('2026-12-23'));
        $this->assertSame(['/coloring-pages/animals/bear-coloring-page/', 2, 1, 3], [$top[0]['path'], $top[0]['print'], $top[0]['download'], $top[0]['total']]);
        $this->assertCount(2, $top);
        $this->assertCount(3, PrintablesList::top(30, 20, Carbon::parse('2026-12-23')));
        $this->assertSame(0, PrintablesList::sum('pack_open', 7, Carbon::parse('2026-12-23')));
    }

    public function test_asking_and_opening_a_pack_are_counted(): void
    {
        Notification::fake();
        $this->pictures();
        $this->ask();
        $this->get('/coloring-pages/animals/all/?k='.PrintableSubscriber::firstOrFail()->token)->assertOk();
        $this->assertSame(1, PrintablesList::sum('pack_ask', 7));
        $this->assertSame(1, PrintablesList::sum('pack_open', 7));
        $this->from('/printable-calendar/')->post('/printables/list', ['email' => 'sir@example.com', 'kind' => 'card', 'lang' => 'bn', 'path' => '/printable-calendar/'])->assertRedirect('/printable-calendar#pl-join');
        $this->assertSame(1, PrintablesList::sum('join', 7));
        $this->assertSame(['card', 'bn'], [($s = PrintableSubscriber::where('email', 'sir@example.com')->firstOrFail())->source_kind, $s->lang]);
        // fields that are not text are set aside, never an error page
        $this->ask(['email' => 'odd@example.com', 'role' => ['x'], 'lang' => ['x'], 'path' => ['x'], 'category' => ['x']])->assertRedirect()->assertSessionHas('printables_list');
        $this->assertSame(['en', null, null], [($o = PrintableSubscriber::where('email', 'odd@example.com')->firstOrFail())->lang, $o->role, $o->source_path]);
    }

    public function test_the_audiences_reach_only_confirmed_addresses_of_the_right_language_and_never_the_magazine_list(): void
    {
        $en = $this->subscriber(['email' => 'en@example.com']);
        $bn = $this->subscriber(['email' => 'bn@example.com', 'lang' => 'bn']);
        $this->subscriber(['email' => 'waiting@example.com', 'status' => 'unconfirmed', 'consented_at' => null]);
        $this->subscriber(['email' => 'left@example.com', 'status' => 'unsubscribed']);
        $this->subscriber(['email' => 'bounced@example.com', 'status' => 'bounced']);
        NewsletterSubscriber::create(['email' => 'reader@example.com', 'status' => 'subscribed', 'consented_at' => now()]);
        User::factory()->create(['email' => 'writer@example.com', 'role' => Role::Writer]);

        $mails = fn (string $a) => NewsletterSender::recipients($a)->pluck('email')->sort()->values()->all();
        $this->assertSame(['bn@example.com', 'en@example.com'], $mails('pl_all'));
        $this->assertSame(['en@example.com'], $mails('pl_en'));
        $this->assertSame(['bn@example.com'], $mails('pl_bn'));
        $this->assertSame(['printable'], NewsletterSender::recipients('pl_all')->pluck('kind')->unique()->all());
        foreach (['readers', 'writers', 'both'] as $a) {
            $this->assertSame([], array_values(array_intersect($mails($a), ['en@example.com', 'bn@example.com', 'waiting@example.com', 'left@example.com'])), $a.' never holds a printables address');
        }
        $this->assertContains('reader@example.com', $mails('readers'));
        foreach (['pl_all', 'pl_en', 'pl_bn'] as $a) {
            $this->assertArrayHasKey($a, Newsletter::AUDIENCES);
            $this->assertLessThanOrEqual(10, strlen($a));   // the column is ten letters wide
        }
        $this->assertStringContainsString('/newsletter/unsubscribe/p/'.$en->id, NewsletterSender::unsubscribeUrl('printable', $en->id));

        // the owner's click queues the list; one who leaves before it is sent gets nothing
        config(['mail.default' => 'smtp', 'mail.off_live' => 'allow']);
        Mail::fake();
        $owner = User::factory()->create(['role' => Role::Admin, 'mail_opt_out' => true]);
        $n = Newsletter::create(['audience' => 'pl_all', 'subject' => 'New winter pages', 'intro' => 'Ten new pictures.', 'items' => [], 'closing' => 'See you soon.', 'status' => 'draft', 'source' => 'owner']);
        $this->assertSame(2, NewsletterSender::queue($n, $owner));
        PrintablesList::unsubscribe($bn);
        NewsletterSender::batch(30);
        Mail::assertSent(NewsletterMail::class, 1);
        Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $m) => $m->hasTo('en@example.com') && str_contains((string) $m->libraryUrl, '?k='.$en->token) && str_contains($m->unsubscribeUrl, '/unsubscribe/p/'));
    }

    public function test_a_letter_to_the_printables_list_is_dressed_in_english_without_the_magazines_lines(): void
    {
        config(['services.social.whatsapp' => 'https://whatsapp.example/channel', 'mail.postal_address' => '12 Example Road, Test Town']);
        $s = $this->subscriber();
        $letter = fn (string $audience) => (new NewsletterMail(new Newsletter(['id' => 1, 'audience' => $audience, 'subject' => 'New winter pages', 'intro' => 'Ten new pictures.', 'items' => [], 'closing' => 'See you soon.']),
            NewsletterSender::unsubscribeUrl('printable', $s->id), null, PrintablesList::libraryUrl($s)))->render();
        foreach (['pl_en', 'pl_all'] as $a) {
            $html = $letter($a);
            $this->assertStringContainsString('Free printables for parents and teachers', $html);
            $this->assertStringNotContainsString('Hatpakha · Free printables', $html);
            $this->assertStringContainsString('because you asked for free printables', $html);
            $this->assertStringContainsString('/printables/library/?k='.$s->token, $html);
            $this->assertStringContainsString('12 Example Road, Test Town', $html);
            $this->assertStringContainsString('lang="en"', $html);
            $this->assertStringNotContainsString('whatsapp.example', $html);
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $html, 'No Bengali boilerplate in an English letter');
        }
        $bn = $letter('pl_bn');
        $this->assertStringNotContainsString('whatsapp.example', $bn);
        $this->assertStringContainsString('অভিভাবক ও শিক্ষকদের জন্য ছাপার পাতা', $bn);
        $this->assertStringContainsString('/printables/library/?k='.$s->token, $bn);
        // the magazine's own letter is as it was
        $readers = $letter('readers');
        $this->assertStringContainsString('whatsapp.example', $readers);
        $this->assertStringContainsString('বাংলা সাহিত্যের ওয়েব পত্রিকা', $readers);
        $this->assertStringNotContainsString('Example Road', $readers);
    }

    public function test_the_unsubscribe_link_works_by_get_and_by_one_click_post_and_keeps_the_row(): void
    {
        $a = $this->subscriber();
        $b = $this->subscriber(['lang' => 'bn']);
        $this->get('/newsletter/unsubscribe/p/'.$a->id)->assertForbidden();   // not signed
        $this->get(PrintablesList::unsubscribeUrl($a->id))->assertOk()->assertSee('You are unsubscribed')->assertSee('noindex', false);
        $this->post(PrintablesList::unsubscribeUrl($b->id))->assertOk()->assertSee('ই-মেল বন্ধ হয়েছে');
        foreach ([$a, $b] as $s) {
            $this->assertSame('unsubscribed', $s->fresh()->status);
            $this->assertNotNull($s->fresh()->unsubscribed_at);
        }
        $this->assertSame(2, PrintableSubscriber::count(), 'The row stays, so the address is never mailed again');
        $this->assertSame([], NewsletterSender::recipients('pl_all')->all());

        // one who left may come back by typing the address in again: the link goes, with a new key; no letter until it is opened
        Notification::fake();
        $this->pictures();
        $old = $a->token;
        $this->ask(['email' => $a->email])->assertSessionHas('printables_list', PrintablesList::answer('en', $a->email));
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 1);
        $a->refresh();
        $this->assertSame('unconfirmed', $a->status);
        $this->assertNotSame($old, $a->token);
        $this->assertNull($a->consented_at);
        $this->assertSame([], NewsletterSender::recipients('pl_all')->all());
        $this->get('/coloring-pages/animals/all/?k='.$old)->assertRedirect('/coloring-pages/animals/#pack');   // a link from an old mail brings nobody back
        $this->assertSame('unconfirmed', $a->fresh()->status);
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:10:00', 'Asia/Kolkata'));
        $this->get('/coloring-pages/animals/all/?k='.$a->token)->assertOk();                                   // the new link is the fresh consent
        $a->refresh();
        $this->assertSame(['subscribed', PrintablesList::consent('en', 'pack')], [$a->status, $a->consent_text]);
        $this->assertTrue($a->consented_at->equalTo(Carbon::parse('2026-12-23 10:10:00', 'Asia/Kolkata')));
        $this->assertNull($a->unsubscribed_at);
        $this->assertSame([$a->email], NewsletterSender::recipients('pl_all')->pluck('email')->all());

        // a bounce or a spam complaint reported by the mail service: refused for good
        foreach (['bounce', 'complaint'] as $why) {
            $c = $this->subscriber();
            \App\Http\Controllers\SesWebhookController::suppress($c->email, $why);
            $this->assertSame('bounced', $c->fresh()->status);
            $this->ask(['email' => $c->email])->assertSessionHas('printables_list', PrintablesList::answer('en', $c->email));
            $this->assertSame('bounced', $c->fresh()->status);
        }
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 1);
    }

    public function test_the_desk_page_is_for_admins_only_and_can_remove_and_export(): void
    {
        $s = $this->subscriber(['role' => 'teacher']);
        $this->subscriber(['status' => 'unconfirmed', 'consented_at' => null]);
        PrintablesList::count('print', '/printable-calendar/');
        Filament::setCurrentPanel(Filament::getPanel('desk'));

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        $this->assertFalse(PrintablesSubscribers::canAccess());
        Livewire::test(PrintablesSubscribers::class)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->assertTrue(PrintablesSubscribers::canAccess());
        $page = Livewire::test(PrintablesSubscribers::class)->assertOk()->assertSee($s->email)->assertSee('/printable-calendar/')->assertSee('/coloring-pages/animals/');
        $csv = $page->call('export');
        $csv->assertFileDownloaded('hatpakha-printables-list.csv');
        $page->call('remove', $s->id);
        $this->assertSame('unsubscribed', $s->fresh()->status);
        $this->assertSame(['confirmed' => 0, 'waiting' => 1, 'unsubscribed' => 1], array_intersect_key(PrintablesList::totals(), ['confirmed' => 1, 'waiting' => 1, 'unsubscribed' => 1]));
    }

    public function test_the_card_is_on_the_printable_families_and_the_pack_block_only_on_coloring_categories(): void
    {
        $this->pictures();
        foreach (['/printable-calendar/' => 'New free printables, by e-mail', '/bangla-handwriting-sheet/' => 'নতুন ছাপার পাতা, ই-মেলে'] as $path => $words) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-pl-join '), $path);
            $this->assertStringContainsString($words, $html, $path);
            $this->assertStringContainsString('name="kind" value="card"', $html, $path);
            $this->assertStringNotContainsString('id="pack"', $html, $path);
        }
        $category = $this->get('/coloring-pages/animals/')->getContent();
        $this->assertStringNotContainsString('data-pl-join ', $category);   // the pack block is the page's one ask
        $this->assertStringNotContainsString('data-pl-join ', $this->get('/')->getContent());
        // the script counts a print or download and shows the card only afterwards
        $js = (string) file_get_contents(resource_path('js/tools.js'));
        $this->assertStringContainsString("if (action === 'print' || action === 'download') { plCount(action); plAfter(action); }", $js);
        $list = (string) file_get_contents(resource_path('js/tools/printables-list.js'));
        $this->assertStringContainsString("addEventListener('afterprint', show)", $list);
        $this->assertStringContainsString("a.href = card ? '#pl-join' : '#pack';", $list);                       // the line beside the buttons is a link to the card
        $this->assertStringContainsString('.pl-hint { display: none !important; }', preg_replace('/[^{}]*, (\.pl-hint \{)/', '$1', (string) file_get_contents(resource_path('css/tools/printables-list.css'))));
        $this->assertStringNotContainsString('document.cookie', $list);
    }

    // ---------- D471: packs of the tracing sheets, the worksheets, the teachers' forms and the puzzles ----------

    public function test_a_tracing_page_and_a_worksheet_page_send_one_mail_with_their_own_pack_link(): void
    {
        Notification::fake();
        foreach ([['/alphabet-tracing-worksheets/', 'alphabet-tracing-worksheets', 'Your Alphabet tracing pack', 'all 26 sheets'],
            ['/addition-worksheets/', 'addition-worksheets', 'Your Addition worksheets pack', '12 different sheets'],
            ['/dot-to-dot-printables/', 'dot-to-dot-printables', 'Your Dot to dot pack', '24 different sheets']] as $i => [$path, $pack, $subject, $says]) {
            $email = 'teacher'.$i.'@example.com';
            $this->from($path)->post('/printables/list/', ['email' => $email, 'kind' => 'pack', 'lang' => 'en', 'path' => $path, 'pack' => $pack])
                ->assertRedirect()->assertSessionHas('printables_list');
            $s = PrintableSubscriber::where('email', $email)->firstOrFail();
            $this->assertSame(['unconfirmed', 'pack', $path], [$s->status, $s->source_kind, $s->source_path]);
            $mail = (new PrintablesLink($s, $pack))->toMail(null);
            $this->assertSame($subject, $mail->subject);
            $html = (string) $mail->render();
            $this->assertStringContainsString('/printables/pack/'.$pack.'/?k='.$s->token, $html);
            $this->assertStringContainsString($says, html_entity_decode($html));
            $this->assertSame(1, (int) DB::table('print_counts')->where(['path' => $path, 'action' => 'pack_ask'])->value('count'));
        }
        Notification::assertSentOnDemandTimes(PrintablesLink::class, 3);
        // a made-up pack is no pack: the mail then carries the library's link
        $this->from('/addition-worksheets/')->post('/printables/list/', ['email' => 'other@example.com', 'kind' => 'pack', 'lang' => 'en', 'path' => '/addition-worksheets/', 'pack' => ['x']])->assertRedirect();
        Notification::assertSentOnDemand(PrintablesLink::class, fn (PrintablesLink $n) => $n->subscriber->email === 'other@example.com' && $n->pack === null);
        // the Bengali alphabet page asks and writes in Bengali
        $bn = $this->subscriber(['lang' => 'bn']);
        $mail = (new PrintablesLink($bn, TracingSheets::BENGALI_BN))->toMail(null);
        $this->assertStringContainsString('বাংলা বর্ণমালা', $mail->subject);
        $this->assertStringContainsString('/printables/pack/bangla-bornomala-worksheet/?k='.$bn->token, (string) $mail->render());
    }

    public function test_every_page_with_a_pack_shows_the_ask_outside_the_tool_and_the_others_keep_the_card(): void
    {
        $with = ['/alphabet-tracing-worksheets/' => 'alphabet-tracing-worksheets', '/letter-b-tracing-worksheet/' => 'alphabet-tracing-worksheets', '/number-3-worksheet/' => 'number-tracing-worksheets',
            '/bangla-bornomala-worksheet/' => 'bangla-bornomala-worksheet', '/addition-worksheets/' => 'addition-worksheets', '/attendance-sheet-printable/' => 'teacher-forms',
            '/dot-to-dot-printables/' => 'dot-to-dot-printables', '/printable-mazes/' => 'printable-mazes', '/color-by-number/' => 'color-by-number'];
        foreach ($with as $path => $pack) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'id="pack"'), $path);
            $this->assertStringContainsString('<input type="hidden" name="pack" value="'.$pack.'">', $html, $path);
            $this->assertStringContainsString('data-pl-url="'.url('/printables/pack/'.$pack).'/"', $html, $path);
            $this->assertStringContainsString('stay free', $path === '/bangla-bornomala-worksheet/' ? 'stay free' : $html, $path);
            $article = substr($html, strpos($html, '<article'), strpos($html, '</article>') - strpos($html, '<article'));
            $this->assertStringNotContainsString('<form', $article, $path.': the tool\'s article holds no form');
            $this->assertStringContainsString('data-pl-pack-link', $article, $path.': one line under the tool leads to the block');
            $this->assertLessThan(strpos($html, 'id="pack"'), strpos($html, '</article>'), $path.': the block comes after the page');
            $this->assertStringNotContainsString('data-pl-join', $html, $path.': the block stands in place of the card');
            $this->assertDoesNotMatchRegularExpression('/name="_token" value="[^"]+"/', explode('</section>', substr($html, strpos($html, 'id="pack"')))[0], $path.': a page every guest shares carries no token');
        }
        $this->assertStringContainsString('একটি করে পাতা আগের মতোই বিনামূল্যে', $this->get('/bangla-bornomala-worksheet/')->getContent());
        // no pack where the page makes one sheet from the visitor's own words, or already prints its whole set: the card only
        foreach (['/word-scramble-maker/', '/republic-day-drawing/', '/reward-chart-printable/', '/certificate-maker-for-kids/', '/valentines-day-activities/', '/printable-calendar/', '/name-tracing-worksheet/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('id="pack"', $html, $path);
            $this->assertStringContainsString('data-pl-join', $html, $path);
        }
    }

    public function test_a_sheet_pack_opens_only_with_a_key_and_holds_the_sheets_it_says(): void
    {
        // every pack is opened here, more than a visitor's sixty a minute: the limiter's count is cleared as it goes
        $s = $this->subscriber(['status' => 'unconfirmed', 'consented_at' => null]);
        foreach (PrintablesList::sheetPacks() as $id => $pack) {
            \Illuminate\Support\Facades\Cache::flush();   // the limiter's count
            $this->get('/printables/pack/'.$id.'/')->assertRedirect($pack['page'].'#pack');
            $this->get('/printables/pack/'.$id.'/?k='.str_repeat('z', 40))->assertRedirect($pack['page'].'#pack');
            $page = $this->get('/printables/pack/'.$id.'/?k='.$s->token)->assertOk();
            $html = $page->getContent();
            $this->assertStringContainsString('noindex', $html, $id);
            $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'), $id);
            $this->assertStringContainsString('noindex', (string) $page->headers->get('X-Robots-Tag'), $id);
            $this->assertStringContainsString('data-pl-token="'.$s->token.'"', $html, $id);
            $this->assertStringContainsString('data-pl-sheets="'.$pack['count'].'"', $html, $id);
            $this->assertStringContainsString('/printables/library/?k='.$s->token, $html, $id.': the way back to the library');
            // "Did this page help?" is asked, under the pack's address without the key
            $this->assertStringContainsString('data-helpful', $html, $id);
            $this->assertStringContainsString('data-pv="/printables/pack/'.$id.'/"', $html, $id);
            $this->assertSame(1, substr_count($html, $s->token.'"') - substr_count($html, '?k='.$s->token.'"'), $id.': the key stands in the links and once for the script, nowhere else');
        }
        $this->assertSame('subscribed', $s->fresh()->status);
        $this->assertSame(count(PrintablesList::sheetPacks()), $s->fresh()->packs_opened);
        $this->assertSame(1, (int) DB::table('print_counts')->where(['path' => '/alphabet-tracing-worksheets/', 'action' => 'pack_open'])->value('count'));
        $this->get('/printables/pack/no-such-pack/?k='.$s->token)->assertNotFound();
        $this->get('/printables/pack/animals/?k='.$s->token)->assertNotFound();   // a coloring category has its own address
        $this->assertTrue(request()->create('/printables/pack/x/')->is(...\App\Http\Middleware\GuestPageCache::PRIVATE));

        // what a pack holds, from the generators' own data
        $count = fn (string $id) => PrintablesList::pack($id)['count'];
        $this->assertSame([26, 20, 8, 5], array_map($count, ['alphabet-tracing-worksheets', 'number-tracing-worksheets', 'pre-writing-worksheets', 'cutting-practice-worksheets']));
        $letters = json_decode(explode('</script>', explode('data-tr-data>', $this->get('/printables/pack/alphabet-tracing-worksheets/?k='.$s->token)->getContent())[1])[0], true);
        $this->assertTrue($letters['pack']);
        $this->assertSame(range('A', 'Z'), array_column($letters['sets'][0]['items'], 't'));
        $hindi = TracingSheets::forScript(TracingSheets::HINDI);
        $this->assertSame(count($hindi['sets'][0]['items']) + count($hindi['sets'][1]['items']) + count($hindi['sets'][2]['items']) + (int) ceil(count($hindi['sets'][3]['items']) / 6), $count(TracingSheets::HINDI));
        foreach (KidsLearning::PACKS as $slug => $list) {
            $controls = [];
            foreach (KidsLearning::load($slug)['sections'] as [, $cs]) {
                foreach ($cs as $c) {
                    $controls[$c['k']] = $c;
                }
            }
            foreach ($list as $st) {
                foreach ($st as $k => $v) {
                    $this->assertArrayHasKey($k, $controls, "$slug: $k is a control of the page");
                    isset($controls[$k]['options']) ? $this->assertArrayHasKey($v, $controls[$k]['options'], "$slug: $k=$v") : $this->assertTrue($v >= $controls[$k]['min'] && $v <= $controls[$k]['max'], "$slug: $k=$v");
                }
            }
            $this->assertGreaterThanOrEqual(10, $count($slug), $slug);
            $this->assertSame(array_sum(array_map(fn ($st) => $st['pages'] ?? 1, $list)), KidsLearning::PACK_PAGES[$slug][0], $slug.': as many sheets as the list asks for');
        }
        $addition = json_decode(explode('</script>', explode('data-ln-data>', $this->get('/printables/pack/addition-worksheets/?k='.$s->token)->getContent())[1])[0], true);
        $this->assertCount(6, $addition['pack']);
        $this->assertSame(['arith', 'math', 12], [$addition['pack'][0]['kind'], $addition['pack'][0]['family'], array_sum(array_column(array_column($addition['pack'], 'st'), 'pages'))]);
        $this->assertSame($addition['seed'], json_decode(explode('</script>', explode('data-ln-data>', $this->get('/printables/pack/addition-worksheets/?k='.$s->token)->getContent())[1])[0], true)['seed'], 'The same numbers all day');
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Kolkata'));
        $this->assertNotSame($addition['seed'], json_decode(explode('</script>', explode('data-ln-data>', $this->get('/printables/pack/addition-worksheets/?k='.$s->token)->getContent())[1])[0], true)['seed'], 'New numbers the next day');
        $this->assertSame(array_keys(KidsLearning::FORMS), array_values(array_unique(array_column(KidsLearning::FORMS_PACK_SHEETS, 0))), 'Every form is in the teachers\' pack');
        $this->assertSame([24, 4, 12, 12, count(\App\Support\PuzzlePages::pictures())], [$count('dot-to-dot-printables'), PrintablesList::pack('dot-to-dot-printables')['keys'], $count('printable-mazes'), PrintablesList::pack('printable-mazes')['keys'], $count('color-by-number')]);
    }

    public function test_the_library_groups_the_packs_by_family_and_every_pack_page_asks_if_it_helped(): void
    {
        $this->pictures('animals', 5);
        $s = $this->subscriber();
        $html = $this->get('/printables/library/?k='.$s->token)->assertOk()->getContent();
        foreach (['coloring' => '/coloring-pages/animals/all/', 'tracing' => '/printables/pack/alphabet-tracing-worksheets/', 'worksheets' => '/printables/pack/addition-worksheets/', 'puzzles' => '/printables/pack/printable-mazes/'] as $family => $link) {
            $this->assertStringContainsString('<details class="pl-lib-group" id="'.$family.'"', $html);
            $this->assertStringContainsString($link.'?k='.$s->token, $html);
            $this->assertStringContainsString('href="#'.$family.'"', $html);
        }
        foreach (array_keys(PrintablesList::sheetPacks()) as $id) {
            $this->assertStringContainsString('/printables/pack/'.$id.'/?k='.$s->token, $html, $id);
        }
        $this->assertLessThan(strpos($html, 'id="tracing"'), strpos($html, 'id="coloring"'));
        $this->assertLessThan(strpos($html, 'id="worksheets"'), strpos($html, 'id="tracing"'));
        $this->assertStringContainsString('data-pl-filter', $html);
        $this->assertStringContainsString('data-helpful', $html);
        $this->assertStringContainsString('data-pv="/printables/library/"', $html);
        // the coloring pack asks too, under its own address without the key
        $pack = $this->get('/coloring-pages/animals/all/?k='.$s->token)->assertOk()->getContent();
        $this->assertStringContainsString('data-helpful', $pack);
        $this->assertStringContainsString('data-pv="/coloring-pages/animals/all/"', $pack);
        $this->assertDoesNotMatchRegularExpression('/data-pv="[^"]*'.$s->token.'/', $pack.$html);
        // an answer is kept under the path alone
        $path = '/printables/pack/addition-worksheets/';
        $this->post('/pv/helpful', ['p' => $path, 'k' => \App\Support\ReaderSignals::pageKey($path), 'a' => 'yes'])->assertNoContent();
        $this->assertSame([$path], DB::table('feedback_answers')->where('kind', 'page')->pluck('path')->all());
        // the desk's count by family
        PrintablesList::count('pack_ask', '/letter-b-tracing-worksheet/');
        PrintablesList::count('pack_open', '/alphabet-tracing-worksheets/');
        PrintablesList::count('pack_ask', '/attendance-sheet-printable/');
        PrintablesList::count('pack_open', '/coloring-pages/animals/');   // the second: the pack was opened above
        PrintablesList::count('pack_ask', '/color-by-number/');
        $by = PrintablesList::byFamily(30);
        $this->assertSame([['asked' => 0, 'opened' => 2], ['asked' => 1, 'opened' => 1], ['asked' => 1, 'opened' => 0], ['asked' => 1, 'opened' => 0]], [$by['coloring'], $by['tracing'], $by['worksheets'], $by['puzzles']]);
    }

    /** D480: the box shown before a print or download: on every printable page, answered on the page, with a way past it. */
    public function test_the_box_before_a_print_asks_for_an_address_and_never_stops_the_print(): void
    {
        Notification::fake();
        foreach (['/printable-calendar/', '/addition-worksheets/', '/alphabet-tracing-worksheets/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<dialog class="pl-gate"'), $path);
            $this->assertStringContainsString('name="kind" value="gate"', $html, $path);
            $this->assertStringContainsString('data-pl-gate-skip>No thanks, just print</button>', $html, $path);   // nobody is stopped: "no sign-up" stays true
            $this->assertStringContainsString(e(PrintablesList::consent('en', 'gate')), $html, $path);
        }
        $this->assertStringNotContainsString('pl-gate', $this->get('/')->getContent());   // the magazine's pages have no such box

        // an address: saved as from the box, one mail to confirm, counted; the answer is JSON so the page stays and the print follows
        $this->postJson('/printables/list/', ['email' => 'Dad@Example.com', 'kind' => 'gate', 'lang' => 'en', 'role' => 'parent', 'path' => '/printable-calendar/'])
            ->assertOk()->assertExactJson(['ok' => true]);
        $s = PrintableSubscriber::where('email', 'dad@example.com')->firstOrFail();
        $this->assertSame(['unconfirmed', 'gate', '/printable-calendar/', 'parent', PrintablesList::consent('en', 'gate')], [$s->status, $s->source_kind, $s->source_path, $s->role, $s->consent_text]);
        Notification::assertSentOnDemandTimes(\App\Notifications\PrintablesLink::class, 1);
        $this->assertSame([1, 0], [PrintablesList::sum('gate_join', 7), PrintablesList::sum('join', 7)]);

        // a wrong address: said on the page, nothing saved; the spam trap gets the same "ok" and nothing is saved
        $this->postJson('/printables/list/', ['email' => 'not-an-address', 'kind' => 'gate', 'lang' => 'en', 'path' => '/printable-calendar/'])
            ->assertStatus(422)->assertExactJson(['error' => 'That e-mail address does not look right.']);
        $this->postJson('/printables/list/', ['email' => 'bot@example.com', 'kind' => 'gate', 'lang' => 'en', 'website' => 'x', 'path' => '/printable-calendar/'])->assertOk()->assertExactJson(['ok' => true]);
        $this->assertSame(1, PrintableSubscriber::count());

        // the counter takes the box's own totals
        $this->assertTrue(PrintablesList::count('gate', '/printable-calendar/'));
        $this->assertTrue(PrintablesList::count('gate_skip', '/printable-calendar/'));
        $this->assertSame([1, 1], [PrintablesList::sum('gate', 7), PrintablesList::sum('gate_skip', 7)]);

        // the four Bengali tools that end in a printed sheet ask too, in Bengali; the other Bengali tools do not
        $card = $this->get('/bangla-invitation-card/')->assertOk()->getContent();
        $this->assertStringContainsString('<dialog class="pl-gate" lang="bn"', $card);
        $this->assertStringContainsString('data-pl-gate-skip>না, শুধু ছাপব</button>', $card);
        $this->assertStringNotContainsString('pl-gate', $this->get('/bijoy-converter/')->assertOk()->getContent());

        // Bengali page: Bengali words
        $bn = PrintablesList::gateWords('bn');
        $this->assertSame(['না, শুধু ছাপব', 'যোগ দিয়ে নামান'], [$bn['skip']['print'], $bn['go']['download']]);
    }
}
