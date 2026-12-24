<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * D473: Razorpay (India), called with plain HTTPS: no SDK. Keys come from ENV_FILE only (config services.razorpay).
 * Every call has a time limit and fails closed: [null, reason] and never an exception. Nothing that goes into a log
 * here holds a key, a card or a bank detail: Razorpay keeps those, this site never sees them.
 *
 * The browser is never trusted alone: a payment counts only when its signature (made with our secret) is right, or
 * when Razorpay's signed webhook says so.
 */
final class Razorpay
{
    public const API = 'https://api.razorpay.com/v1';

    public const CHECKOUT_JS = 'https://checkout.razorpay.com/v1/checkout.js';

    /** Tests replace the API with a closure: fn (string $method, string $path, array $body) => ?array */
    public static ?\Closure $fake = null;

    public static function keyId(): string
    {
        return trim((string) config('services.razorpay.key_id'));
    }

    private static function secret(): string
    {
        return trim((string) config('services.razorpay.key_secret'));
    }

    /** Both keys are set: only then is anything that takes money shown. */
    public static function enabled(): bool
    {
        return self::keyId() !== '' && self::secret() !== '';
    }

    /**
     * One call. @return array{0: ?array, 1: ?string} the answer, or null and why (a short reason safe to show in /desk).
     */
    public static function call(string $method, string $path, array $body = []): array
    {
        if (! self::enabled()) {
            return [null, 'Razorpay keys are not set'];
        }
        try {
            if (self::$fake) {
                $data = (self::$fake)($method, $path, $body);

                return is_array($data) && ! isset($data['error']) ? [$data, null] : [null, (string) ($data['error']['description'] ?? 'refused')];
            }
            $http = Http::withBasicAuth(self::keyId(), self::secret())->acceptJson()->connectTimeout(5)->timeout(15);
            $r = $method === 'GET' ? $http->get(self::API.$path, $body) : $http->asJson()->post(self::API.$path, $body ?: new \stdClass);
            $data = $r->json();
            if (! $r->successful() || ! is_array($data)) {
                return [null, mb_substr((string) (is_array($data) ? ($data['error']['description'] ?? '') : ''), 0, 200) ?: 'HTTP '.$r->status()];
            }

            return [$data, null];
        } catch (\Throwable $e) {
            return [null, 'Razorpay did not answer ('.class_basename($e).')'];   // the message may hold the address with keys: never passed on
        }
    }

    /** An order for a one-time payment. The amount is the server's, in paise. */
    public static function order(int $amountPaise, string $receipt, array $notes = []): array
    {
        return self::call('POST', '/orders', ['amount' => $amountPaise, 'currency' => 'INR', 'receipt' => mb_substr($receipt, 0, 40), 'notes' => self::notes($notes)]);
    }

    /** A monthly plan (made once per amount; Supporters keeps its id). */
    public static function plan(int $amountPaise, string $name): array
    {
        return self::call('POST', '/plans', ['period' => 'monthly', 'interval' => 1, 'item' => ['name' => $name, 'amount' => $amountPaise, 'currency' => 'INR']]);
    }

    public static function subscription(string $planId, int $months, array $notes = []): array
    {
        return self::call('POST', '/subscriptions', ['plan_id' => $planId, 'total_count' => $months, 'customer_notify' => true, 'notes' => self::notes($notes)]);
    }

    public static function cancelSubscription(string $id): array
    {
        return self::call('POST', '/subscriptions/'.rawurlencode($id).'/cancel', ['cancel_at_cycle_end' => false]);
    }

    /** The whole payment back to the payer. */
    public static function refund(string $paymentId, int $amountPaise): array
    {
        return self::call('POST', '/payments/'.rawurlencode($paymentId).'/refund', ['amount' => $amountPaise]);
    }

    /** The three fields Checkout hands the page: right only if signed with our secret for OUR order (or subscription) id. */
    public static function verifyPayment(string $ourId, string $paymentId, string $signature, bool $subscription = false): bool
    {
        if (! self::enabled() || $ourId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $subscription ? $paymentId.'|'.$ourId : $ourId.'|'.$paymentId, self::secret());

        return hash_equals($expected, $signature);
    }

    /** A webhook is Razorpay's only if the raw body is signed with the webhook secret. No secret set: every webhook is refused. */
    public static function verifyWebhook(string $rawBody, ?string $signature): bool
    {
        $secret = trim((string) config('services.razorpay.webhook_secret'));
        if ($secret === '' || ! is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /** Razorpay notes: at most 15 short strings. Never an address or a phone number. */
    private static function notes(array $notes): array
    {
        return array_map(fn ($v) => mb_substr((string) $v, 0, 200), array_slice($notes, 0, 15, true)) ?: ['site' => 'hatpakha'];
    }
}
