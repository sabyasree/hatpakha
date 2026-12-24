<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supporter;
use App\Seo\Seo;
use App\Support\Bundles;
use App\Support\Payments;
use App\Support\Razorpay;
use App\Support\Supporters;
use App\Support\Turnstile;
use App\Support\Url;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * D473: what every payment shares. The page's answer after Razorpay Checkout (three signed fields), Razorpay's signed
 * webhook, the monthly supporter's start and stop (D476), and the refund policy page. Nothing here trusts an amount
 * or a "paid" from the browser: only Razorpay's signature made with our secret.
 */
class PayController extends Controller
{
    /** POST /pay/verify/: Checkout's answer. Right signature: the payment is marked paid (once) and the page is told where to go. */
    public function verify(Request $request)
    {
        abort_unless(Razorpay::enabled(), 404);
        $get = fn (string $k): string => is_string($request->input($k)) ? mb_substr($request->input($k), 0, 200) : '';
        $paymentId = $get('razorpay_payment_id');
        $signature = $get('razorpay_signature');
        if ($get('razorpay_subscription_id') !== '') {
            $s = Supporters::verify($get('razorpay_subscription_id'), $paymentId, $signature);

            return $s ? $this->json(['ok' => true, 'message' => $s->kind === 'adfree' ? 'ধন্যবাদ! এখন থেকে আপনার অ্যাকাউন্টে বিজ্ঞাপন দেখাবে না। রসিদ আর বন্ধ করার লিংক ই-মেলে গেছে।'
                : 'ধন্যবাদ! আপনি এখন প্রতি মাসে হাতপাখার পাশে আছেন। রসিদ আর বন্ধ করার লিংক ই-মেলে গেছে।', 'reload' => $s->kind === 'adfree'])
                : $this->json(['ok' => false, 'message' => 'টাকা দেওয়াটা যাচাই করা গেল না। টাকা কাটা হয়ে থাকলে কয়েক মিনিটে ই-মেল পাবেন; না পেলে আমাদের জানান।'], 422);
        }
        $p = Payments::verifyOrder($get('razorpay_order_id'), $paymentId, $signature);
        if (! $p || $p->status !== 'paid') {
            $bn = ! str_contains((string) $request->headers->get('Referer'), '/'.Bundles::HOME);

            return $this->json(['ok' => false, 'message' => $bn ? 'টাকা দেওয়াটা যাচাই করা গেল না। টাকা কাটা হয়ে থাকলে কয়েক মিনিটে ই-মেল পাবেন; না পেলে আমাদের জানান।'
                : 'We could not confirm the payment. If money was taken, the e-mail will arrive in a few minutes; if it does not, please contact us.'], 422);
        }

        return $this->json(match ($p->kind) {
            // The key opens every bundle bought with the address, and the address was only typed, never proved: the
            // key goes to the address itself, by mail, and never to the page that paid.
            'bundle' => ['ok' => true, 'message' => 'Thank you. Your bundle is ready: the link to open it is in the e-mail we have just sent you.'],
            'adfree' => ['ok' => true, 'message' => 'ধন্যবাদ! এখন থেকে আপনার অ্যাকাউন্টে বিজ্ঞাপন দেখাবে না। রসিদ ই-মেলে গেছে।', 'reload' => true],
            default => ['ok' => true, 'message' => 'টাকা পেয়েছি, ধন্যবাদ। রসিদ ই-মেলে গেছে। আপনার লেখা নিয়মের সঙ্গে মিলিয়ে দেখা হচ্ছে; চালু হলে ই-মেলে জানাব।'],
        });
    }

    /**
     * POST /hooks/razorpay (no session, no form token): Razorpay's own report. The raw body must carry Razorpay's
     * signature made with the webhook secret; an event already seen (x-razorpay-event-id) does nothing again.
     */
    public function webhook(Request $request)
    {
        $raw = $request->getContent();
        if (strlen($raw) > 200000 || ! Razorpay::verifyWebhook($raw, $request->headers->get('X-Razorpay-Signature'))) {
            return response('refused', 400);
        }
        $event = json_decode($raw, true);
        if (! is_array($event)) {
            return response('refused', 400);
        }
        $eventId = mb_substr((string) ($request->headers->get('X-Razorpay-Event-Id') ?: hash('sha256', $raw)), 0, 80);
        if (! DB::table('payment_events')->insertOrIgnore(['event_id' => $eventId, 'type' => mb_substr((string) ($event['event'] ?? ''), 0, 60), 'created_at' => now()])) {
            return response('seen');
        }
        try {
            $did = Payments::webhook($event);
        } catch (\Throwable $e) {
            // not handled: forget the event, so Razorpay's next try is taken (every step is safe to repeat)
            DB::table('payment_events')->where('event_id', $eventId)->delete();
            report($e);

            return response('later', 500);
        }

        return response($did);
    }

