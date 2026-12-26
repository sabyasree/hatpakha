<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Support\TeamOffice;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

/**
 * D414: the AI team's office, a live 3D room (owner, 2026-12-11). It only shows: who is working, what waits, what each
 * member cost and on what. Giving work, pausing and answering stay on the AI team page. The same facts are on the page
 * as a plain list, for screen readers and for a browser that cannot draw 3D.
 */
class AiOffice extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.ai-office';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'সেটিং ও এআই';   // D512

    protected static ?string $navigationLabel = 'এআই দলের অফিস';

    protected static ?string $title = 'এআই দলের অফিস';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    /** Scalars only (D18), one copy for each desk language; a few seconds old at most, so twenty-second refreshes from several tabs cost one reading. */
    public static function snapshot(): array
    {
        return Cache::remember('office:snapshot:'.app()->getLocale(), 20, fn () => TeamOffice::snapshot());
    }

    protected function getViewData(): array
    {
        return ['office' => static::snapshot(), 'teamUrl' => AiTeam::getUrl()];
    }
}
