<?php

namespace App\Filament\Resources\ReaderEntries;

use App\Enums\Role;
use App\Filament\Resources\ReaderEntries\Pages\ListReaderEntries;
use App\Models\ReaderEntry;
use App\Models\ReaderPrompt;
use App\Support\Bn;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** D175: পাঠকের কলম in the desk. What readers sent, what the AI thinks, the picks; the owner publishes. */
class ReaderEntryResource extends Resource
{
    use \App\Filament\Concerns\TranslatedResourceLabels;

    protected static ?string $model = ReaderEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $modelLabel = 'পাঠকের কলম';

    protected static ?string $pluralModelLabel = 'পাঠকের কলম';

    protected static ?string $slug = 'reader-entries';
    protected static string|\UnitEnum|null $navigationGroup = 'সংখ্যা ও প্রকাশ';   // D512

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    public static function canCreate(): bool { return false; }

    public static function canEdit(Model $record): bool { return false; }

    public static function canDelete(Model $record): bool { return false; }

    public static function canDeleteAny(): bool { return false; }

    /** A week waiting for the owner's "publish". */
    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[\App\Models\ReaderPrompt::where('status', 'closed')->whereHas('entries', fn ($q) => $q->where('status', 'picked'))->count(), 'টি সপ্তাহের বাছাই প্রকাশের অপেক্ষায়']]);   // D279: every number says what it counts
    }

    public static function getNavigationBadge(): ?string
    {
        return ReaderPrompt::where('status', 'closed')->whereHas('entries', fn ($q) => $q->where('status', 'picked'))->exists() ? __('বাছাই তৈরি') : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';   // D279: red = waiting for you, grey = for information
    }

    public static function table(Table $table): Table
    {
        $can = fn (ReaderEntry $r) => $r->prompt?->status !== 'published';

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('prompt'))
            ->defaultSort(fn ($query) => $query->orderByDesc('reader_prompt_id')->orderByRaw("case status when 'picked' then 0 when 'ok' then 1 when 'new' then 2 when 'flagged' then 3 else 4 end")->orderByDesc('ai_score')->orderBy('id'))
            ->emptyStateHeading(__('এখনও কোনো লেখা আসেনি'))
            ->emptyStateDescription(__('প্রতি সোমবার নতুন বিষয় খোলে আর পাঠকদের ডাকার পোস্ট তৈরি হয়। পাঠকেরা /kolom/ পাতায় লেখেন।'))
            ->columns([
                // Owner, 2026-11-23 ("too tough to read"): the writing gets the room, in readable lines with its own line breaks;
                // the AI's note sits in a narrower column that wraps.
                TextColumn::make('body')->label(__('লেখা'))->wrap()->searchable()
                    ->formatStateUsing(fn ($state) => new \Illuminate\Support\HtmlString(nl2br(e(trim((string) $state)))))
                    ->extraCellAttributes(['style' => 'min-width:22rem;width:42%;vertical-align:top'])
                    ->extraAttributes(['style' => 'font-size:1.05rem;line-height:1.75;max-width:40rem'])
                    ->description(fn (ReaderEntry $record) => '— '.$record->name.($record->anonymous ? ' ('.__('নাম গোপন চান').')' : '')),
                TextColumn::make('prompt.title')->label(__('বিষয়'))->visibleFrom('md')->wrap()->toggleable()->extraCellAttributes(['style' => 'min-width:6.5rem;vertical-align:top']),
                TextColumn::make('status')->label(__('অবস্থা'))->badge()->extraCellAttributes(['style' => 'vertical-align:top'])
                    ->formatStateUsing(fn ($state) => __(ReaderEntry::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => ['picked' => 'success', 'ok' => 'info', 'flagged' => 'danger', 'rejected' => 'gray'][$state] ?? 'warning'),
                TextColumn::make('ai_score')->label(__('এআই'))->visibleFrom('md')->placeholder('—')
                    ->formatStateUsing(fn ($state) => Bn::num((string) $state).__(' / ১০'))
                    ->description(fn (ReaderEntry $record) => $record->ai_note)->wrap()
                    ->extraCellAttributes(['style' => 'min-width:12rem;max-width:18rem;vertical-align:top']),
                TextColumn::make('created_at')->label(__('কবে'))->visibleFrom('md')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('reader_prompt_id')->label(__('বিষয়'))->relationship('prompt', 'title'),
                SelectFilter::make('status')->label(__('অবস্থা'))->options(\App\Support\Lang::t(ReaderEntry::STATUSES)),
            ])
            ->recordActions([
                Action::make('pick')->label(__('বাছাইয়ে নিন'))->icon('heroicon-o-star')->color('success')
                    ->visible(fn (ReaderEntry $record) => $can($record) && $record->status !== 'picked')
                    ->action(function (ReaderEntry $record, $livewire) {
                        $record->update(['status' => 'picked']);
                        \App\Filament\Support\Done::say($livewire, __('বাছাইয়ে নেওয়া হল'));
                    }),
                Action::make('unpick')->label(__('বাছাই থেকে সরান'))->icon('heroicon-o-minus-circle')->color('gray')
                    ->visible(fn (ReaderEntry $record) => $can($record) && $record->status === 'picked')
                    ->action(function (ReaderEntry $record, $livewire) {
                        $record->update(['status' => 'ok']);
                        \App\Filament\Support\Done::say($livewire, __('বাছাই থেকে সরানো হল'));
                    }),
                Action::make('reject')->label(__('বাদ'))->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn (ReaderEntry $record) => $record->status !== 'rejected')
                    ->requiresConfirmation(fn (ReaderEntry $record) => $record->prompt?->status === 'published')
                    ->modalDescription(__('লেখাটি পাতা থেকে সরে যাবে।'))
                    ->action(function (ReaderEntry $record, $livewire) {
                        $record->update(['status' => 'rejected']);
                        \App\Filament\Support\Done::say($livewire, __('লেখাটি বাদ দেওয়া হল'));
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReaderEntries::route('/')];
    }
}
