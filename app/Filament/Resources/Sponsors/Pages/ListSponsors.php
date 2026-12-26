<?php

namespace App\Filament\Resources\Sponsors\Pages;

use App\Filament\Resources\Sponsors\SponsorResource;
use App\Models\Sponsor;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSponsors extends ListRecords
{
    protected static string $resource = SponsorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('নতুন লাইন'))];
    }

    /** The totals, above the list. */
    public function getSubheading(): ?string
    {
        $t = Sponsor::totals();

        return __('এই মাসে পাওয়া').': '.SponsorResource::rupees($t['month']).' · '.__('এই বছরে').': '.SponsorResource::rupees($t['year'])
            .' · '.__('ঠিক হয়েছে, এখনও আসেনি').': '.SponsorResource::rupees($t['due']);
    }
}