    /** POST /pay/supporter/: the monthly form. Answers with what Checkout needs for the subscription. */
    public function supporter(Request $request)
    {
        abort_unless(Supporters::available(), 404);
        if (filled($request->input('website'))) {
            return $this->json(['ok' => false, 'message' => 'আবার চেষ্টা করুন।'], 422);
        }
        $v = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email:rfc', 'max:190'], 'name' => ['nullable', 'string', 'max:40'],
            'tier' => ['required', 'string', 'in:'.implode(',', array_keys(Supporters::TIERS))],
        ], ['email.*' => 'ই-মেল ঠিকানাটি ঠিক করে লিখুন।', 'tier.*' => 'কত দেবেন, একটি বেছে নিন।', 'name.*' => 'নাম ৪০ অক্ষরের মধ্যে লিখুন।']);
        if ($v->fails()) {
            return $this->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return $this->json(['ok' => false, 'message' => 'যাচাই হয়নি, আবার চেষ্টা করুন।'], 422);
        }
        $d = $v->validated();
        // D477: a signed-in supporter's account is noted, so ₹29 or more also takes the ads away for that account
        [$checkout, $error] = Supporters::start($d['email'], $d['name'] ?? null, $request->boolean('show_name'), $d['tier'], $request->user());

        return $checkout ? $this->json(['ok' => true, 'checkout' => $checkout])
            : $this->json(['ok' => false, 'message' => 'এই মুহূর্তে মাসিক ব্যবস্থাটা চালু করা গেল না। একটু পরে আবার চেষ্টা করুন, বা উপরের UPI দিয়ে একবার পাঠান।'], 503);
    }

    /**
     * POST /pay/adfree/ (D477): "বিজ্ঞাপন ছাড়া হাতপাখা" for the signed-in account: a month at a time (subscription) or
     * a year in one payment. A guest is told to sign in first and where to come back to.
     */
    public function adFree(Request $request)
    {
        abort_unless(\App\Support\AdFree::available(), 404);
        $user = $request->user();
        if (! $user) {
            return $this->json(['ok' => false, 'message' => 'আগে নিজের অ্যাকাউন্টে ঢুকুন; বিজ্ঞাপন ছাড়া পড়া অ্যাকাউন্টের সঙ্গে থাকে।', 'next' => Url::to('/login').'?next='.rawurlencode('/pashe-thakun#adfree')], 401);
        }
        if (filled($request->input('website'))) {
            return $this->json(['ok' => false, 'message' => 'আবার চেষ্টা করুন।'], 422);
        }
        $plan = $request->input('plan');
        if (! in_array($plan, ['month', 'year'], true)) {
            return $this->json(['ok' => false, 'message' => 'মাসে মাসে না এক বছর, একটি বেছে নিন।'], 422);
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return $this->json(['ok' => false, 'message' => 'যাচাই হয়নি, আবার চেষ্টা করুন।'], 422);
        }
        if ($plan === 'month' && \App\Support\AdFree::monthly()) {
            [$checkout, $error] = Supporters::start((string) $user->email, null, false, '', $user, 'adfree');
        } elseif ($plan === 'year') {
            [$p, $error] = Payments::create('adfree', 'year', (string) $user->email, \App\Support\AdFree::PRICES['year'] * 100, $user->id, $user->name);
            $checkout = $p ? Payments::checkout($p, 'বিজ্ঞাপন ছাড়া হাতপাখা, এক বছর') : null;
        } else {
            return $this->json(['ok' => false, 'message' => 'মাসে মাসে না এক বছর, একটি বেছে নিন।'], 422);
        }

        return $checkout ? $this->json(['ok' => true, 'checkout' => $checkout])
            : $this->json(['ok' => false, 'message' => 'এই মুহূর্তে টাকা নেওয়ার ব্যবস্থাটা চালু করা গেল না। একটু পরে আবার চেষ্টা করুন।'], 503);
    }

    /** The signed link in every monthly receipt: a page with one button (GET), and the button itself (POST). */
    public function stop(Request $request, Supporter $supporter)
    {
        $done = $supporter->status === 'cancelled';
        $failed = false;
        if ($request->isMethod('post') && ! $done) {
            [$done, $error] = Supporters::cancel($supporter);
            $failed = ! $done;
        }

        return response()->view('pay.stop', ['seo' => new Seo(title: 'মাসিক সাহায্য বন্ধ করুন', noindex: true), 'supporter' => $supporter, 'done' => $done, 'failed' => $failed,
            'action' => $request->fullUrl()])->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** /refund-policy/: refunds and cancellation for the three things that take money, in Bengali and English. */
    public function refundPolicy()
    {
        return view('pay.refund-policy', ['seo' => new Seo(title: 'টাকা ফেরত ও বাতিলের নিয়ম | Refund and cancellation policy',
            description: 'হাতপাখায় মাসিক সাহায্য, "সৌজন্যে" জায়গা আর ছাপার বান্ডলের টাকা ফেরত ও বাতিলের নিয়ম। Refund and cancellation policy for Hatpakha.', canonical: Url::to('/refund-policy'))]);
    }

    private function json(array $data, int $status = 200)
    {
        return response()->json($data, $status)->withHeaders(['Cache-Control' => 'private, no-store']);
    }
}
