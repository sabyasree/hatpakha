<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\SponsorBooking;
use App\Support\Sponsors;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D474: the sponsor bookings: those waiting for the owner first (with the AI's reason), then what is running, what is
 * to come and what has ended, each with its words as readers see them, its days, its payment and its counts.
 * Approve and decline are the owner's clicks; declining refunds the whole payment and tells the sponsor. Admins only.
 */
class SponsorDesk extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.sponsor-desk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'স্পনসর';

    protected static ?string $title = 'স্পনসর';

    protected static ?string $slug = 'sponsors';

    protected static string|\UnitEnum|null $navigationGroup = 'হিসাব ও খাতা';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => SponsorBooking::whereIn('status', ['paid_waiting', 'paid_late'])->count(), 0, false);

        return $n ? \App\Support\Bn::num((string) $n) : null;
    }

    public function getViewData(): array
    {
        $order = ['paid_late' => 0, 'paid_waiting' => 0, 'live' => 1, 'scheduled' => 2, 'ended' => 3, 'declined' => 4];

        return [
            'on' => Sponsors::enabled(),
            'bookings' => SponsorBooking::with('payment')->whereNotIn('status', ['unpaid', 'expired'])->latest('id')->limit(100)->get()->sortBy(fn ($b) => [$order[$b->status] ?? 9, -$b->id])->values(),
            'unpaid' => SponsorBooking::where('status', 'unpaid')->where('hold_until', '>', now())->count(),
            'auto' => \App\Support\Handover::on('sponsors'),
        ];
    }

    public function approve(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        Sponsors::approve(SponsorBooking::findOrFail($id), auth()->user())
            ? Notification::make()->title(__('অনুমোদন হল; ঠিক করা দিনে নিজে থেকে বসবে'))->success()->send()
            : Notification::make()->title(__('অনুমোদন করা গেল না: এই দিনগুলোতে অন্য একটি বুকিং আছে। ফিরিয়ে দিলে টাকা ফেরত যাবে।'))->danger()->send();
    }

    /** A booking paid late: the next free days of its place, approved with this click; the sponsor is told the days. */
    public function nextFree(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        Sponsors::moveToNextFree(SponsorBooking::findOrFail($id), auth()->user())
            ? Notification::make()->title(__('পরের ফাঁকা দিন দেওয়া হল; স্পনসরকে ই-মেলে জানানো হয়েছে'))->success()->send()
            : Notification::make()->title(__('সামনের তিন মাসে এই জায়গায় ফাঁকা দিন নেই। ফিরিয়ে দিলে টাকা ফেরত যাবে।'))->danger()->send();
    }

    public function decline(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        [$ok, $error] = Sponsors::decline(SponsorBooking::findOrFail($id), auth()->user());
        $ok ? Notification::make()->title(__('ফিরিয়ে দেওয়া হল; পুরো টাকা ফেরত গেছে আর স্পনসরকে ই-মেলে জানানো হয়েছে'))->success()->send()
            : Notification::make()->title(__('ফিরিয়ে দেওয়া গেল না'))->body((string) $error)->danger()->send();
    }
}
