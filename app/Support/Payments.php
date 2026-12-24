<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Notifications\PaymentNote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * D473: the one road every rupee takes. The server makes the order with ITS price (never a number from the browser);
 * the page opens Razorpay Checkout; the page's answer (three signed fields) and Razorpay's signed webhook both land in
 * paid(): whichever comes first marks the payment paid, gives it the next receipt number and hands it to its product
 * exactly once; the second finds it already done. A refund is always a person's click in /desk (or the decline of a
 * sponsor booking, also a click).
 */
final class Payments
{
    /** The legal line of every receipt: the same words as the site's footer, nothing added. */
    public const OPERATOR = 'Hatpakha | Operated by Sabyasachi Mondal';

    /** Events to tick in the Razorpay dashboard (docs and /desk → পেমেন্ট show the same list). */
    public const EVENTS = ['payment.captured', 'payment.failed', 'order.paid', 'refund.processed',
        'subscription.authenticated', 'subscription.activated', 'subscription.charged', 'subscription.pending', 'subscription.halted', 'subscription.cancelled', 'subscription.completed'];

    /** How often handing over what was paid for is tried before it waits for the owner in /desk → টাকা-পয়সা. */
    public const FULFIL_TRIES = 5;

    /**
     * An amount as people read it: "₹149" or "₹49.50". $bn: in Bengali numerals ("₹১৪৯"), for every Bengali page and
     * mail; English ones (the printable bundles) keep Latin numerals. The one place amounts are written.
     */
    public static function rupees(int $paise, bool $bn = false): string
    {
        $s = '₹'.($paise % 100 === 0 ? (string) intdiv($paise, 100) : number_format($paise / 100, 2, '.', ''));

        return $bn ? Bn::num($s) : $s;
    }

    /** Is this payment's payer written to in Bengali? Everything but the printable bundles, which are sold in English. */
    public static function bengali(Payment $p): bool
    {
        return $p->kind !== 'bundle';
    }

    public static function webhookUrl(): string
    {
        return Url::to('/hooks/razorpay');
    }

    /**
     * A new order. @return array{0: ?Payment, 1: ?string}
     */
    public static function create(string $kind, ?string $item, string $email, int $amountPaise, ?int $refId = null, ?string $name = null, array $notes = []): array
    {
        if (! Razorpay::enabled() || $amountPaise < 100) {
            return [null, 'off'];
        }
        $p = Payment::create(['kind' => $kind, 'item' => $item, 'ref_id' => $refId, 'email' => mb_strtolower(trim($email)), 'name' => $name ? mb_substr($name, 0, 80) : null,
            'amount_paise' => $amountPaise, 'currency' => 'INR', 'status' => 'created', 'notes' => $notes ?: null]);
        [$order, $error] = Razorpay::order($amountPaise, 'hp-'.$p->id, ['kind' => $kind, 'item' => (string) $item, 'payment' => (string) $p->id]);
        if (! $order || ! is_string($order['id'] ?? null)) {
            $p->delete();

            return [null, $error ?: 'refused'];
        }
        $p->forceFill(['razorpay_order_id' => $order['id']])->save();

        return [$p, null];
    }

    /** What the page hands to Razorpay Checkout for an order. Holds the public key id only. */
    public static function checkout(Payment $p, string $description): array
    {
        return ['key' => Razorpay::keyId(), 'order_id' => $p->razorpay_order_id, 'amount' => $p->amount_paise, 'currency' => 'INR',
            'name' => 'Hatpakha', 'description' => mb_substr($description, 0, 250), 'prefill' => ['email' => $p->email], 'theme' => ['color' => '#CB1B32']];
    }

