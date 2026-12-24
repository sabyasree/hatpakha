<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Enums\Role;
use App\Models\BundleBuyer;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SponsorBooking;
use App\Models\Supporter;
use App\Models\User;
use App\Notifications\PaymentNote;
use App\Support\AdFree;
use App\Support\Bundles;
use App\Support\Handover;
use App\Support\Payments;
use App\Support\Razorpay;
use App\Support\Sponsors;
use App\Support\Supporters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * D473–D477: Razorpay payments. Razorpay itself is a closure here (Razorpay::$fake), the clock is fixed, and nothing
 * is sent. What these guard: the price is the server's; only Razorpay's signature marks a payment paid; the page's
 * answer and the webhook together fulfil exactly once; everything that takes money is hidden without keys; a sponsor
 * place is never sold twice; a bundle opens only with its buyer's key; an ad-free account gets no ads at all.
 */
class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    /** @var array<int, array{0: string, 1: array}> every call "Razorpay" got */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-01-12 10:00:00', 'Asia/Kolkata'));   // a Tuesday
        config(['services.razorpay' => ['key_id' => 'rzp_test_key', 'key_secret' => 'the-secret', 'webhook_secret' => 'hook-secret'], 'services.support.upi' => 'hatpakha@upi']);
        Notification::fake();
        $this->withoutMiddleware(\App\Http\Middleware\PerRouteThrottle::class);   // the limits are the site's own, tested elsewhere
        \App\Models\Page::create(['slug' => 'advertise', 'title' => 'বিজ্ঞাপন ও সহযোগিতা', 'body_html' => '<p>নিচের ফর্মে জানান।</p>', 'status' => 'published']);
        Razorpay::$fake = function (string $method, string $path, array $body) {
            $this->calls[] = [$path, $body];

            return ['id' => match (true) {
                $path === '/orders' => 'order_',
                $path === '/plans' => 'plan_',
                $path === '/subscriptions' => 'sub_',
                str_ends_with($path, '/refund') => 'rfnd_',
                default => 'x_',
            }.(++$this->n)];
        };
    }

    protected function tearDown(): void
    {
        Razorpay::$fake = null;
        Claude::$fake = null;
        Carbon::setTestNow();
        foreach (glob(public_path('media/sponsors/*')) ?: [] as $f) {
            if (filemtime($f) >= time() - 600 && str_contains(basename($f), 'test-')) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private function sign(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId.'|'.$paymentId, 'the-secret');
    }

    private function hook(array $event, ?string $id = null, ?string $secret = 'hook-secret')
    {
        $raw = json_encode($event);

        return $this->call('POST', '/hooks/razorpay/', [], [], [], array_filter([
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $secret ? hash_hmac('sha256', $raw, $secret) : 'wrong', 'HTTP_X_RAZORPAY_EVENT_ID' => $id,
        ]), $raw);
    }

    private function captured(Payment $p, string $paymentId, ?int $amount = null): array
    {
        return ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => $paymentId, 'order_id' => $p->razorpay_order_id, 'amount' => $amount ?? $p->amount_paise]]]];
    }

    private function charged(Supporter $s, string $paymentId): array
    {
        return ['event' => 'subscription.charged', 'payload' => ['subscription' => ['entity' => ['id' => $s->razorpay_subscription_id]], 'payment' => ['entity' => ['id' => $paymentId, 'amount' => $s->amount_paise]]]];
    }

    private function booking(array $over = []): array
    {
        return $over + ['placement' => 'line', 'days' => 7, 'starts_on' => '2027-01-20', 'sponsor' => 'Boipara Books', 'text' => 'নতুন বইয়ের খোঁজ, ঘরে বসে।', 'url' => 'https://example.com/books',
            'contact_name' => 'A Sponsor', 'email' => 'sponsor@example.com', 'phone' => '+91 98300 00000', 'rules' => '1'];
    }

    // ── Plumbing ────────────────────────────────────────────────────────────────────────────────────────────────────

    public function test_everything_that_takes_money_is_hidden_without_keys(): void
    {
        config(['services.razorpay.key_id' => '', 'services.razorpay.key_secret' => '', 'services.razorpay.webhook_secret' => '']);
        $this->assertFalse(Razorpay::enabled());
        $this->get('/printable-bundles/')->assertNotFound();
        $this->post('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'a@example.com'])->assertNotFound();
        $this->post('/pay/supporter/', ['tier' => 'c', 'email' => 'a@example.com'])->assertNotFound();
        $this->post('/pay/adfree/', ['plan' => 'year'])->assertNotFound();
        $this->post('/sponsor/book/', $this->booking())->assertNotFound();
        $this->post('/pay/verify/', [])->assertNotFound();
        $this->hook(['event' => 'payment.captured'])->assertStatus(400);

        $support = $this->get('/pashe-thakun/')->assertOk()->getContent();
        $this->assertStringContainsString('hatpakha@upi', $support, 'The UPI block stays as it was');
        $this->assertStringNotContainsString('data-pay', $support);
        $this->assertStringNotContainsString('id="adfree"', $support);
        $this->assertStringNotContainsString('checkout.razorpay.com', (string) $this->get('/pashe-thakun/')->headers->get('Content-Security-Policy'));
        $advertise = $this->get('/advertise/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-sponsor-book', $advertise);
        $this->assertStringNotContainsString('/printable-bundles', $this->get('/')->getContent().$this->get('/sitemap-pages.xml')->getContent());
        $this->assertSame([], $this->calls, 'Nothing is asked of Razorpay without keys');
    }

    public function test_razorpay_fails_closed(): void
    {
        $this->assertFalse(Razorpay::verifyPayment('order_1', 'pay_1', ''));
        $this->assertFalse(Razorpay::verifyPayment('order_1', 'pay_1', $this->sign('order_2', 'pay_1')));
        $this->assertTrue(Razorpay::verifyPayment('order_1', 'pay_1', $this->sign('order_1', 'pay_1')));
        $this->assertFalse(Razorpay::verifyWebhook('{}', hash_hmac('sha256', '{}', 'other')));
        config(['services.razorpay.webhook_secret' => '']);
        $this->assertFalse(Razorpay::verifyWebhook('{}', hash_hmac('sha256', '{}', '')), 'No webhook secret: every report is refused');
        Razorpay::$fake = fn () => ['error' => ['description' => 'Bad request']];
        $this->assertSame([null, 'Bad request'], Razorpay::order(100, 'r'));
    }

    public function test_the_checkout_pages_alone_may_load_razorpay(): void
    {
        foreach (['/pashe-thakun/', '/advertise/', '/printable-bundles/'] as $path) {
            $r = $this->get($path)->assertOk();
            $csp = (string) $r->headers->get('Content-Security-Policy');
            $this->assertStringContainsString('https://checkout.razorpay.com', $csp, $path);
            $this->assertStringContainsString('https://api.razorpay.com', $csp, $path);
            $this->assertStringContainsString('payment=(self "https://checkout.razorpay.com"', (string) $r->headers->get('Permissions-Policy'), $path);
        }
        $post = $this->makePost(['slug' => 'a-poem']);
        foreach (['/', $post->url(), '/refund-policy/'] as $path) {
            $r = $this->get($path)->assertOk();
            $this->assertStringNotContainsString('razorpay', (string) $r->headers->get('Content-Security-Policy'), $path);
            $this->assertStringNotContainsString('razorpay', (string) $r->headers->get('Permissions-Policy'), $path);
        }
    }

    public function test_the_refund_policy_is_public_and_linked(): void
    {
        $html = $this->get('/refund-policy/')->assertOk()->getContent();
        $this->assertStringContainsString('Operated by Sabyasachi Mondal', $html);
        $this->assertStringContainsString('Ad-free Hatpakha', $html);
        $this->assertStringNotContainsString('GST', $html);
        $this->assertStringContainsString('/refund-policy/', $this->get('/')->getContent());
        $this->assertStringContainsString('/refund-policy/', $this->get('/sitemap-pages.xml')->getContent());
    }

    // ── Bundles ─────────────────────────────────────────────────────────────────────────────────────────────────────

    public function test_bundle_prices_and_sizes_come_from_the_server_and_the_generators(): void
    {
        $this->get('/printable-bundles/')->assertOk();   // the first opening loads the colouring pictures into the test database
        $html = $this->get('/printable-bundles/')->assertOk()->getContent();
        foreach (Bundles::onSale() as $id => $b) {
            $this->assertGreaterThan(0, $b['sheets']);
            $this->assertStringContainsString(number_format($b['sheets']).' printable sheets in '.count($b['packs']), $html, $id);
            $this->assertStringContainsString('Buy for ₹'.Bundles::PRICES[Bundles::BUNDLES[$id]['size']], $html);
        }
        $this->assertSame(['mini' => 29, 'class' => 49, 'big' => 99, 'all' => 149], Bundles::PRICES);
        $this->assertStringContainsString('Every sheet here is also free', $html);
        $this->assertStringContainsString('India only for now', $html);
        $this->assertStringNotContainsString('adsbygoogle', $html);
        $this->assertStringContainsString('/printable-bundles/', $this->get('/sitemap-pages.xml')->getContent());
        $this->assertStringContainsString('Printable bundles (paid)', $html, 'The footer names it as paid');

        // the browser cannot name the price
        $r = $this->postJson('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'Buyer@Example.com', 'amount' => 1, 'amount_paise' => 100])->assertOk();
        $this->assertSame(4900, $r->json('checkout.amount'));
        $this->assertSame(['/orders', 4900], [$this->calls[0][0], $this->calls[0][1]['amount']]);
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $p = Payment::sole();
        $this->assertSame(['bundle', 'kg-maths', 'buyer@example.com', 4900, 'created'], [$p->kind, $p->item, $p->email, $p->amount_paise, $p->status]);
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'nope', 'email' => 'a@example.com'])->assertStatus(422);
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'not-an-address'])->assertStatus(422);
    }

    public function test_a_bundle_is_fulfilled_once_by_the_page_and_the_webhook_together(): void
    {
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'buyer@example.com'])->assertOk();
        $p = Payment::sole();

        // a wrong signature marks nothing paid
        $this->postJson('/pay/verify/', ['razorpay_order_id' => $p->razorpay_order_id, 'razorpay_payment_id' => 'pay_A', 'razorpay_signature' => 'forged'])->assertStatus(422);
        $this->assertSame('created', $p->fresh()->status);
        $this->assertSame(0, BundleBuyer::count());
        Notification::assertNothingSent();

        $ok = ['razorpay_order_id' => $p->razorpay_order_id, 'razorpay_payment_id' => 'pay_A', 'razorpay_signature' => $this->sign($p->razorpay_order_id, 'pay_A')];
        $answer = $this->postJson('/pay/verify/', $ok)->assertOk();
        $buyer = BundleBuyer::sole();
        $this->assertNull($answer->json('next'));
        $this->assertStringNotContainsString($buyer->token, $answer->getContent(), 'The key goes to the address by mail, never to the page that paid');
        $this->assertNotNull($p->fresh()->fulfilled_at);
        $this->assertSame(['paid', 1, 'pay_A'], [$p->fresh()->status, $p->fresh()->receipt_no, $p->fresh()->razorpay_payment_id]);

        // the same answer again, then Razorpay's own report twice: nothing happens a second time
        $this->postJson('/pay/verify/', $ok)->assertOk();
        $this->assertSame('already', $this->hook($this->captured($p, 'pay_A'), 'evt_1')->assertOk()->getContent());
        $this->assertSame('seen', $this->hook($this->captured($p, 'pay_A'), 'evt_1')->assertOk()->getContent());
        $this->assertSame(1, BundleBuyer::count());
        $this->assertSame(1, Payment::where('status', 'paid')->count());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);
        Notification::assertSentOnDemand(PaymentNote::class, function (PaymentNote $note, array $channels, object $to) use ($buyer) {
            $html = (string) $note->toMail($to)->render();

            return $to->routes['mail'] === 'buyer@example.com' && str_contains($html, 'HP-000001') && str_contains($html, $buyer->token) && str_contains($html, '₹49');
        });
    }

    public function test_the_webhook_alone_fulfils_and_checks_signature_and_amount(): void
    {
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'hindi-varnamala', 'email' => 'w@example.com', 'list' => '1'])->assertOk();
        $p = Payment::sole();
        $this->hook($this->captured($p, 'pay_W'), 'evt_bad', null)->assertStatus(400);
        $this->assertSame('created', $p->fresh()->status);
        $this->hook($this->captured($p, 'pay_W', 100), 'evt_small')->assertOk();
        $this->assertSame('created', $p->fresh()->status, 'A smaller amount than our price pays for nothing');
        $this->assertSame('paid', $this->hook($this->captured($p, 'pay_W'), 'evt_ok')->assertOk()->getContent());
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame(1, BundleBuyer::count());
        // the unticked-by-default list box was ticked here: a confirmation is asked for, never a silent subscription
        $this->assertSame(1, \App\Models\PrintableSubscriber::where('email', 'w@example.com')->where('status', 'unconfirmed')->count());
    }

    public function test_a_buyer_page_opens_only_with_its_key_and_is_never_indexed_or_cached(): void
    {
        $p = Payment::create(['kind' => 'bundle', 'item' => 'kg-maths', 'email' => 'buyer@example.com', 'amount_paise' => 4900, 'currency' => 'INR', 'status' => 'created', 'razorpay_order_id' => 'order_k']);
        Payments::paid($p, 'pay_k');
        $buyer = BundleBuyer::sole();

        $this->get('/printable-bundles/mine/')->assertForbidden();
        $this->get('/printable-bundles/mine/?k=wrong')->assertForbidden();
        $this->get('/printable-bundles/mine/?k[]=x')->assertForbidden();
        $r = $this->get('/printable-bundles/mine/?k='.$buyer->token)->assertOk();
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', (string) $r->headers->get('X-Robots-Tag'));
        $html = $r->getContent();
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringNotContainsString('adsbygoogle', $html);
        $this->assertStringContainsString('Kindergarten math', $html);
        $this->assertStringNotContainsString('Download PDF', $html);

        // a set of the bundle opens with the buyer's key; a set of another bundle does not
        $mine = array_key_first(Bundles::get('kg-maths')['packs']);
        $other = array_key_first(Bundles::get('hindi-varnamala')['packs']);
        $this->assertNotNull(Bundles::opens($buyer->token, $mine));
        $this->assertNull(Bundles::opens($buyer->token, $other));
        $this->assertNull(Bundles::opens('wrong', $mine));
        $pack = $this->get(Bundles::packUrl($mine, $buyer))->assertOk();
        $this->assertStringContainsString('Back to your bundles', $pack->getContent());

        // the ready PDF: only once the owner has put one there, and only for a buyer of that bundle
        $this->get('/printable-bundles/pdf/kg-maths/?k='.$buyer->token)->assertNotFound();
        $path = Bundles::pdfPath('kg-maths');
        $had = is_file($path);
        if (! $had) {
            is_dir(dirname($path)) || mkdir(dirname($path), 0750, true);
            file_put_contents($path, "%PDF-1.4\n%test\n");
        }
        try {
            $this->get('/printable-bundles/pdf/kg-maths/?k='.$buyer->token)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->get('/printable-bundles/pdf/kg-maths/?k=wrong')->assertNotFound();
            $this->get('/printable-bundles/pdf/kg-maths/')->assertNotFound();
            $this->assertStringContainsString('Download PDF', $this->get('/printable-bundles/mine/?k='.$buyer->token)->getContent());
        } finally {
            $had || @unlink($path);
        }

        // refunded: the link no longer opens the bundle
        [$ok] = Payments::refund($p->fresh());
        $this->assertTrue($ok);
        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertNull(Bundles::opens($buyer->token, $mine));
        $this->assertStringNotContainsString('Kindergarten math', $this->get('/printable-bundles/mine/?k='.$buyer->token)->getContent());
    }

    // ── Monthly supporters ──────────────────────────────────────────────────────────────────────────────────────────

    public function test_supporter_tiers_and_the_monthly_form(): void
    {
        $this->assertSame(['a' => 19, 'b' => 29, 'c' => 49, 'd' => 99, 'e' => 199], Supporters::TIERS);
        $html = $this->get('/pashe-thakun/')->assertOk()->getContent();
        $this->assertStringContainsString('hatpakha@upi', $html, 'The UPI block is still there');
        foreach (['₹১৯', '₹২৯', '₹৪৯', '₹৯৯', '₹১৯৯'] as $tier) {
            $this->assertStringContainsString($tier, $html);
        }
        $this->assertMatchesRegularExpression('/name="tier" value="c"[^>]*checked/', $html, '₹49 is chosen to begin with');

        $r = $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'S@Example.com', 'name' => '  শুভ   পাঠক ', 'show_name' => '1'])->assertOk();
        $this->assertStringStartsWith('sub_', $r->json('checkout.subscription_id'));
        $this->assertSame(['/plans', 4900], [$this->calls[0][0], $this->calls[0][1]['item']['amount']]);
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'other@example.com'])->assertOk();
        $this->assertSame(1, count(array_filter($this->calls, fn ($c) => $c[0] === '/plans')), 'A plan is made once per amount and kept');
        $this->postJson('/pay/supporter/', ['tier' => 'z', 'email' => 'a@example.com'])->assertStatus(422);
        $s = Supporter::where('email', 's@example.com')->sole();
        $this->assertSame(['created', 4900, true], [$s->status, $s->amount_paise, $s->show_name]);
        $this->assertSame('শুভ পাঠক', $s->name);
        $this->assertNull(Supporters::cleanName('<b>x</b>'), 'A name with markup is no name');
        $this->assertNull(Supporters::cleanName('https://example.com'));
        $this->assertStringNotContainsString($s->name, $this->get('/pashe-thakun/')->getContent(), 'No name before any money');
    }

    public function test_each_monthly_charge_is_one_payment_with_a_receipt_and_a_stop_link(): void
    {
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 's@example.com', 'name' => 'শুভ পাঠক', 'show_name' => '1'])->assertOk();
        $this->postJson('/pay/supporter/', ['tier' => 'a', 'email' => 'quiet@example.com', 'name' => 'গোপন নাম'])->assertOk();
        $s = Supporter::where('email', 's@example.com')->sole();
        $quiet = Supporter::where('email', 'quiet@example.com')->sole();

        // the page's answer (payment|subscription signature), then the webhook for the same charge
        $sig = hash_hmac('sha256', 'pay_m1|'.$s->razorpay_subscription_id, 'the-secret');
        $this->postJson('/pay/verify/', ['razorpay_subscription_id' => $s->razorpay_subscription_id, 'razorpay_payment_id' => 'pay_m1', 'razorpay_signature' => 'forged'])->assertStatus(422);
        $this->assertSame(0, Payment::count());
        $this->postJson('/pay/verify/', ['razorpay_subscription_id' => $s->razorpay_subscription_id, 'razorpay_payment_id' => 'pay_m1', 'razorpay_signature' => $sig])->assertOk();
        $this->assertSame('already', $this->hook($this->charged($s, 'pay_m1'), 'evt_m1')->getContent());
        $this->assertSame(1, Payment::count());
        $this->assertSame(['active', 'supporter', 'paid'], [$s->fresh()->status, Payment::sole()->kind, Payment::sole()->status]);
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);
        $stop = Supporters::stopUrl($s);
        Notification::assertSentOnDemand(PaymentNote::class, fn (PaymentNote $note, array $channels, object $to) => str_contains((string) $note->toMail($to)->render(), e($stop)) || str_contains((string) $note->toMail($to)->render(), $stop));

        // next month: a second payment and a second receipt
        Carbon::setTestNow(Carbon::parse('2027-02-12 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('charged', $this->hook($this->charged($s, 'pay_m2'), 'evt_m2')->getContent());
        $this->assertSame(2, Payment::where('kind', 'supporter')->where('status', 'paid')->count());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 2);

        // the thank-you list: only a name whose box was ticked, and only once money came
        Payments::paid(Payment::create(['kind' => 'supporter', 'item' => 'a', 'ref_id' => $quiet->id, 'email' => $quiet->email, 'amount_paise' => 1900, 'currency' => 'INR', 'status' => 'created', 'razorpay_payment_id' => 'pay_q']), 'pay_q');
        $page = $this->get('/pashe-thakun/')->getContent();
        $this->assertStringContainsString('শুভ পাঠক', $page);
        $this->assertStringNotContainsString('গোপন নাম', $page);

        // the stop link: unsigned is refused; the page alone stops nothing (mail scanners open links); the button stops
        $this->get('/pay/supporter/stop/'.$s->id.'/')->assertForbidden();
        $this->get($stop)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame('active', $s->fresh()->status);
        $this->post($stop)->assertOk();
        $this->assertSame('cancelled', $s->fresh()->status);
        $this->assertContains('/subscriptions/'.$s->razorpay_subscription_id.'/cancel', array_column($this->calls, 0));
        $this->assertStringNotContainsString('শুভ পাঠক', $this->get('/pashe-thakun/')->getContent(), 'A stopped supporter leaves the list');
    }

    public function test_the_monthly_block_hides_itself_when_razorpay_refuses_subscriptions(): void
    {
        Razorpay::$fake = fn (string $method, string $path) => $path === '/plans' ? ['error' => ['description' => 'Subscriptions are not enabled for this account']] : ['id' => 'order_1'];
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 's@example.com'])->assertStatus(503);
        $this->assertFalse(Supporters::available());
        $this->assertSame('Subscriptions are not enabled for this account', Supporters::refusal());
        $html = $this->get('/pashe-thakun/')->assertOk()->getContent();
        $this->assertStringNotContainsString('name="tier"', $html);
        $this->assertStringContainsString('hatpakha@upi', $html);
        $this->assertFalse(AdFree::monthly(), 'Monthly ad-free goes with it');
        $this->assertTrue(AdFree::available(), 'The year is one payment and stays');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        \Livewire\Livewire::test(\App\Filament\Pages\Money::class)->assertSee('Subscriptions are not enabled for this account')->call('retrySubscriptions');
        $this->assertTrue(Supporters::available());
    }

    // ── Sponsor bookings ────────────────────────────────────────────────────────────────────────────────────────────

    public function test_sponsor_prices_are_the_servers_and_the_rules_are_on_the_page(): void
    {
        $this->assertSame([19900, 59900, 29900, 89900, 24900], [Sponsors::price('line', 7), Sponsors::price('line', 30), Sponsors::price('home', 7), Sponsors::price('home', 30), Sponsors::price('letter', 0)]);
        $html = $this->get('/advertise/')->assertOk()->getContent();
        $this->assertStringContainsString('data-sponsor-book', $html);
        foreach (['₹১৯৯', '₹৫৯৯', '₹২৯৯', '₹৮৯৯', '₹২৪৯'] as $price) {
            $this->assertStringContainsString($price, $html);
        }
        $r = $this->postJson('/sponsor/book/', $this->booking(['amount' => 1]))->assertOk();
        $this->assertSame(19900, $r->json('checkout.amount'));
        $b = SponsorBooking::sole();
        $this->assertSame(['unpaid', '2027-01-20', '2027-01-26'], [$b->status, $b->starts_on->toDateString(), $b->ends_on->toDateString()]);

        foreach ([['rules' => ''], ['url' => 'javascript:alert(1)'], ['url' => 'http://example.com'], ['text' => str_repeat('ক', 91)], ['starts_on' => '2027-01-12'], ['days' => 3], ['phone' => 'x']] as $bad) {
            $this->postJson('/sponsor/book/', $this->booking($bad + ['starts_on' => '2027-03-01']))->assertStatus(422);
        }
        $this->assertSame(1, SponsorBooking::count());
    }

    public function test_a_sponsor_place_is_never_sold_twice_for_the_same_days(): void
    {
        $this->postJson('/sponsor/book/', $this->booking())->assertOk();
        // overlapping days, while the first is only held for payment: refused
        $r = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-01-24', 'email' => 'two@example.com']))->assertStatus(409);
        $this->assertSame('starts_on', $r->json('field'));
        $this->assertSame(1, SponsorBooking::count());
        [$none, , $why] = Sponsors::book(['placement' => 'line', 'days' => 7, 'starts_on' => '2027-01-26'] + $this->booking(['email' => 'direct@example.com']));
        $this->assertSame([null, 'taken'], [$none, $why]);
        $this->assertSame('2027-01-13', Sponsors::firstFree('line', 7)->toDateString(), 'The week before the held one is free');
        $this->assertSame('2027-01-27', Sponsors::firstFree('line', 30)->toDateString(), 'Thirty days in a row start after it');
        // the other place is its own calendar; the day after the first ends is free
        $this->assertTrue(Sponsors::free('home', Carbon::parse('2027-01-20'), Carbon::parse('2027-01-26')));
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-01-27', 'email' => 'three@example.com']))->assertOk();
        $this->assertSame(2, SponsorBooking::where('status', 'unpaid')->count());

        // a hold that was never paid lets go after a quarter of an hour
        $this->assertSame(15, Sponsors::HOLD_MINUTES);
        Carbon::setTestNow(Carbon::parse('2027-01-12 10:16:00', 'Asia/Kolkata'));
        $this->assertTrue(Sponsors::free('line', Carbon::parse('2027-01-20'), Carbon::parse('2027-01-26')));
    }

    public function test_a_clear_sponsor_message_goes_live_by_itself_and_ends_by_itself(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        $this->assertArrayHasKey('sponsors', Handover::JOBS);
        $this->assertTrue(Handover::on('sponsors'), 'On unless the owner switches it off');
        Claude::$fake = fn (string $purpose) => $purpose === 'sponsor_screen' ? ['verdict' => 'ok', 'reason' => 'একটি বইয়ের দোকান।'] : null;
        $this->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-01-13']))->assertOk();
        $b = SponsorBooking::sole();
        $p = Payment::sole();
        $this->assertSame('paid', $this->hook($this->captured($p, 'pay_s'), 'evt_s')->getContent());
        $this->assertSame('paid_waiting', $b->fresh()->status);
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);   // "paid"

        $post = $this->makePost(['slug' => 'a-story', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 50).'</p>']);
        $this->assertStringNotContainsString('Boipara Books', $this->get($post->url())->getContent(), 'Paid is not yet live');

        $this->assertSame(1, Handover::sponsors());
        $this->assertSame(['scheduled', 'ok'], [$b->fresh()->status, $b->fresh()->screen]);
        Sponsors::tick();
        $this->assertSame('scheduled', $b->fresh()->status, 'Not before its first day');

        Carbon::setTestNow(Carbon::parse('2027-01-13 00:10:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame('live', $b->fresh()->status);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('Boipara Books', $html);
        $this->assertStringContainsString('সৌজন্যে', $html);
        $go = \App\Http\Controllers\SponsorController::goUrl($b);
        $this->assertMatchesRegularExpression('/<a[^>]+href="'.preg_quote($go, '/').'"[^>]+rel="[^"]*sponsored[^"]*nofollow/', $html, 'The link is the signed, counted one');
        $this->assertStringContainsString('data-sp-until="2027-01-20T00:00:00+05:30"', $html, 'A stale copy takes the block away by itself after the last day');
        $kids = $this->makePost(['slug' => 'kids-poem', 'section_id' => \App\Models\Section::firstOrCreate(['slug' => \App\Models\Section::KIDS], ['name_bn' => 'ছোটদের', 'format' => 'prose'])->id]);
        $this->assertStringNotContainsString('Boipara Books', $this->get($kids->url())->getContent(), 'Never on a children\'s piece');

        // the count beacon
        // the count beacon: a view once a day per visitor; a click only through the signed link, once a day per visitor
        foreach ([1, 2, 3] as $again) {
            $this->postJson('/sponsor/count/', ['b' => $b->id, 'a' => 'view'])->assertSuccessful();
            $this->postJson('/sponsor/count/', ['b' => $b->id, 'a' => 'click'])->assertSuccessful();
        }
        $this->assertSame([1, 0], [$b->fresh()->views, $b->fresh()->clicks], 'The beacon cannot add a click, nor a second view');
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson('/sponsor/count/', ['b' => $b->id, 'a' => 'view'])->assertSuccessful();
        $this->assertSame(2, $b->fresh()->views, 'Another visitor is another view');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get(substr($go, 0, -2).'0/')->assertNotFound();
        $this->get($go)->assertRedirect('https://example.com/books');
        $this->get($go)->assertRedirect('https://example.com/books');
        $this->assertSame(1, $b->fresh()->clicks);

        Carbon::setTestNow(Carbon::parse('2027-01-20 00:10:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame('ended', $b->fresh()->status);
        $this->assertStringNotContainsString('Boipara Books', $this->get($post->url())->getContent());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 3);   // paid, live, ended (with the totals and a link to book again)
    }

    public function test_a_doubtful_sponsor_message_waits_and_only_the_owner_declines_with_a_full_refund(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        $asked = 0;
        Claude::$fake = function (string $purpose, string $user) use (&$asked) {
            $asked++;

            return ['verdict' => str_contains($user, 'দারুণ') ? 'check' : 'ok', 'reason' => 'দাবিটা যাচাই করা যায় না।'];
        };
        $make = function (array $over, string $pay) {
            [$b, $p] = Sponsors::book(['placement' => 'line', 'days' => 7] + $this->booking($over));
            Payments::paid($p, $pay);

            return $b->fresh();
        };
        $doubt = $make(['starts_on' => '2027-01-20', 'text' => 'দারুণ সুযোগ, সবার জন্য।'], 'pay_1');
        $hard = $make(['starts_on' => '2027-02-01', 'text' => 'Best casino bonus today'], 'pay_2');
        $this->assertSame('check', $hard->screen, 'The hard word list holds it before any AI reading');

        $this->assertSame(0, Handover::sponsors());
        $this->assertSame(1, $asked, 'The hard-listed one is never sent to the AI');
        $this->assertSame(['paid_waiting', 'check'], [$doubt->fresh()->status, $doubt->fresh()->screen]);
        $this->assertSame('paid_waiting', $hard->fresh()->status);
        Sponsors::tick();
        Carbon::setTestNow(Carbon::parse('2027-01-21 09:00:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame('paid_waiting', $doubt->fresh()->status, 'Waiting never turns live or declined by itself');
        $this->assertSame(0, Payment::where('status', 'refunded')->count());

        // AI off, or the job switched off: everything waits
        Setting::put('handover.sponsors', '0');
        Claude::$fake = fn () => ['verdict' => 'ok', 'reason' => 'ঠিক আছে।'];
        $fine = $make(['starts_on' => '2027-03-01'], 'pay_3');
        Handover::run();
        $this->assertSame('paid_waiting', $fine->fresh()->status);

        // the desk: on আজকের কাজ, and the owner's two buttons
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        $this->assertTrue(\App\Support\DeskInbox::items()->contains(fn ($r) => $r['key'] === 'sponsors' && $r['group'] === 'today'));
        $desk = \Livewire\Livewire::test(\App\Filament\Pages\SponsorDesk::class)->assertSee('Boipara Books')->assertSee('দাবিটা যাচাই করা যায় না।');
        $desk->call('approve', $fine->id);
        $this->assertSame('scheduled', $fine->fresh()->status);
        $desk->call('decline', $doubt->id);
        $this->assertSame('declined', $doubt->fresh()->status);
        $p = Payment::where('razorpay_payment_id', 'pay_1')->sole();
        $this->assertSame('refunded', $p->status);
        $this->assertContains(['/payments/pay_1/refund', ['amount' => 19900]], $this->calls);
        $this->assertTrue(Sponsors::free('line', Carbon::parse('2027-01-22'), Carbon::parse('2027-01-28')), 'A declined booking frees its days');
    }

    public function test_a_picture_always_waits_for_the_owner_and_is_stored_re_encoded(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        Claude::$fake = fn () => ['verdict' => 'ok', 'reason' => 'ঠিক আছে।'];
        $r = $this->post('/sponsor/book/', $this->booking(['placement' => 'home', 'text' => 'নতুন বইয়ের খোঁজ', 'image' => \Illuminate\Http\UploadedFile::fake()->image('test-card.png', 1400, 800)]), ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(29900, $r->json('checkout.amount'));
        $b = SponsorBooking::sole();
        $file = public_path('media/'.$b->image_path);
        try {
            $this->assertFileExists($file);
            $this->assertLessThanOrEqual(300 * 1024, filesize($file));
            $this->assertContains(getimagesize($file)[2], [IMAGETYPE_JPEG, IMAGETYPE_WEBP]);
            Payments::paid(Payment::sole(), 'pay_img');
            $this->assertSame(0, Handover::sponsors());
            $this->assertSame(['paid_waiting', 'check'], [$b->fresh()->status, $b->fresh()->screen]);
            $bad = \Illuminate\Http\UploadedFile::fake()->createWithContent('test-x.png', '<?php echo 1;');
            $this->post('/sponsor/book/', $this->booking(['placement' => 'home', 'starts_on' => '2027-03-01', 'image' => $bad]), ['Accept' => 'application/json'])->assertStatus(422);
        } finally {
            @unlink($file);
        }
    }

    // ── Ad-free (D477) ──────────────────────────────────────────────────────────────────────────────────────────────

    public function test_the_year_shows_what_it_saves_counted_from_the_two_prices(): void
    {
        $this->assertSame(['month' => 29, 'year' => 299], AdFree::PRICES);
        $s = AdFree::saving();
        $this->assertSame([12 * AdFree::PRICES['month'], AdFree::PRICES['year'], 12 * AdFree::PRICES['month'] - AdFree::PRICES['year']], [$s['full'], $s['year'], $s['save']]);
        $this->assertSame([348, 49, 14], [$s['full'], $s['save'], $s['percent']]);
        $html = $this->get('/pashe-thakun/')->assertOk()->getContent();
        $bn = fn (int $n) => \App\Support\Bn::num((string) $n);
        $this->assertStringContainsString('data-ad-free-saving', $html);
        $this->assertMatchesRegularExpression('/<s[^>]*aria-hidden="true"[^>]*>₹'.$bn($s['full']).'<\/s>/u', $html, 'The struck-through price is for the eye');
        $this->assertMatchesRegularExpression('/<span class="sr-only">আগে ₹'.$bn($s['full']).', এখন<\/span>\s*₹'.$bn($s['year']).'/u', $html, 'and read out as "was, now"');
        $this->assertStringContainsString('₹'.$bn($s['save']).' সাশ্রয়', $html);
        $this->assertStringContainsString($bn($s['percent']).'%', $html);
    }

    public function test_ad_free_belongs_to_an_account_and_a_guest_is_sent_to_sign_in(): void
    {
        $r = $this->postJson('/pay/adfree/', ['plan' => 'year'])->assertStatus(401);
        $this->assertStringContainsString('/login/?next=', $r->json('next'));
        $this->assertSame(0, Payment::count());
        $this->assertStringContainsString('/login/?next=', $this->get('/pashe-thakun/')->getContent());
        $this->actingAs(User::factory()->create());
        $this->postJson('/pay/adfree/', ['plan' => 'week'])->assertStatus(422);
    }

    public function test_a_year_of_ad_free_is_given_once_by_verify_and_webhook_and_ends_after_the_year(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com']);
        $this->actingAs($user);
        $r = $this->postJson('/pay/adfree/', ['plan' => 'year', 'amount' => 1])->assertOk();
        $this->assertSame(29900, $r->json('checkout.amount'));
        $p = Payment::sole();
        $this->assertFalse(AdFree::free($user->fresh()));
        $this->postJson('/pay/verify/', ['razorpay_order_id' => $p->razorpay_order_id, 'razorpay_payment_id' => 'pay_y', 'razorpay_signature' => $this->sign($p->razorpay_order_id, 'pay_y')])->assertOk();
        $until = $user->fresh()->ad_free_until;
        $this->assertSame('2028-01-12', $until->timezone('Asia/Kolkata')->toDateString());
        $this->assertSame('already', $this->hook($this->captured($p, 'pay_y'), 'evt_y')->getContent());
        $this->assertTrue($until->equalTo($user->fresh()->ad_free_until), 'The second report adds no second year');
        $this->assertSame('yearly', $user->fresh()->ad_free_source);
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);
        $this->assertSame([], array_values(array_filter($this->calls, fn ($c) => $c[0] === '/subscriptions')), 'A year is one payment: no mandate');

        // a week before the end: one reminder with the link to renew, never a second
        Carbon::setTestNow(Carbon::parse('2028-01-06 10:00:00', 'Asia/Kolkata'));
        $this->assertSame(1, AdFree::remind());
        $this->assertSame(0, AdFree::remind());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 2);
        $this->assertTrue(AdFree::free($user->fresh()));

        Carbon::setTestNow(Carbon::parse('2028-01-12 10:00:01', 'Asia/Kolkata'));
        $this->assertFalse(AdFree::free($user->fresh()), 'Nothing renews by itself: after the year the ads return');
    }

    public function test_monthly_ad_free_follows_the_charges_and_ends_at_the_paid_through_date(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com']);
        $this->actingAs($user);
        $r = $this->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk();
        $s = Supporter::sole();
        $this->assertSame(['adfree', 2900, $user->id, $r->json('checkout.subscription_id')], [$s->kind, $s->amount_paise, $s->user_id, $s->razorpay_subscription_id]);
        $this->assertFalse(AdFree::free($user->fresh()), 'Starting the form gives nothing');

        $sig = hash_hmac('sha256', 'pay_a1|'.$s->razorpay_subscription_id, 'the-secret');
        $this->postJson('/pay/verify/', ['razorpay_subscription_id' => $s->razorpay_subscription_id, 'razorpay_payment_id' => 'pay_a1', 'razorpay_signature' => $sig])->assertOk();
        $this->assertSame('already', $this->hook($this->charged($s, 'pay_a1'), 'evt_a1')->getContent());
        $this->assertSame(1, Payment::count());
        $this->assertSame(['adfree', 'month'], [Payment::sole()->kind, Payment::sole()->item]);
        $this->assertSame('2027-02-15', $user->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString(), 'A month and three days of grace');
        $this->assertSame('monthly', $user->fresh()->ad_free_source);
        $this->assertStringContainsString('data-account-ad-free', $account = $this->actingAs($user->fresh())->get('/account/settings/')->assertOk()->getContent());
        $this->assertStringContainsString('/pay/supporter/stop/'.$s->id, $account);

        // next month's charge extends it; then Razorpay cannot take the money, and later the mandate is cancelled
        Carbon::setTestNow(Carbon::parse('2027-02-12 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('charged', $this->hook($this->charged($s, 'pay_a2'), 'evt_a2')->getContent());
        $this->assertSame('2027-03-15', $user->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString());
        $sub = ['payload' => ['subscription' => ['entity' => ['id' => $s->razorpay_subscription_id]]]];
        Carbon::setTestNow(Carbon::parse('2027-03-12 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('halted', $this->hook(['event' => 'subscription.halted'] + $sub, 'evt_h')->getContent());
        $this->assertSame('halted', $s->fresh()->status);
        $this->assertTrue(AdFree::free($user->fresh()), 'Still inside what was paid for');
        $this->assertSame('cancelled', $this->hook(['event' => 'subscription.cancelled'] + $sub, 'evt_c')->getContent());
        $this->assertTrue(AdFree::free($user->fresh()));
        Carbon::setTestNow(Carbon::parse('2027-03-15 10:00:01', 'Asia/Kolkata'));
        $this->assertFalse(AdFree::free($user->fresh()), 'Ends at the paid-through date');
    }

    public function test_a_supporter_from_29_rupees_reads_without_ads_and_19_does_not(): void
    {
        $big = User::factory()->create(['email' => 'big@example.com']);
        $small = User::factory()->create(['email' => 'small@example.com']);
        $this->actingAs($big)->postJson('/pay/supporter/', ['tier' => 'b', 'email' => 'big@example.com'])->assertOk();
        $this->actingAs($small)->postJson('/pay/supporter/', ['tier' => 'a', 'email' => 'small@example.com'])->assertOk();
        foreach (Supporter::all() as $i => $s) {
            $this->assertSame('charged', $this->hook($this->charged($s, 'pay_t'.$i), 'evt_t'.$i)->getContent());
        }
        $this->assertTrue(AdFree::free($big->fresh()));
        $this->assertSame('supporter', $big->fresh()->ad_free_source);
        $this->assertFalse(AdFree::free($small->fresh()), '₹19 is support only');
        $this->assertSame(29, AdFree::SUPPORT_MIN);
    }

    public function test_someone_who_paid_signed_out_gets_ad_free_when_the_verified_address_signs_in(): void
    {
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'Later@Example.com'])->assertOk();
        $s = Supporter::sole();
        $this->assertNull($s->user_id);
        $this->hook($this->charged($s, 'pay_l'), 'evt_l')->assertOk();

        // an account with that address that never proved it gets nothing
        $unproved = User::factory()->unverified()->create(['email' => 'later@example.com']);
        event(new \Illuminate\Auth\Events\Login('web', $unproved, false));
        $this->assertFalse(AdFree::free($unproved->fresh()));
        $this->assertNull($s->fresh()->user_id);

        $unproved->forceFill(['email_verified_at' => now()])->save();
        event(new \Illuminate\Auth\Events\Login('web', $unproved->fresh(), false));
        $this->assertTrue(AdFree::free($unproved->fresh()));
        $this->assertSame($unproved->id, $s->fresh()->user_id);
        $this->assertSame('2027-02-15', $unproved->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString());
    }

    public function test_an_ad_free_account_gets_no_ads_of_any_kind_and_guests_still_do(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'home_3' => '8', 'article' => '3', 'article_2' => '4', 'sidebar' => '5', 'list' => '6', 'tool' => '9', 'game' => '10']]);
        $this->asLiveSite();
        $post = $this->makePost(['slug' => 'a-story', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 50).'</p>']);
        // a sponsor line that is live today
        [$b, $p] = Sponsors::book(['placement' => 'line', 'days' => 7] + $this->booking(['starts_on' => '2027-01-13']));
        Payments::paid($p, 'pay_live');
        $b->forceFill(['status' => 'live', 'starts_on' => '2027-01-12', 'ends_on' => '2027-01-18'])->save();
        Sponsors::forget();

        $pages = ['home' => '/', 'piece' => $post->url(), 'tool' => '/tools/', 'kids printable' => '/kids/', 'game' => '/khela/'];
        $marks = ['adsbygoogle', 'pagead2.googlesyndication.com', 'googletagservices', 'fundingchoicesmessages', 'data-ad-slot', 'hp-ad-pending', 'data-sponsor', 'Boipara Books'];

        $guest = '';
        foreach ($pages as $name => $path) {
            $r = $this->get($path)->assertOk();
            $guest .= $r->getContent();
        }
        $this->assertStringContainsString('adsbygoogle', $guest, 'Guests still carry ads');
        $this->assertStringContainsString('pagead2.googlesyndication.com', $guest);
        $this->assertStringContainsString('Boipara Books', $guest, 'and the sponsor line');
        $guestPiece = $this->get($post->url());
        $this->assertStringContainsString('data-ad-slot="3"', $guestPiece->getContent());
        $this->assertStringContainsString('public', (string) $guestPiece->headers->get('Cache-Control'));

        $reader = User::factory()->create(['ad_free_until' => now()->addDays(20), 'ad_free_source' => 'yearly']);
        $this->actingAs($reader);
        foreach ($pages as $name => $path) {
            $r = $this->get($path)->assertOk();
            $html = $r->getContent();
            foreach ($marks as $mark) {
                $this->assertStringNotContainsString($mark, $html, $name.': an ad-free account must not get "'.$mark.'"');
            }
            $cache = (string) $r->headers->get('Cache-Control');
            $this->assertStringNotContainsString('public', $cache, $name.': an ad-free page is never kept by a shared cache');
            $this->assertStringNotContainsString('s-maxage', $cache, $name);
        }
        $this->assertStringNotContainsString('data-ad-free-nudge', $this->get($post->url())->getContent(), 'No offer to someone who already has it');

        // the day it runs out, the same account gets ads again
        Carbon::setTestNow(Carbon::parse('2027-02-02 10:00:00', 'Asia/Kolkata'));
        $this->assertStringContainsString('adsbygoogle', $this->get($post->url())->getContent());
    }

    // ── /desk ───────────────────────────────────────────────────────────────────────────────────────────────────────

    public function test_the_money_pages_are_for_admins_and_show_the_figures(): void
    {
        $this->assertFalse((fn () => $this->actingAs(User::factory()->create(['role' => Role::Editor])))() === null);
        $this->assertFalse(\App\Filament\Pages\Money::canAccess());
        $this->assertFalse(\App\Filament\Pages\SponsorDesk::canAccess());

        $p = Payment::create(['kind' => 'bundle', 'item' => 'kg-maths', 'email' => 'buyer@example.com', 'amount_paise' => 4900, 'currency' => 'INR', 'status' => 'created', 'razorpay_order_id' => 'order_d']);
        Payments::paid($p, 'pay_d');
        $old = Payment::create(['kind' => 'adfree', 'item' => 'year', 'email' => 'old@example.com', 'amount_paise' => 29900, 'currency' => 'INR', 'status' => 'paid', 'razorpay_order_id' => 'order_o', 'razorpay_payment_id' => 'pay_o',
            'receipt_no' => 77, 'paid_at' => Carbon::parse('2026-12-31 23:00:00', 'Asia/Kolkata')->utc()]);
        Supporter::create(['kind' => 'support', 'email' => 'h@example.com', 'tier' => 'c', 'amount_paise' => 4900, 'razorpay_subscription_id' => 'sub_h', 'status' => 'halted', 'token' => 't1']);
        $t = Payments::totals();
        $this->assertSame([4900, 4900, 0, 29900], [$t['bundle']['month'], $t['bundle']['all'], $t['adfree']['month'], $t['adfree']['all']], 'The month is the Indian month');

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        $this->assertTrue(\App\Filament\Pages\Money::canAccess());
        $this->assertSame(['sponsors' => 0, 'halted' => 1, 'late' => 0, 'stuck' => 0, 'partial' => 0], \App\Filament\Pages\Money::needs());
        $page = \Livewire\Livewire::test(\App\Filament\Pages\Money::class)
            ->assertSee('HP-000001')->assertSee('buyer@example.com')->assertSee('old@example.com')->assertSee('₹৪৯')->assertSee('₹২৯৯')
            ->assertDontSee('RAZORPAY_KEY_ID=')
            ->assertSee(Payments::webhookUrl());
        // search by e-mail and by receipt number
        $page->set('q', 'old@')->assertSee('old@example.com')->assertDontSee('buyer@example.com');
        $page->set('q', 'HP-000001')->assertSee('buyer@example.com')->assertDontSee('old@example.com');
        $page->set('q', '');

        // by hand: an account without ads, and back; both in the audit log
        $reader = User::factory()->create(['email' => 'gift@example.com']);
        $page->set('grantEmail', 'Gift@Example.com')->set('grantDays', 30)->call('grant');
        $this->assertTrue(AdFree::free($reader->fresh()));
        $this->assertSame('desk', $reader->fresh()->ad_free_source);
        $page->call('endAdFree', $reader->id);
        $this->assertFalse(AdFree::free($reader->fresh()));
        $this->assertSame(1, \App\Models\AuditLog::where('action', 'adfree.granted')->count());
        $this->assertSame(1, \App\Models\AuditLog::where('action', 'adfree.ended')->count());

        // a bundle off sale leaves the public page; the refund button refunds
        $page->call('toggleBundle', 'kg-maths');
        $this->assertArrayNotHasKey('kg-maths', Bundles::onSale());
        $page->call('toggleBundle', 'kg-maths');
        $page->call('refund', $p->id);
        $this->assertSame('refunded', $p->fresh()->status);

        // the accountant's file
        $csv = $page->call('export')->effects['download']['content'] ?? null;
        $this->assertNotNull($csv);
        $csv = base64_decode($csv);
        $this->assertStringContainsString('receipt_no,date_ist,kind', $csv);
        $this->assertStringContainsString('HP-000077,"2026-12-31 23:00",adfree', $csv);
        $this->assertStringContainsString('pay_d', $csv);

        // without keys the page says exactly what to add
        config(['services.razorpay.key_id' => '', 'services.razorpay.key_secret' => '', 'services.razorpay.webhook_secret' => '']);
        \Livewire\Livewire::test(\App\Filament\Pages\Money::class)->assertSee('RAZORPAY_KEY_ID=')->assertSee('RAZORPAY_KEY_SECRET=')->assertSee('RAZORPAY_WEBHOOK_SECRET=')
            ->assertSee('/hooks/razorpay/')->assertSee('subscription.charged');
    }

    // ── Review fixes (2026-12-24) ───────────────────────────────────────────────────────────────────────────────────

    /** The address at checkout is typed, never proved: the page that paid never gets the key, which opens every bundle of that address. */
    public function test_the_buyer_key_goes_by_mail_and_never_to_the_page_that_paid(): void
    {
        $pay = function (string $bundle, string $payId) {
            $this->postJson('/printable-bundles/buy/', ['bundle' => $bundle, 'email' => 'Teacher@Example.com'])->assertOk();
            $p = Payment::latest('id')->first();

            return [$p, $this->postJson('/pay/verify/', ['razorpay_order_id' => $p->razorpay_order_id, 'razorpay_payment_id' => $payId, 'razorpay_signature' => $this->sign($p->razorpay_order_id, $payId)])->assertOk()];
        };
        [, $first] = $pay('all-in-one', 'pay_first');
        $token = BundleBuyer::sole()->token;
        // someone else types the same address and pays for the cheapest bundle
        [$p, $second] = $pay('bengali-borno', 'pay_second');
        $this->assertSame('paid', $p->fresh()->status);
        foreach ([$first, $second] as $answer) {
            $this->assertNull($answer->json('next'));
            $this->assertStringNotContainsString($token, $answer->getContent());
            $this->assertStringContainsString('e-mail', (string) $answer->json('message'));
        }
        Notification::assertSentOnDemandTimes(PaymentNote::class, 2);
        Notification::assertSentOnDemand(PaymentNote::class, fn (PaymentNote $note, array $channels, object $to) => $to->routes['mail'] === 'teacher@example.com'
            && str_contains((string) $note->toMail($to)->render(), $token.'#bengali-borno'));
    }

    public function test_a_refunded_month_or_year_takes_back_only_what_it_gave(): void
    {
        $refund = fn (string $payId, string $evt) => $this->hook(['event' => 'refund.processed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_'.$payId, 'payment_id' => $payId]]]], $evt)->getContent();

        // monthly: two months paid, the second refunded: paid up to the first month only; the first refunded too: ads now
        $user = User::factory()->create(['email' => 'month@example.com']);
        $this->actingAs($user)->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk();
        $s = Supporter::sole();
        $this->assertSame('charged', $this->hook($this->charged($s, 'pay_r1'), 'evt_r1')->getContent());
        Carbon::setTestNow(Carbon::parse('2027-02-10 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('charged', $this->hook($this->charged($s, 'pay_r2'), 'evt_r2')->getContent());
        $this->assertSame('2027-03-13', $user->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString());
        $this->assertSame('refunded', $refund('pay_r2', 'evt_rf2'));
        $this->assertSame('2027-02-15', $user->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString(), 'The first month is still paid for');
        $this->assertSame('ignored', $refund('pay_r2', 'evt_rf2b'), 'A refund is taken once');
        $this->assertSame('refunded', $refund('pay_r1', 'evt_rf1'));
        $this->assertFalse(AdFree::free($user->fresh()), 'No paid month left: the ads return');

        // a supporter from ₹29: the refund of the only month ends the thank-you too
        $giver = User::factory()->create(['email' => 'giver@example.com']);
        $this->actingAs($giver)->postJson('/pay/supporter/', ['tier' => 'b', 'email' => 'giver@example.com'])->assertOk();
        $this->hook($this->charged(Supporter::latest('id')->first(), 'pay_g1'), 'evt_g1')->assertOk();
        $this->assertTrue(AdFree::free($giver->fresh()));
        $this->assertSame('refunded', $refund('pay_g1', 'evt_rg1'));
        $this->assertFalse(AdFree::free($giver->fresh()));

        // yearly: a second year bought on top of the first, then refunded: the first year stays
        $reader = User::factory()->create(['email' => 'year@example.com']);
        $this->actingAs($reader);
        foreach (['pay_y1', 'pay_y2'] as $payId) {
            $this->postJson('/pay/adfree/', ['plan' => 'year'])->assertOk();
            $p = Payment::latest('id')->first();
            $this->postJson('/pay/verify/', ['razorpay_order_id' => $p->razorpay_order_id, 'razorpay_payment_id' => $payId, 'razorpay_signature' => $this->sign($p->razorpay_order_id, $payId)])->assertOk();
        }
        $this->assertSame('2029-02-09', $reader->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString());
        $this->assertSame('refunded', $refund('pay_y2', 'evt_ry2'));
        $this->assertSame('2028-02-10', $reader->fresh()->ad_free_until->timezone('Asia/Kolkata')->toDateString(), 'Only the refunded year is taken off');
        $this->assertSame('refunded', $refund('pay_y1', 'evt_ry1'));
        $this->assertFalse(AdFree::free($reader->fresh()));
    }

    /** D476: a name is on the public list only once money has come: an authorised mandate alone is not money. */
    public function test_a_name_is_on_the_thank_you_list_only_after_a_charge(): void
    {
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'n@example.com', 'name' => 'অপেক্ষার নাম', 'show_name' => '1'])->assertOk();
        $s = Supporter::sole();
        $this->assertSame('active', $this->hook(['event' => 'subscription.authenticated', 'payload' => ['subscription' => ['entity' => ['id' => $s->razorpay_subscription_id]]]], 'evt_auth')->getContent());
        $this->assertSame('active', $s->fresh()->status);
        $this->assertSame([], Supporters::names());
        $this->hook($this->charged($s, 'pay_n1'), 'evt_n1')->assertOk();
        $this->assertSame(['অপেক্ষার নাম'], Supporters::names());
    }

    public function test_only_not_switched_on_hides_the_monthly_blocks_and_a_form_sent_again_reuses_its_subscription(): void
    {
        $this->assertTrue(Supporters::notEnabled('Subscriptions are not enabled for this account'));
        $this->assertTrue(Supporters::notEnabled('The subscription feature is not activated for the merchant'));
        foreach (['HTTP 500', 'HTTP 429', 'Too many requests', 'The server encountered an error', 'Razorpay did not answer (ConnectionException)', 'The amount is not allowed', null] as $passing) {
            $this->assertFalse(Supporters::notEnabled($passing), (string) $passing);
        }

        // a passing trouble at Razorpay: this visitor is asked to try again, the blocks stay for everyone, the error is kept
        $before = \App\Models\SiteError::count();
        Razorpay::$fake = fn (string $method, string $path) => ['error' => ['description' => 'Too many requests']];
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 's@example.com'])->assertStatus(503);
        $this->assertTrue(Supporters::available());
        $this->assertNull(Supporters::refusal());
        $this->assertSame($before + 1, \App\Models\SiteError::count());
        $this->assertStringContainsString('name="tier"', $this->get('/pashe-thakun/')->assertOk()->getContent());

        // the same form sent three times: one subscription at Razorpay, one row
        $made = 0;
        Razorpay::$fake = function (string $method, string $path) use (&$made) {
            $path === '/subscriptions' && $made++;

            return ['id' => ($path === '/plans' ? 'plan_' : 'sub_').$path.$made];
        };
        $ids = [];
        foreach ([1, 2, 3] as $again) {
            $ids[] = $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'S@example.com', 'name' => 'নাম '.['এক', 'দুই', 'তিন'][$again - 1], 'show_name' => '1'])->assertOk()->json('checkout.subscription_id');
        }
        $this->assertSame([1, 1, 1], [$made, count(array_unique($ids)), Supporter::count()]);
        $this->assertSame('নাম তিন', Supporter::sole()->name, 'The last form\'s words count');
        $this->postJson('/pay/supporter/', ['tier' => 'd', 'email' => 's@example.com'])->assertOk();
        $this->assertSame(2, $made, 'Another amount is another subscription');
        $user = User::factory()->create(['email' => 'reader@example.com']);
        $this->actingAs($user);
        $a = $this->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk()->json('checkout.subscription_id');
        $this->assertSame($a, $this->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk()->json('checkout.subscription_id'));
        $this->assertSame(3, $made);
        Carbon::setTestNow(Carbon::parse('2027-01-12 10:31:00', 'Asia/Kolkata'));
        $this->assertNotSame($a, $this->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk()->json('checkout.subscription_id'), 'After half an hour a new one');

        // the ad-free form has the same two guards as the other pay forms
        $this->postJson('/pay/adfree/', ['plan' => 'year', 'website' => 'http://spam.example'])->assertStatus(422);
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret' => 'secret']);
        $count = Payment::count();
        $this->postJson('/pay/adfree/', ['plan' => 'year'])->assertStatus(422);
        $this->postJson('/pay/supporter/', ['tier' => 'c', 'email' => 'x@example.com'])->assertStatus(422);
        $this->assertSame($count, Payment::count());
        $this->assertStringContainsString('cf-turnstile', $this->get('/pashe-thakun/')->assertOk()->getContent());
    }

    public function test_a_payment_whose_hand_over_failed_stays_paid_and_is_tried_again(): void
    {
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'buyer@example.com'])->assertOk();
        $p = Payment::sole();
        $before = \App\Models\SiteError::count();
        BundleBuyer::creating(fn () => throw new \RuntimeException('the table is away'));
        try {
            $this->assertSame('paid', $this->hook($this->captured($p, 'pay_f'), 'evt_f')->assertOk()->getContent());
            $this->assertSame(['paid', null, 1], [$p->fresh()->status, $p->fresh()->fulfilled_at, $p->fresh()->fulfil_tries], 'The money is in; the hand-over is not');
            $this->assertSame($before + 1, \App\Models\SiteError::count());
            Notification::assertNothingSent();
            $this->assertSame(0, Payments::retryUnfulfilled(), 'Not within the minute it was paid in');

            // every ten minutes, a few tries, then it waits for the owner
            for ($try = 2; $try <= Payments::FULFIL_TRIES; $try++) {
                Carbon::setTestNow(Carbon::parse('2027-01-12 10:00:00', 'Asia/Kolkata')->addMinutes(10 * $try));
                $this->assertSame(0, Payments::retryUnfulfilled());
            }
            $this->assertSame(Payments::FULFIL_TRIES, $p->fresh()->fulfil_tries);
            Carbon::setTestNow(Carbon::parse('2027-01-12 12:00:00', 'Asia/Kolkata'));
            Payments::retryUnfulfilled();
            $this->assertSame(Payments::FULFIL_TRIES, $p->fresh()->fulfil_tries, 'No more tries by itself');
            $this->actingAs(User::factory()->create(['role' => Role::Admin]));
            $this->assertSame(1, \App\Filament\Pages\Money::needs()['stuck']);
            $page = \Livewire\Livewire::test(\App\Filament\Pages\Money::class)->call('retryFulfil', $p->id);
            $this->assertNull($p->fresh()->fulfilled_at);
        } finally {
            BundleBuyer::flushEventListeners();
        }
        // the trouble is over: the owner's click (or, before the tries ran out, the job) hands it over, once
        $page->call('retryFulfil', $p->id);
        $this->assertNotNull($p->fresh()->fulfilled_at);
        $this->assertSame(0, \App\Filament\Pages\Money::needs()['stuck']);
        $this->assertSame(1, BundleBuyer::count());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);
        $this->assertSame(0, Payments::retryUnfulfilled());
        Notification::assertSentOnDemandTimes(PaymentNote::class, 1);

        // the job itself hands over one that failed once
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'hindi-varnamala', 'email' => 'second@example.com'])->assertOk();
        $q = Payment::latest('id')->first();
        BundleBuyer::creating(fn () => throw new \RuntimeException('away again'));
        Payments::paid($q, 'pay_f2');
        BundleBuyer::flushEventListeners();
        Carbon::setTestNow(Carbon::parse('2027-01-12 12:10:00', 'Asia/Kolkata'));
        $this->assertSame(1, Payments::retryUnfulfilled());
        $this->assertNotNull($q->fresh()->fulfilled_at);
        $this->assertContains('payments hand-over retry', collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map->description->all());
    }

    public function test_one_unpaid_hold_per_sender_and_address_and_a_late_payment_waits_for_the_owner(): void
    {
        // the same sender sends the form again with other days: the earlier hold lets go, kept as "expired"
        $this->postJson('/sponsor/book/', $this->booking())->assertOk();
        $first = SponsorBooking::sole();
        $firstPay = Payment::sole();
        $this->assertNotNull($first->ip_hash);
        $this->assertStringNotContainsString('127.0.0.1', (string) $first->ip_hash);
        $this->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-02-10', 'email' => 'other@example.com']))->assertOk();
        $this->assertSame(['expired', null], [$first->fresh()->status, $first->fresh()->ip_hash]);
        $this->assertSame(1, SponsorBooking::where('status', 'unpaid')->count());
        // another sender typing an address that already holds a place is refused, and that hold stays
        $r = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-03-10', 'email' => 'Other@example.com']))->assertStatus(409);
        $this->assertSame('email', $r->json('field'));
        $this->assertSame(1, SponsorBooking::where('status', 'unpaid')->count());
        $this->assertSame(840, $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->postJson('/sponsor/book/', $this->booking(['starts_on' => '2027-04-01', 'email' => 'third@example.com']))->assertOk()->json('checkout.timeout'));

        // time runs out: the holds become "expired" and stay a month; the days are free again
        Carbon::setTestNow(Carbon::parse('2027-01-12 10:20:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame([3, 0], [SponsorBooking::where('status', 'expired')->count(), SponsorBooking::where('status', 'unpaid')->count()]);
        $this->assertSame(0, SponsorBooking::whereNotNull('ip_hash')->count());
        $this->assertTrue(Sponsors::free('line', Carbon::parse('2027-01-20'), Carbon::parse('2027-01-26')));

        // someone else takes the first one's days and pays; then the first one's money comes after all
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        Claude::$fake = fn () => ['verdict' => 'ok', 'reason' => 'ঠিক আছে।'];
        [$taker, $takerPay] = Sponsors::book(['placement' => 'line', 'days' => 7] + $this->booking(['email' => 'taker@example.com']));
        Payments::paid($takerPay, 'pay_taker');
        $this->assertSame('paid', $this->hook($this->captured($firstPay, 'pay_late'), 'evt_late')->getContent());
        $this->assertSame(['paid_late', 'check'], [$first->fresh()->status, $first->fresh()->screen]);
        $this->assertNotNull($firstPay->fresh()->fulfilled_at);
        Handover::run();
        Sponsors::tick();
        Carbon::setTestNow(Carbon::parse('2027-01-21 09:00:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame('paid_late', $first->fresh()->status, 'Never live by itself');
        $this->assertSame('live', $taker->fresh()->status);
        $this->assertFalse(Sponsors::approve($first->fresh(), null));

        // the desk: under "needs you", with two actions
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        $this->assertSame(1, \App\Filament\Pages\Money::needs()['late']);
        $this->assertTrue(\App\Support\DeskInbox::items()->contains(fn ($r) => $r['key'] === 'sponsors'));
        $desk = \Livewire\Livewire::test(\App\Filament\Pages\SponsorDesk::class)->assertSee('Boipara Books')->assertDontSee('third@example.com');
        $desk->call('nextFree', $first->id);
        $this->assertSame(['scheduled', '2027-01-27', '2027-02-02'], [$first->fresh()->status, $first->fresh()->starts_on->toDateString(), $first->fresh()->ends_on->toDateString()], 'The first free week after the running one');
        $this->assertSame(0, \App\Filament\Pages\Money::needs()['late']);

        // the other action: decline and refund
        $second = SponsorBooking::where('email', 'other@example.com')->sole();
        Payments::paid(Payment::where('ref_id', $second->id)->where('kind', 'sponsor')->sole(), 'pay_late2');
        $this->assertSame('paid_late', $second->fresh()->status);
        $desk->call('decline', $second->id);
        $this->assertSame('declined', $second->fresh()->status);
        $this->assertSame('refunded', Payment::where('razorpay_payment_id', 'pay_late2')->sole()->status);

        // a month on, the unpaid ones that never paid are removed
        Carbon::setTestNow(Carbon::parse('2027-02-20 09:00:00', 'Asia/Kolkata'));
        Sponsors::tick();
        $this->assertSame(0, SponsorBooking::where('status', 'expired')->count());
    }

    public function test_a_part_refund_takes_nothing_back_and_a_desk_refund_of_a_month_stops_the_subscription(): void
    {
        // a part sent back from Razorpay's dashboard: still paid, noted, the bundle still opens, the owner looks
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'kg-maths', 'email' => 'buyer@example.com'])->assertOk();
        $p = Payment::sole();
        Payments::paid($p, 'pay_p');
        $part = fn (int $amount, ?int $total, string $evt, string $rfnd) => $this->hook(['event' => 'refund.processed', 'payload' => [
            'refund' => ['entity' => ['id' => $rfnd, 'payment_id' => 'pay_p', 'amount' => $amount]],
            'payment' => ['entity' => array_filter(['id' => 'pay_p', 'amount' => 4900, 'amount_refunded' => $total])]]], $evt)->getContent();
        $this->assertSame('partial', $part(1000, 1000, 'evt_p1', 'rfnd_a'));
        $this->assertSame(['paid', 1000], [$p->fresh()->status, $p->fresh()->refunded_paise]);
        $this->assertSame(['kg-maths'], Bundles::bought(BundleBuyer::sole()));
        $this->assertSame('partial', $part(500, null, 'evt_p2', 'rfnd_b'), 'Without Razorpay\'s total the parts are added');
        $this->assertSame(1500, $p->fresh()->refunded_paise);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        $this->assertSame(1, \App\Filament\Pages\Money::needs()['partial']);
        $page = \Livewire\Livewire::test(\App\Filament\Pages\Money::class)->call('seenPartRefund', $p->id);
        $this->assertSame(0, \App\Filament\Pages\Money::needs()['partial']);
        $this->assertSame('paid', $p->fresh()->status);
        // the owner sends the rest back: only what is left, and now the bundle closes
        $page->call('refund', $p->id);
        $this->assertContains(['/payments/pay_p/refund', ['amount' => 3400]], $this->calls);
        $this->assertSame(['refunded', 4900], [$p->fresh()->status, $p->fresh()->refunded_paise]);
        $this->assertSame([], Bundles::bought(BundleBuyer::sole()));
        $page->call('refund', $p->id);
        $this->assertCount(1, array_filter($this->calls, fn ($c) => $c[0] === '/payments/pay_p/refund'), 'Never twice');

        // the whole amount back in parts from the dashboard is a full refund
        $this->postJson('/printable-bundles/buy/', ['bundle' => 'hindi-varnamala', 'email' => 'two@example.com'])->assertOk();
        $q = Payment::latest('id')->first();
        Payments::paid($q, 'pay_q2');
        $this->hook(['event' => 'refund.processed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_c', 'payment_id' => 'pay_q2', 'amount' => 900]], 'payment' => ['entity' => ['id' => 'pay_q2', 'amount_refunded' => 900]]]], 'evt_q1');
        $this->assertSame('refunded', $this->hook(['event' => 'refund.processed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_d', 'payment_id' => 'pay_q2', 'amount' => 2000]], 'payment' => ['entity' => ['id' => 'pay_q2', 'amount_refunded' => 2900]]]], 'evt_q2')->getContent());
        $this->assertSame('refunded', $q->fresh()->status);

        // a month of ad-free refunded from the desk: the subscription stops too
        $user = User::factory()->create(['email' => 'month@example.com']);
        $this->actingAs($user)->postJson('/pay/adfree/', ['plan' => 'month'])->assertOk();
        $s = Supporter::latest('id')->first();
        $this->hook($this->charged($s, 'pay_m'), 'evt_m')->assertOk();
        $this->assertTrue(AdFree::free($user->fresh()));
        $this->actingAs($admin);
        \Livewire\Livewire::test(\App\Filament\Pages\Money::class)->call('refund', Payment::where('razorpay_payment_id', 'pay_m')->sole()->id);
        $this->assertSame('cancelled', $s->fresh()->status);
        $this->assertContains('/subscriptions/'.$s->razorpay_subscription_id.'/cancel', array_column($this->calls, 0));
        $this->assertFalse(AdFree::free($user->fresh()));
    }

    // ── UX review (2026-12-24) ──────────────────────────────────────────────────────────────────────────────────────

    public function test_a_running_sponsor_card_takes_the_place_of_the_third_home_ad_and_the_ad_free_line_never_sits_by_a_sponsor(): void
    {
        config(['services.adsense.slots' => ['home' => '1', 'home_2' => '2', 'home_3' => '8', 'article' => '3', 'article_2' => '4']]);
        $this->asLiveSite();
        $post = $this->makePost(['slug' => 'a-story', 'format' => 'prose', 'body_html' => '<p>'.str_repeat('গল্পের লাইন। ', 50).'</p>']);
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-ad-slot="8"', $home);
        $this->assertStringNotContainsString('data-sponsor="home"', $home);
        $this->assertStringContainsString('data-ad-free-nudge', $this->get($post->url())->assertOk()->getContent());

        $make = fn (string $place) => SponsorBooking::create(['placement' => $place, 'days' => 7, 'starts_on' => '2027-01-12', 'ends_on' => '2027-01-18', 'sponsor' => 'Boipara Books', 'text' => 'নতুন বইয়ের খোঁজ',
            'url' => 'https://example.com/books', 'contact_name' => 'A Sponsor', 'email' => 'sponsor@example.com', 'status' => 'live']);
        $make('home');
        $make('line');
        Sponsors::forget();
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-sponsor="home"', $home);
        $this->assertStringNotContainsString('data-ad-slot="8"', $home, 'One advert there, not two');
        $this->assertStringContainsString('data-ad-slot="1"', $home, 'The other ads stay');
        $piece = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('data-sponsor="line"', $piece);
        $this->assertStringContainsString('data-support-nudge', $piece);
        $this->assertStringNotContainsString('data-ad-free-nudge', $piece, 'Never beside an advert');
        $this->assertStringContainsString('id="sponsor"', $piece);
    }

    public function test_a_late_approval_still_gives_every_paid_day_and_the_desk_says_why_a_booking_waits(): void
    {
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
        Claude::$fake = fn (string $purpose, string $user) => ['verdict' => str_contains($user, 'দারুণ') ? 'check' : 'ok', 'reason' => 'দাবিটা যাচাই করা যায় না।'];
        Setting::put('handover.sponsors', '0');   // nothing is read by itself here
        $make = function (array $over, string $pay) {
            [$b, $p] = Sponsors::book(['placement' => 'line', 'days' => 7] + $this->booking($over));
            Payments::paid($p, $pay);

            return $b->fresh();
        };
        $slow = $make(['starts_on' => '2027-01-13', 'email' => 'slow@example.com'], 'pay_1');      // 13 to 19 January
        $next = $make(['starts_on' => '2027-01-22', 'email' => 'next@example.com'], 'pay_2');      // 22 to 28 January
        $this->assertSame(['ai_off', ''], Sponsors::waits($slow));
        Setting::put('handover.sponsors', '1');
        $this->assertSame('unread', Sponsors::waits($slow)[0]);

        // the paid mail says back what was booked
        Notification::assertSentOnDemand(PaymentNote::class, function (PaymentNote $note, array $channels, object $to) {
            $html = html_entity_decode((string) $note->toMail($to)->render());

            return $to->routes['mail'] === 'slow@example.com' && str_contains($html, 'Boipara Books: নতুন বইয়ের খোঁজ, ঘরে বসে।') && str_contains($html, 'https://example.com/books')
                && str_contains($html, 'লেখার নিচে এক লাইন') && str_contains($html, '১৩ জানুয়ারি ২০২৭') && str_contains($html, '₹১৯৯') && ! str_contains($html, '₹199');
        });

        // approved two days after its first day: the run starts that day and still lasts seven days, and the mail says so
        Carbon::setTestNow(Carbon::parse('2027-01-15 09:00:00', 'Asia/Kolkata'));
        $plan = Sponsors::plan($slow);
        $this->assertSame(['2027-01-15', '2027-01-21', true, false], [$plan['from']->toDateString(), $plan['to']->toDateString(), $plan['moved'], $plan['clash']]);
        $post = $this->makePost(['slug' => 'newest-story', 'format' => 'prose', 'published_at' => now()->subHour()]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        $desk = \Livewire\Livewire::test(\App\Filament\Pages\SponsorDesk::class)->assertSeeHtml('data-sp-moved')->assertSeeHtml('data-sp-why="unread"');
        $desk->call('approve', $slow->id);
        $slow->refresh();
        $this->assertSame(['live', '2027-01-15', '2027-01-21'], [$slow->status, $slow->starts_on->toDateString(), $slow->ends_on->toDateString()]);
        Notification::assertSentOnDemand(PaymentNote::class, function (PaymentNote $note, array $channels, object $to) use ($post) {
            $html = html_entity_decode((string) $note->toMail($to)->render());

            return $to->routes['mail'] === 'slow@example.com' && str_contains($html, '১৫ জানুয়ারি ২০২৭ থেকে ২১ জানুয়ারি ২০২৭') && str_contains($html, $post->url().'#sponsor');
        });
        $this->assertSame($post->url().'#sponsor', Sponsors::seenAt($slow));
        $this->assertSame(\App\Support\Url::to('/'), Sponsors::seenAt(new SponsorBooking(['placement' => 'home'])));
        $this->assertNull(Sponsors::seenAt(new SponsorBooking(['placement' => 'letter'])));

        // a third one, booked 29 January to 4 February, is still waiting on 31 January: its seven days would now run into nothing, so it moves
        $third = $make(['starts_on' => '2027-01-29', 'email' => 'third@example.com', 'text' => 'দারুণ সুযোগ, সবার জন্য।'], 'pay_3');
        Handover::run();
        $this->assertSame(['flagged', 'দাবিটা যাচাই করা যায় না।'], Sponsors::waits($third->fresh()));
        $this->assertSame('scheduled', $next->fresh()->status, 'The clear one was approved by the job, on its own days');
        $this->assertSame('2027-01-22', $next->fresh()->starts_on->toDateString());

        // one that waited past its start and would now run into the next booking: the desk shows the clash and offers the next free days
        $fourth = $make(['starts_on' => '2027-02-05', 'email' => 'fourth@example.com', 'text' => 'দারুণ বই, সবার জন্য।'], 'pay_4');   // 5 to 11 February
        Carbon::setTestNow(Carbon::parse('2027-01-31 09:00:00', 'Asia/Kolkata'));
        $plan = Sponsors::plan($third->fresh());
        $this->assertSame([true, true, '2027-02-12'], [$plan['moved'], $plan['clash'], $plan['next']->toDateString()], '31 January to 6 February meets the fourth; free again after it');
        $this->assertSame('flagged', Sponsors::waits($third->fresh())[0], 'The reading\'s reason stays; the clash is shown beside it');
        $this->assertFalse(Sponsors::approve($third->fresh(), $admin));
        $desk = \Livewire\Livewire::test(\App\Filament\Pages\SponsorDesk::class)->assertSeeHtml('data-sp-clash')->assertSeeHtml('data-sp-why="flagged"')->assertSee('দাবিটা যাচাই করা যায় না।');
        $desk->call('approve', $third->id);
        $this->assertSame('paid_waiting', $third->fresh()->status);
        $desk->call('nextFree', $third->id);
        $third->refresh();
        $this->assertSame(['scheduled', '2027-02-12', '2027-02-18'], [$third->status, $third->starts_on->toDateString(), $third->ends_on->toDateString()]);
        $this->assertSame('paid_waiting', $fourth->fresh()->status);

        // a picture always says so
        $this->assertSame('picture', Sponsors::waits(new SponsorBooking(['placement' => 'home', 'days' => 7, 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-07', 'status' => 'paid_waiting', 'image_path' => 'sponsors/x.jpg']))[0]);
    }

    public function test_every_supporter_sees_their_monthly_payment_in_the_account_and_the_month_is_ticked_first(): void
    {
        $this->assertSame('₹১৯', Payments::rupees(1900, true));
        $this->assertSame('₹19', Payments::rupees(1900));
        $this->assertSame('₹৪৯.৫০', Payments::rupees(4950, true));

        // ₹19, started signed out with the address of a verified account: no ad-free, but it is theirs to see and stop
        $user = User::factory()->create(['email' => 'small@example.com']);
        $this->postJson('/pay/supporter/', ['tier' => 'a', 'email' => 'Small@example.com'])->assertOk();
        $s = Supporter::sole();
        $this->hook($this->charged($s, 'pay_s1'), 'evt_s1')->assertOk();
        $this->assertFalse(AdFree::free($user->fresh()));
        Notification::assertSentOnDemand(PaymentNote::class, fn (PaymentNote $note, array $channels, object $to) => str_contains($html = (string) $note->toMail($to)->render(), '₹১৯') && ! str_contains($html, '₹19'));
        $html = $this->actingAs($user)->get('/account/settings/')->assertOk()->getContent();
        $this->assertStringContainsString('data-account-monthly="'.$s->id.'"', $html);
        $this->assertStringContainsString('₹১৯', $html);
        $this->assertStringContainsString('১২ জানুয়ারি ২০২৭', $html);
        $this->assertStringContainsString('/pay/supporter/stop/'.$s->id, $html);
        $this->assertStringContainsString('এই সাহায্যের সঙ্গে বিজ্ঞাপন বন্ধ হয় না।', $html);

        // someone else's, an unpaid one, and a stopped one are not shown; an unverified account sees none by address
        $other = User::factory()->create(['email' => 'other@example.com']);
        $this->assertStringNotContainsString('data-account-monthly', $this->actingAs($other)->get('/account/settings/')->assertOk()->getContent());
        $user->forceFill(['email_verified_at' => null])->save();
        $this->assertCount(0, Supporters::forUser($user->fresh()));
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->post(Supporters::stopUrl($s))->assertOk();
        $this->assertCount(0, Supporters::forUser($user->fresh()));

        // the offer: the month is ticked to begin with, the year keeps its saving line
        $offer = $this->actingAs($other)->get('/pashe-thakun/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="plan" value="month"[^>]*\bchecked\b/', $offer);
        $this->assertDoesNotMatchRegularExpression('/name="plan" value="year"[^>]*\bchecked\b/', $offer);
        $this->assertStringContainsString('data-ad-free-saving', $offer);
    }
}
