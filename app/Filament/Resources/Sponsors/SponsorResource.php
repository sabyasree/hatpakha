<?php

namespace App\Filament\Resources\Sponsors;

use App\Enums\Role;
use App\Filament\Resources\Sponsors\Pages\CreateSponsor;
use App\Filament\Resources\Sponsors\Pages\EditSponsor;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Models\Sponsor;
use App\Support\Bn;
use App\Support\Lang;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * D512 (owner approved): the desk's record of sponsors and income. Admins only and desk only: no public page, no
 * price list, no payment; the বিজ্ঞাপন page is untouched. A line is never deleted (a ledger keeps its lines): one
 * that came to nothing is marked "বাতিল" and counts nowhere.
 */
class SponsorResource extends Resource
{
    use \App\Filament\Concerns\TranslatedResourceLabels;

    protected static ?string $model = Sponsor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'স্পনসরের হিসাব';

    protected static ?string $pluralModelLabel = 'স্পনসর ও আয়';

    protected static ?string $navigationLabel = 'স্পনসর ও আয়';

    protected static ?string $slug = 'sponsors';

    protected static string|\UnitEnum|null $navigationGroup = 'রিপোর্ট ও খাতা';   // D512

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Whole rupees, written the Indian way: ₹১২,৫০০ (₹12,500 in English). */
    public static function rupees(int $n): string
    {
        $s = (string) $n;
        if (strlen($s) > 3) {
            $s = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($s, 0, -3)).','.substr($s, -3);
        }

        return '₹'.Bn::num($s);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('কে'))->helperText(__('প্রতিষ্ঠান বা মানুষের নাম।'))->required()->maxLength(160),
            TextInput::make('contact')->label(__('যোগাযোগ'))->helperText(__('যাঁর সঙ্গে কথা হয়েছে: নাম, ই-মেল বা ফোন। না দিলেও চলে।'))->maxLength(190),
            Select::make('place')->label(__('কোন জায়গা'))->options(Lang::t(Sponsor::PLACES))->required()->native(false),
            Select::make('status')->label(__('অবস্থা'))->options(Lang::t(Sponsor::STATUS))->required()->default('enquiry')->native(false)
                ->helperText(__('"বাতিল হয়েছে" রাখলে এই লাইন কোনো হিসাবে ধরা হয় না।')),
            DatePicker::make('starts_on')->label(__('কবে থেকে'))->native(false)->displayFormat('d/m/Y'),
            DatePicker::make('ends_on')->label(__('কবে পর্যন্ত'))->native(false)->displayFormat('d/m/Y')->afterOrEqual('starts_on')
                ->validationMessages(['after_or_equal' => __('শেষের দিন শুরুর দিনের আগে হতে পারে না।')]),
            TextInput::make('amount')->label(__('কত টাকা (₹)'))->helperText(__('যা ঠিক হয়েছে, পুরো টাকায়। এখনও ঠিক না হলে ০ রাখুন।'))
                ->numeric()->integer()->minValue(0)->maxValue(100000000)->default(0)->required(),
            DatePicker::make('paid_on')->label(__('টাকা পাওয়ার দিন'))->native(false)->displayFormat('d/m/Y')
                ->helperText(__('টাকা হাতে এলে তবেই দিন। আয়ের হিসাব এই দিন ধরে হয়; ফাঁকা থাকলে টাকাটি "আসার কথা" হিসেবে দেখায়।')),
            Textarea::make('note')->label(__('টীকা'))->rows(4)->maxLength(5000)->columnSpanFull()
                ->helperText(__('কী কথা হয়েছে, কী দিতে হবে, পরের ধাপ। শুধু ডেস্কে থাকে; পাঠকেরা কিছুই দেখেন না।')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('এখনও কোনো স্পনসরের হিসাব নেই'))
            ->emptyStateDescription(__('কেউ স্পনসর করতে চাইলে বা টাকা দিলে এখানে লিখে রাখুন: কে, কোন জায়গা, কবে, কত। এটি শুধু আপনার খাতা; সাইটে কিছু দেখায় না।'))
            ->columns([
                TextColumn::make('name')->label(__('কে'))->searchable()->weight('bold')->wrap()
                    ->description(fn (Sponsor $record) => $record->contact),
                TextColumn::make('place')->label(__('কোন জায়গা'))->visibleFrom('md')->formatStateUsing(fn ($state) => __(Sponsor::PLACES[$state] ?? $state)),
                TextColumn::make('starts_on')->label(__('কবে'))->visibleFrom('md')
                    ->state(fn (Sponsor $record) => trim(($record->starts_on ? Bn::date($record->starts_on) : '').($record->ends_on ? ' – '.Bn::date($record->ends_on) : '')) ?: '—'),
                TextColumn::make('amount')->label(__('কত টাকা'))->formatStateUsing(fn ($state) => self::rupees((int) $state))->sortable()
                    ->description(fn (Sponsor $record) => $record->status === 'cancelled' ? null
                        : ($record->paid_on ? __('পাওয়া গেছে').': '.Bn::date($record->paid_on) : ($record->amount > 0 ? __('এখনও আসেনি') : null))),
                TextColumn::make('status')->label(__('অবস্থা'))->badge()->formatStateUsing(fn ($state) => __(Sponsor::STATUS[$state] ?? $state))
                    ->color(fn ($state) => ['enquiry' => 'warning', 'booked' => 'info', 'running' => 'success', 'cancelled' => 'gray'][$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label(__('অবস্থা'))->options(Lang::t(Sponsor::STATUS))])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSponsors::route('/'),
            'create' => CreateSponsor::route('/create'),
            'edit' => EditSponsor::route('/{record}/edit'),
        ];
    }
}
