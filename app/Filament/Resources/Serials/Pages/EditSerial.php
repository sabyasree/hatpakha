<?php

namespace App\Filament\Resources\Serials\Pages;

use App\Filament\Resources\Serials\SerialResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSerial extends EditRecord
{
    protected static string $resource = SerialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')->label(__('ধারাবাহিক শুরু করুন'))->icon('heroicon-o-play')->color('success')->requiresConfirmation()
                ->modalDescription(fn () => $this->record->isDaily() && isset(\App\Ai\SerialWriter::WRITERS[$this->record->writer]) && ! $this->record->shelf_key
                    ? __('ধারাবাহিকের পাতা চালু হবে। প্রথম পর্ব আপনি নিজে দেখে প্রকাশ করবেন; তারপর রোজ একটি করে পর্ব লেখা হবে, যাচাই হবে আর নিজে থেকে প্রকাশ হবে ("নিজে থেকে চলা কাজ" পাতায় বন্ধ করা যায়)।')
                    : __('ধারাবাহিকের পাতা চালু হবে। প্রতিটি পর্ব তবুও আপনি নিজে দেখে প্রকাশ করবেন; লেখক এক সপ্তাহ আগে পরের পর্বের খসড়া রাখবেন।'))
                ->visible(fn () => in_array($this->record->status, ['proposed', 'paused'], true))
                ->action(function () {
                    $this->save();
                    SerialResource::start($this->record);
                    Notification::make()->title(__('ধারাবাহিক চালু হয়েছে'))->success()->send();
                }),
            // D425 (owner: "no way to reject the proposals… no way to convert proposal to normal piece")
            Action::make('makeSingle')->label(__('ধারাবাহিক নয়, একক লেখা হিসেবে নিন'))->icon('heroicon-o-document-text')->color('gray')
                ->visible(fn () => $this->record->isWriterProposal())
                ->requiresConfirmation()->modalHeading(__('একক লেখা হিসেবে নেবেন?'))
                ->modalDescription(__('প্রস্তাবটি বন্ধ হবে। পর্ব ১ একটি সাধারণ লেখা হয়ে "লেখা" তালিকায় যেমন ছিল তেমন থাকবে: সেখানে অন্য লেখার মতোই মনোনীত, বদল চাই বা বাতিল করবেন। লেখক এখন কোনো ই-মেল পাবেন না; লেখাটি নিয়ে সিদ্ধান্তের ই-মেলেই জানবেন। চাইলে সেই ই-মেলের বার্তায় লিখে দিন যে এটি একক লেখা হিসেবে নেওয়া হল।'))
                ->modalSubmitActionLabel(__('একক লেখা করুন'))
                ->action(function () {
                    $p = $this->record->makeSingle();
                    Notification::make()->title(__('প্রস্তাব বন্ধ হল; লেখাটি এখন সাধারণ লেখা'))->success()->send();
                    $this->redirect($p ? \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $p]) : SerialResource::getUrl());
                }),
            Action::make('declineProposal')->label(__('প্রস্তাব বাতিল করুন'))->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn () => $this->record->isWriterProposal())
                ->modalHeading(__('ধারাবাহিকের প্রস্তাব বাতিল'))
                ->modalDescription(fn () => ($this->record->episodes()->whereIn('status', ['pending', 'changes', 'confirm'])->exists()
                    ? __('প্রস্তাব বন্ধ হবে আর পর্ব ১ এবার নেওয়া হবে না। লেখক নিচের বার্তাসহ একটি ই-মেল পাবেন। "লেখককে পাঠান" না টিপলে কিছু যায় না।')
                    : __('প্রস্তাব বন্ধ হবে। এর কোনো পর্ব সিদ্ধান্তের অপেক্ষায় নেই, তাই লেখকের কাছে ই-মেল যাবে না।'))
                    .' '.__('লেখাটি গল্প হিসেবে ভালো হলে "ধারাবাহিক নয়, একক লেখা হিসেবে নিন" বেছে নিন।'))
                ->schema([
                    \Filament\Forms\Components\Textarea::make('note')->label(__('লেখককে বার্তা'))->required()->rows(6)->maxLength(2000)
                        ->default('আপনার ধারাবাহিকের প্রস্তাব আর প্রথম পর্ব পড়লাম। এবার এটি ধারাবাহিক হিসেবে নিতে পারছি না। অন্য লেখা, বা পরে নতুন কোনো ধারাবাহিকের প্রস্তাব পাঠাতে পারেন।'),   // the writer's e-mail is in Bengali whatever the desk's language
                ])
                ->modalSubmitActionLabel(__('লেখককে পাঠান'))
                ->action(function (array $data) {
                    $n = \App\Support\Review::rejectProposal($this->record, auth()->user(), (string) $data['note']);
                    Notification::make()->title($n ? __('প্রস্তাব বাতিল হল, লেখককে ই-মেল পাঠানো হয়েছে') : __('প্রস্তাব বাতিল হল'))->body($n ? \App\Filament\Support\Done::offLive() : null)->success()->send();
                    $this->redirect(SerialResource::getUrl());
                }),
            // D214: one button for a detective case: the owner has read the solution, the rest runs itself
            Action::make('startCase')->label(__('সমাধান পড়েছি, কেস শুরু করুন'))->icon('heroicon-o-play')->color('success')
                ->visible(fn () => $this->record->writer === 'serial_detective' && $this->record->status === 'proposed' && $this->record->episodes()->where('status', 'draft')->exists())
                ->requiresConfirmation()->modalHeading(__('কেস শুরু করবেন?'))
                ->modalDescription(__('প্রথম পর্ব পরের শনিবার সকাল ৯টায় (ভারতীয় সময়) প্রকাশ হবে। তারপর প্রতি সপ্তাহে একটি করে পর্ব যাচাই হয়ে নিজে থেকে প্রকাশ হবে। যেকোনো পর্ব আপনি থামাতে পারবেন।'))
                ->action(function () {
                    $at = \App\Support\Handover::startCase($this->record, auth()->user());
                    $at ? Notification::make()->title(__('কেস শুরু হল। প্রথম পর্ব প্রকাশ হবে: ').\App\Support\Bn::num($at->copy()->timezone('Asia/Kolkata')->format('d/m, H:i')))->success()->send()
                        : Notification::make()->title(__('শুরু করা গেল না: প্রথম পর্বের খসড়া নেই'))->warning()->send();
                    $this->redirect(SerialResource::getUrl('edit', ['record' => $this->record]));
                }),
            Action::make('next')->label(__('পরের পর্ব লেখান'))->icon('heroicon-o-pencil-square')->color('gray')
                ->visible(fn () => in_array($this->record->status, ['proposed', 'active'], true) && isset(\App\Ai\SerialWriter::WRITERS[$this->record->writer]) && ! $this->record->shelf_key && ! $this->record->user_id)   // D437: never a ready-written serial
                ->action(function () {
                    if (\App\Filament\Support\AiOff::stops($this->record->writer, 'next')) {   // D512
                        return;
                    }
                    \App\Ai\TeamJobs::queue($this->record->writer, 'next');
                    Notification::make()->title(__('এআই দল কাজটি নিয়েছে'))->body(__('কয়েক মিনিটে এখানে দেখা যাবে।'))->success()->send();
                }),
            Action::make('pause')->label(__('থামান'))->icon('heroicon-o-pause')->color('gray')->requiresConfirmation()
                ->visible(fn () => $this->record->status === 'active')
                ->action(fn () => $this->record->forceFill(['status' => 'paused'])->save()),
            Action::make('finish')->label(__('শেষ হয়েছে'))->icon('heroicon-o-flag')->color('gray')->requiresConfirmation()
                ->modalDescription(__('শেষ পর্ব প্রকাশের পরে টিপুন। পাতায় "সমাপ্ত" দেখাবে, নতুন পর্ব আর লেখা হবে না।'))
                ->visible(fn () => in_array($this->record->status, ['active', 'paused'], true))
                ->action(fn () => $this->record->forceFill(['status' => 'finished'])->save()),
            Action::make('open')->label(__('পাতা দেখুন'))->icon('heroicon-o-eye')->color('gray')
                ->visible(fn () => $this->record->isPublic())->url(fn () => $this->record->url(), shouldOpenInNewTab: true),
            \App\Filament\Support\Deleting::page(static::$resource),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['title'] = strip_tags($data['title']);
        $data['logline'] = strip_tags((string) ($data['logline'] ?? ''));
        if (! SerialResource::mayBeDaily($this->record) || ! in_array($data['cadence'] ?? null, ['daily', 'weekly'], true)) {
            unset($data['cadence']);   // D434: a writer's serial and the detective series stay weekly, whatever is sent
        }

        return $data;
    }
}
