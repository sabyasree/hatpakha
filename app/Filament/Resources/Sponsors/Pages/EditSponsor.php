<?php

namespace App\Filament\Resources\Sponsors\Pages;

use App\Filament\Resources\Sponsors\SponsorResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditSponsor extends EditRecord
{
    protected static string $resource = SponsorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // the enquiry this line began with, when there was one
            Action::make('enquiry')->label(__('প্রথম বার্তাটি দেখুন'))->icon('heroicon-o-envelope-open')->color('gray')
                ->visible(fn () => $this->record->message !== null)
                ->modalHeading(fn () => __($this->record->message->topicLabel()))
                ->modalContent(fn () => \App\Filament\Support\Safe::view('filament.partials.contact-message', ['m' => $this->record->message]))
                ->modalSubmitAction(false)->modalCancelActionLabel(__('জানালা বন্ধ')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return SponsorResource::getUrl('index');
    }
}