    /**
     * The payment is paid (called by the page's verified answer and by the webhook). True only for the call that did it:
     * that call gives the receipt number and fulfils. $amountPaise, when Razorpay tells it, must be our price.
     */
    public static function paid(Payment $p, string $razorpayPaymentId, ?int $amountPaise = null): bool
    {
        if ($amountPaise !== null && $amountPaise !== $p->amount_paise) {
            AuditLog::record('payment.amount_mismatch', null, ['payment' => $p->id, 'got' => $amountPaise]);

            return false;
        }
        try {
            $mine = Payment::where('id', $p->id)->whereIn('status', ['created', 'failed'])
                ->update(['status' => 'paid', 'razorpay_payment_id' => mb_substr($razorpayPaymentId, 0, 40), 'paid_at' => now(), 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }
        if (! $mine) {
            return false;
        }
        for ($try = 0; $try < 5; $try++) {
            try {
                Payment::where('id', $p->id)->whereNull('receipt_no')->update(['receipt_no' => (int) Payment::max('receipt_no') + 1]);
                break;
            } catch (UniqueConstraintViolationException) {
                usleep(20000);
            }
        }
        $p->refresh();
        AuditLog::record('payment.paid', null, ['payment' => $p->id, 'kind' => $p->kind, 'paise' => $p->amount_paise]);
        self::fulfil($p);

        return true;
    }

    /**
     * What was paid for is handed over, and the row says so (fulfilled_at). The money is in whatever happens here: if
     * this fails the payment stays paid with fulfilled_at empty, the error is kept (SiteErrors), and retryUnfulfilled()
     * tries again every ten minutes; after FULFIL_TRIES it waits for the owner in /desk → টাকা-পয়সা.
     */
    public static function fulfil(Payment $p): bool
    {
        try {
            match ($p->kind) {
                'bundle' => Bundles::fulfil($p),
                'sponsor' => Sponsors::paid($p),
                'supporter' => Supporters::charged($p),
                'adfree' => $p->item === 'year' ? AdFree::yearPaid($p) : Supporters::charged($p),   // D477: a year in one payment, or a month of the subscription
                default => null,
            };
            Payment::where('id', $p->id)->update(['fulfilled_at' => now()]);

            return true;
        } catch (\Throwable $e) {
            rescue(fn () => Payment::where('id', $p->id)->increment('fulfil_tries'), null, false);
            rescue(fn () => SiteErrors::record($e), null, false);
            rescue(fn () => AuditLog::record('payment.unfulfilled', null, ['payment' => $p->id, 'kind' => $p->kind]), null, false);

            return false;
        }
    }

    /** Every ten minutes: paid payments whose hand-over failed are tried again (not one being handled this very minute). Returns how many succeeded. */
    public static function retryUnfulfilled(): int
    {
        $n = 0;
        foreach (Payment::where('status', 'paid')->whereNull('fulfilled_at')->where('fulfil_tries', '<', self::FULFIL_TRIES)
            ->where('paid_at', '<', now()->subMinutes(2))->oldest('id')->limit(50)->get() as $p) {
            self::fulfil($p) && $n++;
        }

        return $n;
    }

    /** Paid, never handed over, and out of tries: the owner looks. */
    public static function stuck()
    {
        return Payment::where('status', 'paid')->whereNull('fulfilled_at')->where('fulfil_tries', '>=', self::FULFIL_TRIES);
    }

    /** Paid, with a part sent back from Razorpay's dashboard that the owner has not yet looked at. */
    public static function partRefunded()
    {
        return Payment::where('status', 'paid')->where('refunded_paise', '>', 0)->whereNull('refunded_at');
    }

    /** The page's answer after Checkout for an order: right only with the signature for OUR order id. */
    public static function verifyOrder(string $orderId, string $paymentId, string $signature): ?Payment
    {
        $p = $orderId !== '' ? Payment::where('razorpay_order_id', $orderId)->first() : null;
        if (! $p || ! Razorpay::verifyPayment($p->razorpay_order_id, $paymentId, $signature)) {
            return null;
        }
        self::paid($p, $paymentId);

        return $p->refresh();
    }

    /**
     * A webhook whose signature was right. Returns what was done (for the log and the tests).
     */
    public static function webhook(array $event): string
    {
        $type = (string) ($event['event'] ?? '');
        $pay = (array) ($event['payload']['payment']['entity'] ?? []);
        $sub = (array) ($event['payload']['subscription']['entity'] ?? []);
        if (str_starts_with($type, 'subscription.')) {
            return Supporters::event($type, $sub, $pay);
        }
        if (in_array($type, ['payment.captured', 'order.paid'], true)) {
            $orderId = (string) ($pay['order_id'] ?? ($event['payload']['order']['entity']['id'] ?? ''));
            $p = $orderId !== '' ? Payment::where('razorpay_order_id', $orderId)->first() : null;
            if (! $p || ! is_string($pay['id'] ?? null)) {
                return 'unknown';   // a monthly charge comes as subscription.charged; anything else is not ours
            }

            return self::paid($p, $pay['id'], isset($pay['amount']) ? (int) $pay['amount'] : null) ? 'paid' : 'already';
        }
        if ($type === 'payment.failed') {
            $orderId = (string) ($pay['order_id'] ?? '');
            $orderId !== '' && Payment::where('razorpay_order_id', $orderId)->where('status', 'created')->update(['status' => 'failed']);

            return 'failed';
        }
        if ($type === 'refund.processed') {
            $refund = (array) ($event['payload']['refund']['entity'] ?? []);
            $id = (string) ($refund['payment_id'] ?? ($pay['id'] ?? ''));
            $refundId = mb_substr((string) ($refund['id'] ?? ''), 0, 40);
            $p = $id !== '' ? Payment::where('razorpay_payment_id', $id)->first() : null;
            if ($p && $p->status === 'paid') {
                // how much has gone back in all: Razorpay's own total when it tells it, else this refund on top of what we knew
                $total = match (true) {
                    isset($pay['amount_refunded']) => (int) $pay['amount_refunded'],
                    isset($refund['amount']) => $refundId !== '' && $refundId === $p->razorpay_refund_id ? $p->refunded_paise : $p->refunded_paise + (int) $refund['amount'],
                    default => $p->amount_paise,
                };
                if ($total >= $p->amount_paise) {
                    self::refunded($p, $refundId);

                    return 'refunded';
                }
                // a part went back (only possible from Razorpay's dashboard): noted, nothing is taken back by itself, the owner looks
                if ($total > $p->refunded_paise) {
                    Payment::where('id', $p->id)->where('status', 'paid')->update(['refunded_paise' => $total, 'razorpay_refund_id' => $refundId !== '' ? $refundId : $p->razorpay_refund_id, 'refunded_at' => null]);
                    AuditLog::record('payment.part_refunded', null, ['payment' => $p->id, 'paise' => $total]);
                }

                return 'partial';
            }
        }

        return 'ignored';
    }

    /**
     * The owner's click: the whole amount goes back. @return array{0: bool, 1: ?string}
     */
    public static function refund(Payment $p): array
    {
        if ($p->status !== 'paid' || blank($p->razorpay_payment_id)) {
            return [false, 'not paid'];
        }
        $left = $p->amount_paise - (int) $p->refunded_paise;   // a part may have gone back already
        if ($left <= 0) {
            return [false, 'nothing left to refund'];
        }
        [$r, $error] = Razorpay::refund($p->razorpay_payment_id, $left);
        if (! $r) {
            return [false, $error];
        }
        self::refunded($p, (string) ($r['id'] ?? ''));

        return [true, null];
    }

    /** The money went back: the row says so, and what was bought closes (a bundle's link no longer opens it). */
    public static function refunded(Payment $p, string $refundId = ''): void
    {
        $mine = Payment::where('id', $p->id)->where('status', 'paid')->update(['status' => 'refunded', 'refunded_at' => now(), 'refunded_paise' => $p->amount_paise, 'razorpay_refund_id' => $refundId !== '' ? mb_substr($refundId, 0, 40) : null]);
        if ($mine) {
            AuditLog::record('payment.refunded', null, ['payment' => $p->id, 'kind' => $p->kind]);
            $p->refresh();
            $p->kind === 'sponsor' && Sponsors::refunded($p);
            $p->kind === 'adfree' && $p->item === 'year' && AdFree::yearRefunded($p);
            ($p->kind === 'supporter' || ($p->kind === 'adfree' && $p->item !== 'year')) && AdFree::monthRefunded($p);
            $lines = match ($p->kind) {
                'bundle' => ['We have refunded '.$p->rupees().' (receipt '.$p->receipt().') in full. Banks usually show it in 5 to 7 working days.', 'The link to this bundle no longer opens it.'],
                'sponsor' => ['আপনার "সৌজন্যে" জায়গাটি দেওয়া গেল না বা বাতিল হয়েছে, তাই '.$p->rupees().' (রসিদ '.$p->receipt().') পুরোটা ফেরত দেওয়া হয়েছে।', 'ব্যাংকের হিসেবে দেখা যেতে সাধারণত ৫ থেকে ৭টি কাজের দিন লাগে। আমাদের নিয়মের সঙ্গে মেলে এমন লেখা নিয়ে আবার জায়গা নিতে পারেন।'],
                default => [$p->rupees().' (রসিদ '.$p->receipt().') পুরোটা ফেরত দেওয়া হয়েছে। ব্যাংকের হিসেবে দেখা যেতে সাধারণত ৫ থেকে ৭টি কাজের দিন লাগে।'],
            };
            self::mail($p->email, [
                'bn' => $p->kind !== 'bundle',
                'subject' => $p->kind === 'bundle' ? 'Your payment to Hatpakha was refunded' : 'হাতপাখা: আপনার টাকা ফেরত দেওয়া হয়েছে',
                'title' => $p->kind === 'bundle' ? 'Your refund is on its way' : 'টাকা ফেরত দেওয়া হয়েছে',
                'lines' => $lines,
            ]);
        }
    }

    /** What was paid for, in the payer's language (bundles are sold in English, the rest in Bengali). */
    public static function what(Payment $p): string
    {
        return match ($p->kind) {
            'bundle' => (Bundles::BUNDLES[$p->item]['name'] ?? 'Printable bundle').' (printable bundle)',
            'sponsor' => 'সৌজন্যে: '.(Sponsors::PLACES[$p->item]['name'] ?? ''),
            'supporter' => 'হাতপাখার পাশে, প্রতি মাসে',
            'adfree' => $p->item === 'year' ? 'বিজ্ঞাপন ছাড়া হাতপাখা, এক বছর' : 'বিজ্ঞাপন ছাড়া হাতপাখা, এক মাস',
            default => '',
        };
    }

    /** The receipt, as rows for the mail. No GST number: none is claimed. */
    public static function receiptRows(Payment $p): array
    {
        $bn = self::bengali($p);
        $date = $p->paid_at?->timezone('Asia/Kolkata');

        return [
            [$bn ? 'রসিদ নম্বর' : 'Receipt no.', $p->receipt()],
            [$bn ? 'কীসের জন্য' : 'For', self::what($p)],
            [$bn ? 'টাকা' : 'Amount', $p->rupees().' (INR)'],
            [$bn ? 'তারিখ' : 'Date', $date ? ($bn ? Bn::date($date) : $date->format('j F Y')) : ''],
            [$bn ? 'পেমেন্ট আইডি' : 'Payment id', (string) $p->razorpay_payment_id],
        ];
    }

    /**
     * One mail about a payment. $words: bn, subject, title, lines, and optionally button + url, receipt (rows),
     * small (a last small line) and smallUrl + smallLink.
     */
    public static function mail(string $email, array $words): void
    {
        rescue(fn () => Notification::route('mail', $email)->notify(new PaymentNote($words)), null, true);
    }

    /** /desk: totals by kind, this month (India's) and all: kind => [month paise, month count, all paise, all count]. */
    public static function totals(?\Carbon\CarbonInterface $now = null): array
    {
        $from = ($now ?? now('Asia/Kolkata'))->copy()->timezone('Asia/Kolkata')->startOfMonth()->utc();
        $out = [];
        foreach (array_keys(Payment::KINDS) as $kind) {
            $all = Payment::where('kind', $kind)->where('status', 'paid');
            $month = (clone $all)->where('paid_at', '>=', $from);
            $out[$kind] = ['month' => (int) $month->sum('amount_paise'), 'month_n' => $month->count(), 'all' => (int) $all->sum('amount_paise'), 'all_n' => $all->count()];
        }

        return $out;
    }
}
