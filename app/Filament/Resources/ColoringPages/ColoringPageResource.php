<?php

namespace App\Filament\Resources\ColoringPages;

use App\Ai\ColoringArtist;
use App\Enums\Role;
use App\Filament\Resources\ColoringPages\Pages\ListColoringPages;
use App\Filament\Support\Safe;
use App\Models\ColoringPage;
use App\Support\Bn;
use App\Support\ColoringPages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The illustrated coloring pages in the desk. The pictures are our own line art, published when a release brings
 * them (App\Support\ColoringPages::sync); here they are listed, and one can be hidden ("বাদ") or shown again. The paid
 * image-model path (draw, draw again, approve a proposal: D42) appears only when COLORING_AI_DRAW is switched on.
 */
class ColoringPageResource extends Resource
{
    use \App\Filament\Concerns\TranslatedResourceLabels;

    protected static ?string $model = ColoringPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?string $modelLabel = 'রং করার ছবি';

    protected static ?string $pluralModelLabel = 'রং করার ছবি';

    protected static ?string $slug = 'coloring-pages';

    protected static string|\UnitEnum|null $navigationGroup = 'ছোটরা, শেখা ও খেলা';   // D512

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    public static function canCreate(): bool { return false; }

    public static function canEdit(Model $record): bool { return false; }

    public static function canDelete(Model $record): bool { return false; }

    public static function canDeleteAny(): bool { return false; }

