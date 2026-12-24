<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Supporter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\URL as SignedUrl;
use Illuminate\Support\Str;

/**
 * D476: monthly supporters ("প্রতি মাসে পাশে থাকুন"), beside the one-time UPI button of D237, which stays as it is.
 * A Razorpay subscription. It unlocks no reading: reading and writing stay free for everyone. A supporter gets a
 * thank-you mail, a receipt for every month with a link that stops it, their name on the thank-you list only if
 * they ticked the box, and (D477) from ₹29 a month no ads while the support runs. The monthly ad-free subscription
 * of App\Support\AdFree is the same kind of subscription (kind "adfree") and shares this road.
 */
final class Supporters
{
    /** Rupees a month. The owner raises a price here; people already giving keep the amount they chose. */
    public const TIERS = ['a' => 19, 'b' => 29, 'c' => 49, 'd' => 99, 'e' => 199];

    /** The tier ticked when the form opens. */
    public const PRESELECTED = 'c';

    /** A form sent again within this many minutes gets the subscription it already started, not a new one at Razorpay. */
    public const REUSE_MINUTES = 30;

    /** Razorpay needs an end: ten years of months. The supporter stops it any day by the link in every receipt. */
    public const MONTHS = 120;

    /** Shown at all: keys set, and Razorpay has not refused subscriptions on this account. */
    public static function available(): bool
    {
        return Razorpay::enabled() && self::refusal() === null;
    }

    /** Why the monthly block is hidden (Razorpay's own words when it refused a plan or subscription), or null. */
    public static function refusal(): ?string
    {
        return rescue(fn () => Setting::get('razorpay.subs_refused'), null, false) ?: null;
    }

    public static function retry(): void
    {
        Setting::put('razorpay.subs_refused', null);
    }

    /**
     * The form was sent: a plan for the amount (made once, id kept), a subscription, a row that waits for the payment.
     * @return array{0: ?array, 1: ?string} what the page hands to Checkout, or why not
     */
    public static function start(string $email, ?string $name, bool $showName, string $tier, ?\App\Models\User $user = null, string $kind = 'support'): array
    {
        $adFree = $kind === 'adfree';   // D477: the monthly ad-free subscription of an account, on the same road
        if (! self::available() || ($adFree ? ! $user : ! isset(self::TIERS[$tier]))) {
            return [null, 'off'];
        }
        $rupees = $adFree ? AdFree::PRICES['month'] : self::TIERS[$tier];
        $paise = $rupees * 100;
        $email = mb_strtolower(trim($email));
        $name = $adFree ? null : self::cleanName($name);
        $checkout = fn (string $subscriptionId) => ['key' => Razorpay::keyId(), 'subscription_id' => $subscriptionId, 'name' => 'Hatpakha',
            'description' => ($adFree ? 'বিজ্ঞাপন ছাড়া হাতপাখা, প্রতি মাসে ' : 'হাতপাখার পাশে, প্রতি মাসে ').Payments::rupees($paise, true), 'prefill' => ['email' => $email], 'theme' => ['color' => '#CB1B32']];
        // the same person, the same amount, not yet paid, a moment ago: the subscription they already have (a button pressed again makes nothing new at Razorpay)
        $old = Supporter::where('status', 'created')->where('kind', $adFree ? 'adfree' : 'support')->where('amount_paise', $paise)->where('created_at', '>=', now()->subMinutes(self::REUSE_MINUTES))
            ->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->whereNull('user_id')->where('email', $email))->latest('id')->first();
        if ($old) {
            $old->forceFill(['email' => $email, 'name' => $name, 'show_name' => $showName && $name !== null])->save();

            return [$checkout($old->razorpay_subscription_id), null];
        }
        $key = 'razorpay.plan.'.($adFree ? 'adfree.' : '').$paise;
        $planId = Setting::get($key);
        if (! $planId) {
            [$plan, $error] = Razorpay::plan($paise, $adFree ? 'Ad-free Hatpakha monthly Rs '.$rupees : 'Hatpakha monthly support Rs '.$rupees);
            if (! $plan || ! is_string($plan['id'] ?? null)) {
                self::refused($error);

                return [null, 'refused'];
            }
            Setting::put($key, $planId = $plan['id']);
        }
        [$sub, $error] = Razorpay::subscription($planId, self::MONTHS, ['kind' => $adFree ? 'adfree' : 'supporter', 'tier' => $adFree ? 'adfree' : $tier]);
        if (! $sub || ! is_string($sub['id'] ?? null)) {
            self::refused($error);

            return [null, 'refused'];
        }
        Supporter::create(['kind' => $adFree ? 'adfree' : 'support', 'user_id' => $user?->id, 'email' => $email, 'name' => $name, 'show_name' => $showName && $name !== null,
            'tier' => $adFree ? 'adfree' : $tier, 'amount_paise' => $paise, 'razorpay_subscription_id' => $sub['id'], 'status' => 'created', 'token' => Str::random(40)]);

