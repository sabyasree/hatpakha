<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Support\ReaderSignals;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * D438 (owner, 2026-12-17: "how to get feedback from the users … how they feel, what they want more, what is not good"):
 * what readers tell us without a form, on one page: the sign-in box (how many met it, how many signed in, why not),
 * searches that found nothing, how sending a piece went for writers, and how far readers get.
 */
class ReaderSignalsPage extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.reader-signals';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'পাঠক কী বলছেন';

    protected static ?string $title = 'পাঠক কী বলছেন';

    protected static ?string $slug = 'reader-signals';

    protected static string|\UnitEnum|null $navigationGroup = 'রিপোর্ট ও খাতা';   // D512

    protected static ?int $navigationSort = 3;

    #[Url]
    public int $days = 30;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public function show(int $days): void
    {
        $this->days = in_array($days, [7, 30, 90], true) ? $days : 30;
    }

    public function getViewData(): array
    {
        return ['r' => ReaderSignals::report(in_array($this->days, [7, 30, 90], true) ? $this->days : 30)];
    }
}