    public static function isAdmin(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    /** Pictures drawn and waiting for a person to look. */
    public static function getNavigationBadge(): ?string
    {
        return ($n = ColoringPage::drawn()->count()) ? Bn::num((string) $n) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('টি আঁকা ছবি আপনার দেখার অপেক্ষায়');
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /** The picture, large, drawn safely (D191): a missing file never stops the list. */
    public static function preview(ColoringPage $p): \Illuminate\Support\HtmlString
    {
        return Safe::html(function () use ($p) {
            if (! $p->image_path) {
                return '<div style="aspect-ratio:400/518;display:grid;place-items:center;border:1px dashed #9ca3af;border-radius:8px;opacity:.75;padding:1rem;text-align:center">'
                    .e($p->queued_at ? __('আঁকার তালিকায় আছে; এক-দুই মিনিটে আঁকা হবে') : __('এখনও আঁকা হয়নি')).'</div>';
            }

            return '<a href="'.e($p->png()).'" target="_blank" rel="noopener"><img src="'.e($p->webp(900)).'" alt="'.e($p->title).'" loading="lazy" width="900" height="1165" '
                .'style="display:block;width:100%;height:auto;background:#fff;border:1px solid #d1d5db;border-radius:8px"></a>';
        });
    }

    public static function table(Table $table): Table
    {
        $cats = ColoringPages::categories();

        return $table
            ->defaultSort(fn ($query) => $query->orderByRaw("case status when 'drawn' then 0 when 'rejected' then 1 when 'approved' then 2 else 3 end")->orderByDesc('drawn_at')->orderBy('id'))
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->paginated([12, 24, 48])->defaultPaginationPageOption(12)
            ->emptyStateHeading(__('এখানে এখন কোনো ছবি নেই'))
            ->emptyStateDescription(__('ছবিগুলো আমাদের নিজেদের আঁকা; প্রতিটি নতুন রিলিজের সঙ্গে নিজে থেকেই এখানে ওঠে ও প্রকাশ হয়। কোনো ছবি সাইটে না রাখতে চাইলে "বাদ" টিপুন।'))
            ->columns([
                Stack::make([
                    TextColumn::make('image_path')->label(__('ছবি'))->state(fn (ColoringPage $record) => $record->id)
                        ->formatStateUsing(fn (ColoringPage $record) => self::preview($record)),
                    TextColumn::make('title')->label(__('শিরোনাম'))->weight('bold')->searchable(['title', 'slug', 'subject'])
                        ->description(fn (ColoringPage $record) => $record->subject),
                    TextColumn::make('status')->label(__('অবস্থা'))->badge()
                        ->formatStateUsing(fn ($state) => __(ColoringPage::STATUSES[$state] ?? $state))
                        ->color(fn ($state) => ['drawn' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray')
                        ->description(fn (ColoringPage $record) => trim(($cats[$record->category]['name'] ?? $record->category).' · '.$record->ageLabel()
                            .($record->note ? ' · '.$record->note : '').($record->queued_at ? ' · '.__('আঁকার তালিকায়') : ''))),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('অবস্থা'))->options(\App\Support\Lang::t(ColoringPage::STATUSES)),
                SelectFilter::make('category')->label(__('বিভাগ'))->options(array_map(fn ($c) => $c['name'], $cats)),
            ])
            ->recordActions([
                // The owner's click: nothing is on the site before this (D42).
                Action::make('approve')->label(__('অনুমোদন (প্রকাশ)'))->icon('heroicon-o-check')->color('success')
                    ->visible(fn (ColoringPage $record) => self::isAdmin() && $record->image_path && in_array($record->status, ['drawn', 'rejected'], true))
                    ->action(function (ColoringPage $record) {
                        $ok = $record->approve(auth()->id());
                        Notification::make()->title($ok ? __('প্রকাশিত হল') : __('ছবির ফাইলটি পাওয়া গেল না; আবার আঁকান'))->{$ok ? 'success' : 'danger'}()->send();
                    }),
                Action::make('reject')->label(__('বাদ'))->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn (ColoringPage $record) => in_array($record->status, ['drawn', 'approved'], true))
                    ->requiresConfirmation(fn (ColoringPage $record) => $record->status === 'approved')
                    ->modalDescription(__('ছবিটি সাইট থেকে সরে যাবে।'))
                    ->action(fn (ColoringPage $record) => $record->reject()),
                Action::make('redraw')->label(fn (ColoringPage $record) => $record->image_path ? __('আবার আঁকান') : __('আঁকান'))->icon('heroicon-o-arrow-path')->color('gray')
                    ->visible(fn (ColoringPage $record) => self::isAdmin() && ColoringArtist::enabled() && ! $record->isArt() && ! $record->queued_at)
                    ->requiresConfirmation()
                    ->modalDescription(fn (ColoringPage $record) => __('একটি ছবি আঁকাতে খরচ প্রায় $').number_format(ColoringArtist::price(), 2).__('। এক-দুই মিনিটে নতুন ছবি এখানে আসবে; আপনি অনুমোদন না করা পর্যন্ত সাইটে যাবে না।')
                        .($record->status === 'approved' ? ' '.__('এখনকার ছবিটি সাইট থেকে সরে যাবে।') : ''))
                    ->action(function (ColoringPage $record) {
                        if ($why = ColoringArtist::blocked()) {
                            Notification::make()->title(__('এখন আঁকানো যাচ্ছে না'))->body(\App\Filament\Support\AiOff::say($why))->warning()->send();

                            return;
                        }
                        $record->queue();
                        Notification::make()->title(__('আঁকার তালিকায় গেল'))->success()->send();
                    }),
                Action::make('retitle')->label(__('শিরোনাম বদলান'))->icon('heroicon-o-pencil')->color('gray')
                    ->fillForm(fn (ColoringPage $record) => ['title' => $record->title])
                    ->schema([\Filament\Forms\Components\TextInput::make('title')->label(__('শিরোনাম'))->required()->maxLength(160)
                        ->helperText(__('ইংরেজিতে, যেমন "Elephant Coloring Page"। কোনো ব্র্যান্ড, চরিত্র বা সিনেমার নাম নয়। ঠিকানা বদলায় না।'))])
                    ->action(function (ColoringPage $record, array $data) {
                        $record->update(['title' => mb_substr(trim(strip_tags((string) $data['title'])), 0, 160)]);
                        Notification::make()->title(__('বদলানো হয়েছে'))->success()->send();
                    }),
                Action::make('open')->label(__('পাতাটি দেখুন'))->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->visible(fn (ColoringPage $record) => $record->status === 'approved')
                    ->url(fn (ColoringPage $record) => $record->url())->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')->label(__('বেছে নেওয়াগুলো অনুমোদন (প্রকাশ)'))->icon('heroicon-o-check')->color('success')
                        ->visible(fn () => self::isAdmin())->requiresConfirmation()
                        ->modalDescription(__('বেছে নেওয়া আঁকা ছবিগুলো সাইটে প্রকাশ হবে। প্রতিটি ছবি আগে দেখে নিন: অক্ষর, সংখ্যা আর পতাকা ঠিক আছে কি না।'))
                        ->action(function (Collection $records) {
                            $n = $records->filter(fn (ColoringPage $p) => in_array($p->status, ['drawn', 'rejected'], true) && $p->approve(auth()->id()))->count();
                            Notification::make()->title(Bn::num((string) $n).__('টি ছবি প্রকাশিত হল'))->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('rejectSelected')->label(__('বেছে নেওয়াগুলো বাদ'))->icon('heroicon-o-x-mark')->color('danger')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->filter(fn (ColoringPage $p) => in_array($p->status, ['drawn', 'approved'], true))->each->reject())
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListColoringPages::route('/')];
    }
}
