<?php

namespace App\Filament\Resources\ContactMessages;

use App\Enums\Role;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** D89: messages from the contact and advertising forms. Read, reply from your own e-mail, mark done. */
class ContactMessageResource extends Resource
{
    use \App\Filament\Concerns\TranslatedResourceLabels;

    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $modelLabel = 'বার্তা';

    protected static ?string $pluralModelLabel = 'বার্তা';

    protected static ?string $navigationLabel = 'পাঠকের বার্তা';
    protected static string|\UnitEnum|null $navigationGroup = 'আপনার সিদ্ধান্ত';   // D512

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';   // D279: red = waiting for you, grey = for information
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[\App\Models\ContactMessage::where('status', 'new')->count(), 'টি নতুন বার্তা']]);   // D279: every number says what it counts
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = ContactMessage::where('status', 'new')->count()) ? \App\Support\Bn::num((string) $n) : null;
    }

    public static function table(Table $table): Table
    {
        $mark = fn (string $name, string $label, string $icon, string $status, string $color = 'gray') => Action::make($name)->label(__($label))->icon($icon)->color($color)
            ->visible(fn (ContactMessage $record) => $record->status !== $status)
            ->action(function (ContactMessage $record, $livewire) use ($status) {
                $record->forceFill(['status' => $status, 'handled_by' => auth()->id(), 'handled_at' => now()])->save();
                AuditLog::record('contact.'.$status, $record);
                // D512: says what it did; the menu's number follows
                \App\Filament\Support\Done::say($livewire, match ($status) {
                    'replied' => __('বার্তাটি "উত্তর দেওয়া" হিসেবে রাখা হল'),
                    'closed' => __('বার্তাটি "হয়ে গেছে" হিসেবে রাখা হল'),
                    default => __('বার্তাটি স্প্যামে রাখা হল'),
                },
                    __('উপরের "অবস্থা" ছাঁকনি বদলে এটি আবার দেখা যায়।'));
            });

        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('handler'))
            ->columns([
                TextColumn::make('status')->label(__('অবস্থা'))->badge()
                    ->formatStateUsing(fn ($state) => __(['new' => 'নতুন', 'replied' => 'উত্তর দেওয়া', 'closed' => 'হয়ে গেছে', 'spam' => 'স্প্যাম'][$state] ?? $state))
                    ->color(fn ($state) => ['new' => 'danger', 'replied' => 'success', 'spam' => 'gray'][$state] ?? 'info'),
                TextColumn::make('kind')->label(__('ফর্ম'))->visibleFrom('md')->formatStateUsing(fn ($state) => __(['advertise' => 'বিজ্ঞাপন', 'change' => 'লেখায় বদল'][$state] ?? 'যোগাযোগ')),
                TextColumn::make('topic')->label(__('বিষয়'))->visibleFrom('md')->formatStateUsing(fn ($state, ContactMessage $record) => __($record->topicLabel())),
                TextColumn::make('name')->label(__('নাম'))->searchable()->description(fn (ContactMessage $record) => $record->organisation),
                TextColumn::make('body')->label(__('বার্তা'))->limit(70)->searchable()->wrap(),
                TextColumn::make('created_at')->label(__('কবে'))->visibleFrom('md')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('অবস্থা'))->default('new')
                    ->options(['new' => __('নতুন'), 'replied' => __('উত্তর দেওয়া'), 'closed' => __('হয়ে গেছে'), 'spam' => __('স্প্যাম')]),
                SelectFilter::make('kind')->label(__('ফর্ম'))->options(['contact' => __('যোগাযোগ'), 'advertise' => __('বিজ্ঞাপন'), 'change' => __('লেখায় বদল')]),
            ])
            ->recordAction('read')
            ->recordActions([
                Action::make('read')->label(__('পড়ুন'))->icon('heroicon-o-envelope-open')
                    ->modalHeading(fn (ContactMessage $record) => __($record->topicLabel()))
                    ->modalContent(fn (ContactMessage $record) => \App\Filament\Support\Safe::view('filament.partials.contact-message', ['m' => $record]))
                    ->modalSubmitAction(false)->modalCancelActionLabel(__('জানালা বন্ধ')),
                Action::make('openPiece')->label(__('লেখাটি খুলুন'))->icon('heroicon-o-pencil-square')->color('gray')
                    ->visible(fn (ContactMessage $record) => (bool) $record->post())
                    ->url(fn (ContactMessage $record) => \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $record->post()])),
                self::replyAction(),
                // D512: a sponsor enquiry goes into the owner's record of sponsors and income (admins; desk only)
                Action::make('toSponsor')->icon('heroicon-o-banknotes')->color('gray')
                    ->label(fn (ContactMessage $record) => \App\Models\Sponsor::where('contact_message_id', $record->id)->exists() ? __('স্পনসরের খাতায় আছে') : __('স্পনসরের খাতায় তুলুন'))
                    ->visible(fn (ContactMessage $record) => $record->kind === 'advertise' && \App\Filament\Resources\Sponsors\SponsorResource::canAccess())
                    ->url(fn (ContactMessage $record) => ($s = \App\Models\Sponsor::where('contact_message_id', $record->id)->first())
                        ? \App\Filament\Resources\Sponsors\SponsorResource::getUrl('edit', ['record' => $s])
                        : \App\Filament\Resources\Sponsors\SponsorResource::getUrl('create').'?from='.$record->id),
                Action::make('reply')->label(__('নিজের ই-মেল থেকে'))->icon('heroicon-o-envelope')->color('gray')
                    ->url(fn (ContactMessage $record) => 'mailto:'.rawurlencode($record->email).'?subject='.rawurlencode('Re: হাতপাখা — '.$record->topicLabel()), shouldOpenInNewTab: true),
                $mark('replied', 'উত্তর দিয়েছি', 'heroicon-o-check', 'replied', 'success'),
                $mark('closed', 'হয়ে গেছে', 'heroicon-o-archive-box', 'closed'),
                $mark('spam', 'স্প্যাম', 'heroicon-o-no-symbol', 'spam'),
                \App\Filament\Support\Deleting::row(),
            ])
            ->toolbarActions([\Filament\Actions\BulkActionGroup::make([\App\Filament\Support\Deleting::bulk(\App\Models\ContactMessage::class)])]);
    }

    /** D280: write the answer in the desk; one e-mail to that person, and the message is marked answered. */
    public static function reply(ContactMessage $m, string $text): void
    {
        \Illuminate\Support\Facades\Notification::route('mail', $m->email)->notify(new \App\Notifications\ContactReply($m->name, $m->topicLabel(), trim($text)));
        $m->forceFill(['status' => 'replied', 'handled_by' => auth()->id(), 'handled_at' => now()])->save();
        AuditLog::record('contact.replied', $m, ['reply' => mb_substr(trim($text), 0, 2000)]);
    }

    public static function replyAction(string $name = 'answer'): Action
    {
        return Action::make($name)->label(__('উত্তর লিখুন'))->icon('heroicon-o-paper-airplane')->color('primary')
            ->modalHeading(__('পাঠকের বার্তার উত্তর'))
            ->schema(fn ($record, array $arguments) => [
                \Filament\Forms\Components\Placeholder::make('msg')->label(fn () => ($m = $record ?? ContactMessage::find($arguments['message'] ?? 0))?->name.' · '.$m?->email)
                    ->content(fn () => ($record ?? ContactMessage::find($arguments['message'] ?? 0))?->body),
                \Filament\Forms\Components\Textarea::make('text')->label(__('আপনার উত্তর (ই-মেলে যাবে)'))->required()->rows(6)->maxLength(3000),
            ])
            ->modalSubmitActionLabel(__('পাঠান'))
            ->action(function (array $data, $record, array $arguments) {
                $m = $record instanceof ContactMessage ? $record : ContactMessage::findOrFail((int) ($arguments['message'] ?? 0));
                self::reply($m, (string) $data['text']);
                \Filament\Notifications\Notification::make()->title(__('উত্তর পাঠানো হয়েছে'))->body(\App\Filament\Support\Done::offLive())->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListContactMessages::route('/')];
    }
}
