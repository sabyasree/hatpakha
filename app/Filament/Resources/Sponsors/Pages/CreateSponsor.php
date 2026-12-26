<?php

namespace App\Filament\Resources\Sponsors\Pages;

use App\Filament\Resources\Sponsors\SponsorResource;
use App\Models\ContactMessage;
use App\Models\Sponsor;
use Filament\Resources\Pages\CreateRecord;

class CreateSponsor extends CreateRecord
{
    protected static string $resource = SponsorResource::class;

    /** The enquiry this line begins with (?from=ID from পাঠকের বার্তা): its name, contact and place are filled in. */
    public ?int $from = null;

    public function mount(): void
    {
        parent::mount();
        $message = ($id = (int) request()->query('from')) ? ContactMessage::where('kind', 'advertise')->find($id) : null;
        if ($message) {
            $this->from = $message->id;
            $this->form->fill([
                'name' => $message->organisation ?: $message->name,
                'contact' => $message->name.' · '.$message->email.($message->phone ? ' · '.$message->phone : ''),
                'place' => Sponsor::FROM_TOPIC[$message->topic] ?? 'advert',
                'status' => 'enquiry', 'amount' => 0,
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['created_by' => auth()->id(), 'contact_message_id' => $this->from && ContactMessage::where('kind', 'advertise')->whereKey($this->from)->exists() ? $this->from : null];
    }

    protected function getRedirectUrl(): string
    {
        return SponsorResource::getUrl('index');
    }
}