        return [$checkout($sub['id']), null];
    }

    /**
     * Does Razorpay's answer say that monthly payments are not switched on for this account? Only such an answer hides
     * the monthly blocks. Matched narrowly: a busy server, a rate limit, a time-out or any other refusal is not this.
     */
    public static function notEnabled(?string $error): bool
    {
        return $error !== null && preg_match('/\bsubscriptions?\b.{0,80}\bnot\s+(?:been\s+)?(?:enabled|activated|available|allowed)\b'
            .'|\bfeature\b.{0,80}\bnot\s+(?:been\s+)?(?:enabled|activated|available)\b|\brequested URL was not found\b/i', $error) === 1;
    }

    /**
     * Razorpay did not make the plan or the subscription. "Not switched on for this account": the blocks hide
     * themselves and /desk → টাকা-পয়সা says why. Anything else is a passing trouble: this visitor is asked to try
     * again, everyone else still sees the blocks, and the error is kept for the owner (SiteErrors).
     */
    private static function refused(?string $error): void
    {
        if (self::notEnabled($error)) {
            Setting::put('razorpay.subs_refused', mb_substr((string) $error, 0, 250));
            AuditLog::record('supporter.refused', null, ['why' => mb_substr((string) $error, 0, 250)]);

            return;
        }
        rescue(fn () => SiteErrors::record(new \RuntimeException('Razorpay could not start a monthly payment: '.mb_substr((string) $error, 0, 200))), null, false);
    }

    /** A name fit to show: letters, spaces, dots and hyphens in any script, no links, nothing from the banned list. */
    public static function cleanName(?string $name): ?string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $name));
        if ($name === '' || mb_strlen($name) > 40 || ! preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\'’-]*$/u', $name) || Sponsors::banned($name) !== null) {
            return null;
        }

        return $name;
    }

    /** The page's answer after Checkout: right only with the signature for OUR subscription id. */
    public static function verify(string $subscriptionId, string $paymentId, string $signature): ?Supporter
    {
        $s = $subscriptionId !== '' ? Supporter::where('razorpay_subscription_id', $subscriptionId)->first() : null;
        if (! $s || ! Razorpay::verifyPayment($s->razorpay_subscription_id, $paymentId, $signature, true)) {
            return null;
        }
        self::charge($s, $paymentId, null);

        return $s->refresh();
    }

    /** A subscription webhook (signature already checked). */
    public static function event(string $type, array $sub, array $pay): string
    {
        $s = is_string($sub['id'] ?? null) ? Supporter::where('razorpay_subscription_id', $sub['id'])->first() : null;
        if (! $s) {
            return 'unknown';
        }
        switch ($type) {
            case 'subscription.charged':
                if (is_string($pay['id'] ?? null)) {
                    return self::charge($s, $pay['id'], isset($pay['amount']) ? (int) $pay['amount'] : null) ? 'charged' : 'already';
                }

                return 'ignored';
            case 'subscription.authenticated':
            case 'subscription.activated':
                if (in_array($s->status, ['created', 'halted'], true)) {
                    $s->forceFill(['status' => 'active', 'started_at' => $s->started_at ?? now()])->save();
                }

                return 'active';
            case 'subscription.pending':
            case 'subscription.halted':
                $s->status === 'active' && $s->forceFill(['status' => 'halted'])->save();

                return 'halted';
            case 'subscription.cancelled':
            case 'subscription.completed':
                $s->status !== 'cancelled' && $s->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

                return 'cancelled';
        }

        return 'ignored';
    }

    /** One month's money came in: a payment row (once per Razorpay payment), then Payments::paid() fulfils once. */
    public static function charge(Supporter $s, string $paymentId, ?int $amountPaise): bool
    {
        $p = Payment::where('razorpay_payment_id', $paymentId)->first();
        if (! $p) {
            try {
                $p = Payment::create(['kind' => $s->kind === 'adfree' ? 'adfree' : 'supporter', 'item' => $s->kind === 'adfree' ? 'month' : $s->tier, 'ref_id' => $s->id, 'email' => $s->email, 'name' => $s->name,
                    'amount_paise' => $s->amount_paise, 'currency' => 'INR', 'status' => 'created', 'razorpay_payment_id' => $paymentId]);
            } catch (UniqueConstraintViolationException) {
                return false;   // the other road (page or webhook) made it this very moment
            }
        }

        return Payments::paid($p, $paymentId, $amountPaise);
    }

    /** Called once per paid month by Payments::paid(): the supporter is active, and gets the thank-you or the receipt. */
    public static function charged(Payment $p): void
    {
        $s = Supporter::find($p->ref_id);
        if (! $s) {
            return;
        }
        $first = $s->started_at === null || $s->last_charged_at === null;
        if ($s->status !== 'cancelled') {
            $s->status = 'active';
        }
        $s->forceFill(['started_at' => $s->started_at ?? now(), 'last_charged_at' => $p->paid_at ?? now()])->save();
        AdFree::monthPaid($s);   // D477: the account reads without ads until this month is over
        $adFree = $s->kind === 'adfree';
        $thanks = $s->amount_paise >= AdFree::SUPPORT_MIN * 100;
        $lines = match (true) {
            $adFree && $first => ['আপনার অ্যাকাউন্টে ঢুকে থাকলে হাতপাখার কোনো পাতায় আর বিজ্ঞাপন দেখাবে না। প্রতি মাসে '.$p->rupees().' কাটবে।',
                'প্রতি মাসে এমন একটি রসিদ পাবেন। যে দিন খুশি বন্ধ করতে পারেন; যে মাসের টাকা দেওয়া আছে, তার শেষ পর্যন্ত বিজ্ঞাপন ছাড়াই থাকবে।'],
            $adFree => ['এ মাসের '.$p->rupees().' পেয়েছি। বিজ্ঞাপন ছাড়া পড়া চলছে।'],
            $first => ['আপনি প্রতি মাসে '.$p->rupees().' দিয়ে হাতপাখার পাশে থাকছেন। এই টাকায় পত্রিকার খরচ চলে; পড়া আর লেখা আগের মতোই সবার জন্য বিনামূল্যে থাকে।',
                ...($thanks ? ['ধন্যবাদ হিসেবে, যতদিন এই সাহায্য চলছে, এই ই-মেলের অ্যাকাউন্টে ঢুকে পড়লে হাতপাখায় বিজ্ঞাপন দেখাবে না।'] : []),
                'প্রতি মাসে টাকা কাটার পরে এমন একটি রসিদ পাবেন। যে দিন খুশি বন্ধ করতে পারেন, কারণ জানাতে হবে না।'],
            default => ['এ মাসের '.$p->rupees().' পেয়েছি। পাশে থাকার জন্য ধন্যবাদ।'],
        };
        Payments::mail($s->email, [
            'bn' => true,
            'subject' => $adFree ? ($first ? 'হাতপাখা: এখন থেকে বিজ্ঞাপন ছাড়া' : 'হাতপাখা: এ মাসের রসিদ') : ($first ? 'হাতপাখার পাশে থাকার জন্য ধন্যবাদ' : 'হাতপাখা: এ মাসের রসিদ'),
            'title' => $adFree ? ($first ? 'ধন্যবাদ, এখন থেকে বিজ্ঞাপন ছাড়া' : 'এ মাসের টাকা পেয়েছি, ধন্যবাদ') : ($first ? 'ধন্যবাদ, আপনি পাশে আছেন' : 'এ মাসের সাহায্য পেয়েছি, ধন্যবাদ'),
            'lines' => $lines,
            'receipt' => Payments::receiptRows($p),
            'small' => $adFree ? 'মাসিক টাকা কাটা বন্ধ করতে চাইলে:' : 'মাসিক সাহায্য বন্ধ করতে চাইলে:', 'smallUrl' => self::stopUrl($s), 'smallLink' => 'এখানে বন্ধ করুন',
        ]);
    }

    /** The signed link in every receipt: opens a page with one button that stops the monthly support. */
    public static function stopUrl(Supporter $s): string
    {
        // the signature is checked on the address without its last slash, so the slash every public address ends with can be there
        return preg_replace('#(?<!/)\?#', '/?', SignedUrl::signedRoute('supporter.stop', ['supporter' => $s->id]), 1);
    }

    /** The supporter's (or the owner's) click: Razorpay stops charging. @return array{0: bool, 1: ?string} */
    public static function cancel(Supporter $s): array
    {
        if ($s->status === 'cancelled') {
            return [true, null];
        }
        [$r, $error] = Razorpay::cancelSubscription($s->razorpay_subscription_id);
        if (! $r && $s->status !== 'created') {
            return [false, $error];
        }
        $s->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
        AuditLog::record('supporter.cancelled', null, ['supporter' => $s->id]);

        return [true, null];
    }

    /**
     * The monthly payments of an account that still run (support of any amount, and monthly ad-free): those tied to
     * the account, and those started signed out with the account's own VERIFIED address. Newest first.
     */
    public static function forUser(\App\Models\User $user)
    {
        $email = $user->email_verified_at ? mb_strtolower((string) $user->email) : null;

        return Supporter::whereIn('status', ['active', 'halted'])->whereNotNull('last_charged_at')
            ->where(fn ($q) => $q->where('user_id', $user->id)->when($email, fn ($q) => $q->orWhere(fn ($q) => $q->whereNull('user_id')->where('email', $email))))
            ->latest('id')->limit(10)->get();
    }

    /** The thank-you list: only those who ticked the box, are giving now, and gave a name fit to show. Oldest first. */
    public static function names(): array
    {
        return rescue(fn () => Supporter::where('status', 'active')->where('kind', 'support')->where('show_name', true)->whereNotNull('name')->whereNotNull('last_charged_at')->orderBy('started_at')->limit(300)->pluck('name')
            ->map(fn ($n) => self::cleanName($n))->filter()->unique()->values()->all(), [], false);
    }
}
