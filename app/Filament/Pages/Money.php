<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\SponsorBooking;
use App\Models\Supporter;
use App\Models\User;
use App\Support\AdFree;
use App\Support\Bundles;
use App\Support\Payments;
use App\Support\Razorpay;
use App\Support\Supporters;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\WithFileUploads;

/**
 * D473–D477: everything about money on one page. What came in (this month and in all, by kind), what needs the owner,
 * monthly supporters by amount, accounts reading without ads, the printable bundles (sold, on or off, the ready PDF),
 * and the payments with a search, a refund button and a CSV file for the accountant. Admins only: it shows e-mail
 * addresses. A refund, an end of someone's monthly support and an ad-free grant are each one click here, recorded in
 * the audit log; nothing on this page happens by itself.
 */
class Money extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;
    use WithFileUploads;

    protected string $view = 'filament.pages.money';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'টাকা-পয়সা';

    protected static ?string $title = 'টাকা-পয়সা';

    protected static ?string $slug = 'money';

    protected static string|\UnitEnum|null $navigationGroup = 'হিসাব ও খাতা';

    protected static ?int $navigationSort = 1;

    /** Search the payments: an e-mail address, a receipt number (HP-000012 or 12) or a Razorpay id. */
    public string $q = '';

    /** bundle id => the PDF being uploaded */
    public array $pdf = [];

    public string $grantEmail = '';

    public int $grantDays = 30;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    /** What still needs the owner: sponsor bookings waiting for a look, and monthly payments Razorpay could not take. */
    public static function needs(): array
    {
        return [
            'sponsors' => SponsorBooking::where('status', 'paid_waiting')->count(),
            'halted' => Supporter::where('status', 'halted')->count(),
            'late' => SponsorBooking::where('status', 'paid_late')->count(),   // paid after the hold: next free days, or decline
            'stuck' => Payments::stuck()->count(),                              // paid, but what was bought could not be handed over
            'partial' => Payments::partRefunded()->count(),                     // a part sent back from Razorpay's dashboard
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => array_sum(self::needs()), 0, false);

        return $n ? \App\Support\Bn::num((string) $n) : null;
    }

    private function payments()
    {
        $q = trim($this->q);
        $number = preg_match('/^(?:HP-?)?0*([0-9]{1,9})$/i', $q, $m) ? (int) $m[1] : null;

        return Payment::query()->when($q !== '', fn ($query) => $query->where(function ($query) use ($q, $number) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';
            $query->where('email', 'like', $like)->orWhere('razorpay_payment_id', $q)->orWhere('razorpay_order_id', $q);
            if ($number !== null) {
                $query->orWhere('receipt_no', $number);
            }
        }));
    }

    public function getViewData(): array
    {
        $refunds = Payment::where('status', 'refunded');
        $tiers = Supporter::where('kind', 'support')->where('status', 'active')->selectRaw('amount_paise as k, count(*) as n')->groupBy('amount_paise')->orderBy('amount_paise')->pluck('n', 'k');
        $rows = $this->payments()->latest('id')->limit(50)->get();
        $sponsorIds = $rows->where('kind', 'sponsor')->pluck('ref_id')->filter()->all();

        return [
            'on' => Razorpay::enabled(),
            'hook' => filled(config('services.razorpay.webhook_secret')),
            'missing' => array_keys(array_filter(['RAZORPAY_KEY_ID' => blank(config('services.razorpay.key_id')), 'RAZORPAY_KEY_SECRET' => blank(config('services.razorpay.key_secret')),
                'RAZORPAY_WEBHOOK_SECRET' => blank(config('services.razorpay.webhook_secret'))])),
            'webhookUrl' => Payments::webhookUrl(), 'events' => Payments::EVENTS,
            'totals' => Payments::totals(),
            'refunds' => ['n' => (clone $refunds)->count(), 'paise' => (int) (clone $refunds)->sum('amount_paise')],
            'needs' => self::needs(),
            'refusal' => Supporters::refusal(),
            'tiers' => $tiers, 'supportersActive' => (int) $tiers->sum(),
            'adFree' => AdFree::counts(),
            'adFreeUsers' => User::where('ad_free_until', '>', now())->orderBy('ad_free_until')->limit(50)->get(['id', 'name', 'email', 'ad_free_until', 'ad_free_source']),
            'supporters' => Supporter::whereIn('status', ['active', 'halted'])->latest('id')->limit(50)->get(),
            'payments' => $rows, 'found' => $this->payments()->count(),
            'bookings' => $sponsorIds ? SponsorBooking::whereIn('id', $sponsorIds)->pluck('sponsor', 'id') : collect(),
            'bundles' => collect(Bundles::BUNDLES)->map(fn ($b, $id) => ['name' => $b['name'], 'rupees' => Bundles::PRICES[$b['size']], 'off' => Bundles::off($id), 'pdf' => Bundles::hasPdf($id),
                'sheets' => Bundles::get($id)['sheets'] ?? 0])->all(),
            'sales' => Bundles::sales(),
        ];
    }

    /** The whole payment goes back to the payer through Razorpay. */
    public function refund(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $p = Payment::findOrFail($id);
        [$ok, $error] = Payments::refund($p);
        AuditLog::record('payment.refund_clicked', null, ['payment' => $p->id, 'ok' => $ok]);
        // a month of a subscription went back: the subscription stops too, so next month takes nothing (the dialog says so)
        if ($ok && ($p->kind === 'supporter' || ($p->kind === 'adfree' && $p->item !== 'year')) && ($s = Supporter::find($p->ref_id))) {
            [$stopped] = Supporters::cancel($s);
            $stopped || Notification::make()->title(__('টাকা ফেরত গেছে, কিন্তু মাসিক টাকা কাটা বন্ধ করা গেল না; নিচের তালিকা থেকে বন্ধ করুন'))->warning()->send();
        }
        $ok ? Notification::make()->title(__('টাকা ফেরত দেওয়া হল; পেমেন্টকারীকে ই-মেলে জানানো হয়েছে'))->success()->send()
            : Notification::make()->title(__('ফেরত দেওয়া গেল না'))->body((string) $error)->danger()->send();
    }

    /** A payment whose hand-over kept failing: tried once more now. */
    public function retryFulfil(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $p = Payment::where('status', 'paid')->whereNull('fulfilled_at')->findOrFail($id);
        $ok = Payments::fulfil($p);
        AuditLog::record('payment.fulfil_clicked', null, ['payment' => $p->id, 'ok' => $ok]);
        $ok ? Notification::make()->title(__('যা কেনা হয়েছিল তা দেওয়া হল'))->success()->send()
            : Notification::make()->title(__('এবারও দেওয়া গেল না; সাইটের ত্রুটির তালিকায় কারণ আছে'))->danger()->send();
    }

    /** A part of a payment went back from Razorpay's dashboard: the owner has looked (nothing is taken back by itself). */
    public function seenPartRefund(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        Payments::partRefunded()->where('id', $id)->update(['refunded_at' => now()]);
        AuditLog::record('payment.part_refund_seen', null, ['payment' => $id]);
    }

    /** Stop someone's monthly payment (they asked, or the name should not run on). */
    public function stopSupporter(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        [$ok, $error] = Supporters::cancel(Supporter::findOrFail($id));
        $ok ? Notification::make()->title(__('মাসিক টাকা কাটা বন্ধ হল'))->success()->send()
            : Notification::make()->title(__('বন্ধ করা গেল না'))->body((string) $error)->danger()->send();
    }

    /** A supporter's name comes off the public thank-you list. */
    public function hideName(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        Supporter::findOrFail($id)->forceFill(['show_name' => false])->save();
        AuditLog::record('supporter.name_hidden', null, ['supporter' => $id]);
        Notification::make()->title(__('নামটি ধন্যবাদের তালিকা থেকে সরানো হল'))->success()->send();
    }

    /** Razorpay refused monthly payments earlier: try again (the monthly blocks show again until it refuses again). */
    public function retrySubscriptions(): void
    {
        abort_unless(static::canAccess(), 403);
        Supporters::retry();
        Notification::make()->title(__('মাসিক ব্যবস্থা আবার দেখানো হচ্ছে'))->success()->send();
    }

    public function toggleBundle(string $id): void
    {
        abort_unless(static::canAccess() && isset(Bundles::BUNDLES[$id]), 403);
        Bundles::setOff($id, ! Bundles::off($id));
        AuditLog::record('bundle.switch', null, ['bundle' => $id, 'off' => Bundles::off($id)]);
    }

    /** The ready PDF of a bundle: kept outside the public folder, given only to a buyer of that bundle. */
    public function savePdf(string $id): void
    {
        abort_unless(static::canAccess() && isset(Bundles::BUNDLES[$id]), 403);
        $file = $this->pdf[$id] ?? null;
        if (! $file || ! method_exists($file, 'getRealPath') || ! str_starts_with((string) @file_get_contents($file->getRealPath(), false, null, 0, 5), '%PDF-')) {
            Notification::make()->title(__('একটি PDF ফাইল বেছে নিন'))->danger()->send();

            return;
        }
        is_dir(dirname(Bundles::pdfPath($id))) || mkdir(dirname(Bundles::pdfPath($id)), 0750, true);
        copy($file->getRealPath(), Bundles::pdfPath($id));
        unset($this->pdf[$id]);
        AuditLog::record('bundle.pdf', null, ['bundle' => $id, 'bytes' => filesize(Bundles::pdfPath($id))]);
        Notification::make()->title(__('PDF রাখা হল; ক্রেতারা এখন "Download PDF" বোতাম পাবেন'))->success()->send();
    }

    public function removePdf(string $id): void
    {
        abort_unless(static::canAccess() && isset(Bundles::BUNDLES[$id]), 403);
        Bundles::hasPdf($id) && unlink(Bundles::pdfPath($id));
        AuditLog::record('bundle.pdf_removed', null, ['bundle' => $id]);
    }

    /** Give an account so many days without ads by hand. */
    public function grant(): void
    {
        abort_unless(static::canAccess(), 403);
        $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($this->grantEmail))])->first();
        if (! $user || $this->grantDays < 1 || $this->grantDays > 3660) {
            Notification::make()->title(__('এই ই-মেলে কোনো অ্যাকাউন্ট নেই, বা দিনের সংখ্যা ঠিক নয়'))->danger()->send();

            return;
        }
        AdFree::grant($user, $this->grantDays, auth()->user());
        $this->grantEmail = '';
        Notification::make()->title(__('অ্যাকাউন্টটিতে বিজ্ঞাপন বন্ধ করা হল'))->success()->send();
    }

    public function endAdFree(int $userId): void
    {
        abort_unless(static::canAccess(), 403);
        AdFree::grant(User::findOrFail($userId), 0, auth()->user());
        Notification::make()->title(__('অ্যাকাউন্টটিতে আবার বিজ্ঞাপন দেখাবে'))->success()->send();
    }

    /** Every payment that was paid or refunded, for the accountant. */
    public function export()
    {
        abort_unless(static::canAccess(), 403);
        AuditLog::record('payment.exported', null, ['count' => Payment::whereIn('status', ['paid', 'refunded'])->count()]);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['receipt_no', 'date_ist', 'kind', 'what', 'email', 'amount_inr', 'status', 'razorpay_payment_id', 'razorpay_order_id', 'razorpay_refund_id', 'refunded_at_ist']);
            $safe = fn (?string $v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;   // a cell that starts like a formula is written as text
            Payment::whereIn('status', ['paid', 'refunded'])->orderBy('receipt_no')->chunk(500, function ($rows) use ($out, $safe) {
                foreach ($rows as $p) {
                    fputcsv($out, [$p->receipt(), $p->paid_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i'), $p->kind, $safe(Payments::what($p)), $safe($p->email),
                        number_format($p->amount_paise / 100, 2, '.', ''), $p->status, $p->razorpay_payment_id, $p->razorpay_order_id, $p->razorpay_refund_id, $p->refunded_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i')]);
                }
            });
            fclose($out);
        }, 'hatpakha-payments.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
