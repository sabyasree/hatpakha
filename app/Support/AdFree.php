<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Supporter;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * D477: "বিজ্ঞাপন ছাড়া হাতপাখা" (Ad-free Hatpakha). Reading stays free for everyone, with ads; this takes the ads away
 * for one signed-in account: ₹29 a month (a Razorpay subscription) or ₹299 for a year (one payment, no mandate, ends
 * by itself after 365 days, with a reminder a week before). As thanks, a monthly supporter at ₹29 or more also reads
 * without ads for as long as the support runs.
 *
 * The right is kept on the user (ad_free_until, ad_free_source): every paid month moves the day forward, so a halted or
 * cancelled subscription simply runs out on the day it was paid up to. App\Support\Ads::on() asks free() before
 * anything of AdSense is printed (the script itself, which is what stops Google's Auto ads, and every slot), and the
 * sponsor places ask it too.
 */
final class AdFree
{
    /** Rupees. The owner raises a price here. */
    public const PRICES = ['month' => 29, 'year' => 299];

    /** A monthly supporter giving at least this many rupees reads without ads while the support runs. */
    public const SUPPORT_MIN = 29;

    public const YEAR_DAYS = 365;

    /** Days after a month's end before the ads come back: Razorpay tries a failed charge again for a few days. */
    public const GRACE_DAYS = 3;

    public const REMIND_DAYS = 7;

    public const SOURCES = ['monthly' => 'মাসিক', 'yearly' => 'বার্ষিক', 'supporter' => 'মাসিক সাহায্যের ধন্যবাদ', 'desk' => 'ডেস্ক থেকে দেওয়া'];

    /** On sale: Razorpay's keys are set. */
    public static function available(): bool
    {
        return Razorpay::enabled();
    }

    /** The monthly kind is on sale too: Razorpay has not refused subscriptions. */
    public static function monthly(): bool
    {
        return Supporters::available();
    }

    /** Does this person read without ads right now? The one question every ad and sponsor place asks. */
    public static function free(?User $user = null): bool
    {
        $user ??= rescue(fn () => auth()->user(), null, false);

        return $user instanceof User && $user->ad_free_until !== null && $user->ad_free_until->isFuture();
    }

    /**
     * What a year saves against twelve months, counted from the two prices: [twelve months, year, saved, percent],
     * or null when the year is not cheaper (then no discount is shown).
     *
     * @return array{full: int, year: int, save: int, percent: int}|null
     */
    public static function saving(): ?array
    {
        $full = self::PRICES['month'] * 12;
        $year = self::PRICES['year'];

        return $year < $full ? ['full' => $full, 'year' => $year, 'save' => $full - $year, 'percent' => (int) round(($full - $year) * 100 / $full)] : null;
    }

    /** No ads until at least this moment (never moved backwards). */
    public static function extend(User $user, CarbonInterface $until, string $source): void
    {
        if ($user->ad_free_until === null || $user->ad_free_until->lt($until)) {
            $user->forceFill(['ad_free_until' => $until, 'ad_free_source' => $source, 'ad_free_reminded_at' => null])->save();
        }
    }

    /** A year was paid for (called once by Payments::paid()): 365 days from now, or from the end of what is already paid. */
    public static function yearPaid(Payment $p): void
    {
        $user = User::find($p->ref_id);
        if (! $user) {
            return;
        }
        $from = $user->ad_free_until && $user->ad_free_until->isFuture() ? $user->ad_free_until->copy() : now();
        self::extend($user, $from->addDays(self::YEAR_DAYS), 'yearly');
        $bn = true;
        Payments::mail($p->email, [
            'bn' => $bn, 'subject' => 'হাতপাখা: এক বছর বিজ্ঞাপন ছাড়া', 'title' => 'ধন্যবাদ, এখন থেকে বিজ্ঞাপন ছাড়া',
            'lines' => ['আপনার অ্যাকাউন্টে ঢুকে থাকলে '.Bn::date($user->ad_free_until).' পর্যন্ত হাতপাখার কোনো পাতায় বিজ্ঞাপন দেখাবে না।',
                'এটা একবারের টাকা: নিজে থেকে আর কিছু কাটবে না। মেয়াদ শেষের এক সপ্তাহ আগে মনে করিয়ে দেব।'],
            'receipt' => Payments::receiptRows($p),
        ]);
    }

    /** A year's payment went back: that year is taken off (the ads return now, unless an earlier paid year still runs). */
    public static function yearRefunded(Payment $p): void
    {
        $user = User::find($p->ref_id);
        if ($user && $user->ad_free_source === 'yearly' && $user->ad_free_until) {
            $until = $user->ad_free_until->copy()->subDays(self::YEAR_DAYS);
            $user->forceFill(['ad_free_until' => $until->isFuture() ? $until : now()])->save();
        }
    }

    /**
     * A month's payment of a subscription went back: the account is ad-free only as far as the months still paid for
     * reach (a month and the grace after the latest one), so with none left the ads return now. Never moved forward.
     */
    public static function monthRefunded(Payment $p): void
    {
        $s = Supporter::find($p->ref_id);
        $user = $s?->user_id ? User::find($s->user_id) : null;
        if (! $user || ! in_array($user->ad_free_source, ['monthly', 'supporter'], true) || ! $user->ad_free_until?->isFuture()) {
            return;
        }
        $last = Payment::where('ref_id', $s->id)->where('status', 'paid')
            ->where(fn ($q) => $q->where('kind', 'supporter')->orWhere(fn ($q) => $q->where('kind', 'adfree')->where('item', 'month')))->latest('paid_at')->first()?->paid_at;
        $until = $last ? $last->copy()->addMonthNoOverflow()->addDays(self::GRACE_DAYS) : now();
        $until = $until->isFuture() ? $until : now();
        if ($until->lt($user->ad_free_until)) {
            $user->forceFill(['ad_free_until' => $until])->save();
        }
    }

    /**
     * A month of a subscription was paid (Supporters::charged): the account it belongs to reads without ads until a
     * month from now plus a few days' grace. Kind "adfree" always; kind "support" from SUPPORT_MIN rupees.
     */
    public static function monthPaid(Supporter $s): void
    {
        if ($s->kind !== 'adfree' && $s->amount_paise < self::SUPPORT_MIN * 100) {
            return;
        }
        $user = $s->user_id ? User::find($s->user_id) : self::verifiedUser($s->email);
        if (! $user) {
            return;   // paid while signed out: given when an account with the same verified address signs in (claim())
        }
        $s->user_id || $s->forceFill(['user_id' => $user->id])->save();
        self::extend($user, self::paidThrough($s), $s->kind === 'adfree' ? 'monthly' : 'supporter');
    }

    /** The day a subscription is paid up to: a month after its last charge, plus the grace. */
    public static function paidThrough(Supporter $s): CarbonInterface
    {
        return ($s->last_charged_at ?? now())->copy()->addMonthNoOverflow()->addDays(self::GRACE_DAYS);
    }

    private static function verifiedUser(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->whereNotNull('email_verified_at')->first();
    }

    /**
     * Someone signed in, or proved their address: a monthly support of ₹29 or more paid with that same address while
     * signed out now belongs to this account, and its paid-up time counts. Only a VERIFIED address claims anything.
     */
    public static function claim(User $user): void
    {
        if ($user->email_verified_at === null) {
            return;
        }
        $mine = Supporter::whereNull('user_id')->where('email', mb_strtolower((string) $user->email))->where('kind', 'support')
            ->where('amount_paise', '>=', self::SUPPORT_MIN * 100)->whereNotNull('last_charged_at')->get();
        foreach ($mine as $s) {
            $s->forceFill(['user_id' => $user->id])->save();
            if (self::paidThrough($s)->isFuture()) {
                self::extend($user, self::paidThrough($s), 'supporter');
            }
        }
    }

    /** The subscription that keeps this account ad-free month by month, if one is running. */
    public static function subscription(User $user): ?Supporter
    {
        return Supporter::where('user_id', $user->id)->whereIn('status', ['active', 'halted'])
            ->where(fn ($q) => $q->where('kind', 'adfree')->orWhere('amount_paise', '>=', self::SUPPORT_MIN * 100))->latest('id')->first();
    }

    /** Daily: a yearly subscriber whose year ends within a week gets one mail with the link to renew. Returns how many. */
    public static function remind(): int
    {
        $n = 0;
        $due = User::where('ad_free_source', 'yearly')->whereNull('ad_free_reminded_at')->where('ad_free_until', '>', now())->where('ad_free_until', '<=', now()->addDays(self::REMIND_DAYS))->limit(200)->get();
        foreach ($due as $user) {
            $user->forceFill(['ad_free_reminded_at' => now()])->save();
            Payments::mail($user->email, [
                'bn' => true, 'subject' => 'হাতপাখা: বিজ্ঞাপন ছাড়া পড়ার মেয়াদ শেষ হচ্ছে', 'title' => 'এক সপ্তাহ পরে মেয়াদ শেষ',
                'lines' => ['আপনার বিজ্ঞাপন ছাড়া পড়ার মেয়াদ '.Bn::date($user->ad_free_until).' তারিখে শেষ হবে। নিজে থেকে কোনো টাকা কাটবে না।',
                    'চালিয়ে যেতে চাইলে নিচের বোতামে আবার নিতে পারেন; বাকি দিনগুলো তার সঙ্গে যোগ হবে। না নিলে কিছু করতে হবে না: পড়া আগের মতোই বিনামূল্যে, শুধু বিজ্ঞাপন ফিরবে।'],
                'button' => 'আবার নিন', 'url' => self::url(),
            ]);
            $n++;
        }

        return $n;
    }

    /** Where it is offered: its block on the support page. */
    public static function url(): string
    {
        return Url::to('/pashe-thakun').'#adfree';
    }

    /** The owner's click in /desk: given by hand for so many days, or ended now. */
    public static function grant(User $user, int $days, User $by): void
    {
        $until = $days > 0 ? now()->addDays($days) : now();
        $user->forceFill(['ad_free_until' => $until, 'ad_free_source' => $days > 0 ? 'desk' : $user->ad_free_source, 'ad_free_reminded_at' => null])->save();
        AuditLog::record($days > 0 ? 'adfree.granted' : 'adfree.ended', null, ['user' => $user->id, 'days' => $days, 'by' => $by->id]);
    }

    /** /desk: accounts reading without ads now, by where it came from. */
    public static function counts(): array
    {
        $rows = User::where('ad_free_until', '>', now())->selectRaw('ad_free_source as k, count(*) as n')->groupBy('ad_free_source')->pluck('n', 'k');
        $out = array_fill_keys(array_keys(self::SOURCES), 0);
        foreach ($rows as $k => $n) {
            $out[$k ?: 'desk'] = ($out[$k ?: 'desk'] ?? 0) + (int) $n;
        }

        return $out;
    }
}
