<?php

namespace App\Filament\Resources\Serials;

use App\Enums\Role;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Serials\Pages\EditSerial;
use App\Filament\Resources\Serials\Pages\ListSerials;
use App\Models\AuditLog;
use App\Models\EditorTask;
use App\Models\Post;
use App\Models\Serial;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** D108: serial stories. The AI serial writers propose and draft; the owner starts, edits and publishes each episode. */
class SerialResource extends Resource
{
    use \App\Filament\Concerns\TranslatedResourceLabels;

    protected static ?string $model = Serial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $modelLabel = 'ধারাবাহিক';

    protected static ?string $pluralModelLabel = 'ধারাবাহিক';
    protected static string|\UnitEnum|null $navigationGroup = 'আপনার সিদ্ধান্ত';   // D512

    protected static ?int $navigationSort = 2;

    public const STATUS = ['proposed' => 'প্রস্তাব', 'active' => 'চলছে', 'paused' => 'থামানো', 'finished' => 'শেষ', 'dropped' => 'বাদ দেওয়া'];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;   // the serial writers propose; see "নতুন ধারাবাহিক চাই"
    }

    public static function getNavigationBadge(): ?string
    {
        // D279 (owner: "a number beside the series menu, but I can't tell which"): new proposals AND new episodes
        return ($n = \App\Support\DeskInbox::serialCount()) ? \App\Support\Bn::num((string) $n) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::serialTooltip();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->label(__('নাম'))->required()->maxLength(150),
            Textarea::make('logline')->label(__('এক-দুই লাইনে গল্প (পাঠক দেখবেন)'))->rows(2)->maxLength(400)
                ->helperText(__('ফাঁকা থাকলে ধারাবাহিকের পাতায় আর প্রথম পাতায় নামের নিচে কিছু দেখা যায় না। লেখকেরা এখন জমা দেওয়ার সময়েই এটি লেখেন।')),
            // D434: the desk's own serials go out daily (the owner may put one back to weekly); a writer's serial and the detective series are weekly
            Select::make('cadence')->label(__('নতুন পর্ব কত ঘন ঘন'))->options(['daily' => __('প্রতিদিন'), 'weekly' => __('প্রতি সপ্তাহে')])->required()->live()->selectablePlaceholder(false)
                ->visible(fn (?Serial $record) => self::mayBeDaily($record))
                ->helperText(__('প্রতিদিন: রোজ সকাল ৯টায় একটি পর্ব। প্রতি সপ্তাহে: নিচের দিনে একটি পর্ব। বদলালে শুধু এর পরে দিন পাওয়া পর্বগুলো নতুন নিয়মে যাবে; আগে থেকে দিন দেওয়া পর্ব যেমন আছে থাকবে।')),
            Select::make('day')->label(__('নতুন পর্ব কোন দিন'))->options(\App\Support\Lang::t(Serial::DAYS))->required()
                ->visible(fn (?Serial $record, \Filament\Schemas\Components\Utilities\Get $get) => ! self::mayBeDaily($record) || $get('cadence') !== 'daily'),
            // D193: a writer's own serial: who proposed it and their plan for the whole story
            Section::make(__('লেখকের প্রস্তাব'))->visible(fn (?Serial $record) => (bool) $record?->user_id)->schema([
                \Filament\Forms\Components\Placeholder::make('writer_plan')->hiddenLabel()->content(fn (?Serial $record) => new HtmlString(
                    '<p><b>'.e(__('লেখক')).':</b> '.e((string) \App\Models\User::find($record?->user_id)?->name).' · <b>'.e(__('আনুমানিক পর্ব')).':</b> '.e(\App\Support\Bn::num((string) (int) $record?->planned_count)).'</p>'
                    .'<p style="white-space:pre-line;margin-top:.5rem">'.e((string) $record?->plan).'</p>'
                    .($record?->status === 'proposed' ? '<p style="opacity:.75;margin-top:.5rem">'.e(__('প্রথম পর্বটি “লেখা” পাতায় অপেক্ষায় আছে। সেটি মনোনীত করলে ধারাবাহিক শুরু হবে। ধারাবাহিক হিসেবে না নিতে চাইলে উপরে “প্রস্তাব বাতিল করুন”, আর গল্পটি একক লেখা হিসেবে নিতে চাইলে “ধারাবাহিক নয়, একক লেখা হিসেবে নিন”। এই ধারাবাহিকের পর্ব লেখক নিজেই লেখেন, এআই লেখে না।')).'</p>' : ''))),
            ]),
            Section::make(__('গল্পের পরিকল্পনা (শুধু ডেস্কে)'))->collapsible()->visible(fn (?Serial $record) => ! $record?->user_id)->schema([
                \Filament\Forms\Components\Placeholder::make('bible_view')->hiddenLabel()->content(fn (?Serial $record) => new HtmlString(self::bibleHtml($record))),
            ]),
            Section::make(__('পর্ব'))->collapsible()->schema([
                \Filament\Forms\Components\Placeholder::make('episodes_view')->hiddenLabel()->content(fn (?Serial $record) => new HtmlString(self::episodesHtml($record))),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('নাম'))->searchable()->description(fn (Serial $s) => __($s->genre ?? '')),
                TextColumn::make('status')->visibleFrom('md')->label(__('অবস্থা'))->badge()
                    ->formatStateUsing(fn ($state) => __(self::STATUS[$state] ?? $state))
                    ->color(fn ($state) => ['proposed' => 'warning', 'active' => 'success'][$state] ?? 'gray'),
                TextColumn::make('day')->visibleFrom('md')->label(__('কবে'))->state(fn (Serial $s) => $s->isDaily() ? __('প্রতিদিন') : __('প্রতি সপ্তাহে').' · '.__(Serial::DAYS[(int) $s->day] ?? 'শনিবার')),
                TextColumn::make('episodes_count')->visibleFrom('md')->counts('episodes')->label(__('পর্ব')),
                // D279: what waits for the editor in this serial, with one click to it
                TextColumn::make('waiting')->label(__('এখন কী করবেন'))->state(fn (Serial $s) => self::waitingText($s))
                    ->url(fn (Serial $s) => ($p = self::waitingEpisode($s)) ? PostResource::getUrl('edit', ['record' => $p]) : null)
                    ->color('danger')->weight('bold')->placeholder('—')->wrap(),
            ])
            ->recordActions([
                EditAction::make()->label(__('খুলুন')),
                Action::make('open')->label(__('পাতা দেখুন'))->icon('heroicon-o-eye')->color('gray')
                    ->visible(fn (Serial $record) => $record->isPublic())->url(fn (Serial $record) => $record->url(), shouldOpenInNewTab: true),
                \App\Filament\Support\Deleting::row(),
            ])
            ->toolbarActions([\Filament\Actions\BulkActionGroup::make([\App\Filament\Support\Deleting::bulk(\App\Models\Serial::class)])]);
    }

    /** The writer's episode waiting for a decision (a new serial's first one, or the next one). */
    public static function waitingEpisode(Serial $s): ?Post
    {
        return $s->episodes()->where('status', 'pending')->orderBy('episode_no')->first();
    }

    public static function waitingText(Serial $s): ?string
    {
        $p = self::waitingEpisode($s);
        if (! $p) {
            return $s->status === 'proposed' ? __('প্রস্তাব দেখুন') : null;
        }

        return $s->status === 'proposed' ? __('প্রস্তাব ও পর্ব ১ পড়ুন →') : __('নতুন পর্ব').' '.\App\Support\Bn::num((string) $p->episode_no).' '.__('দেখুন →');
    }

    /** D434: only the desk's own serials may be daily; a writer's serial and the detective series keep their Saturday. */
    public static function mayBeDaily(?Serial $s): bool
    {
        return $s && ! $s->user_id && $s->writer !== 'serial_detective';
    }

    public static function start(Serial $s): void
    {
        $s->activate();
    }

    private static function bibleHtml(?Serial $s): string
    {
        if (! $s) {
            return '';
        }
        $b = (array) $s->bible;
        $chars = collect((array) ($b['characters'] ?? []))->map(fn ($c) => '<li><b>'.e($c['name'] ?? '').'</b>: '.e($c['role'] ?? '').'</li>')->implode('');
        $eps = collect((array) ($b['episodes'] ?? []))->map(fn ($e, $i) => '<li><b>'.e(\App\Support\Bn::num((string) ($i + 1)).'. '.($e['title'] ?? '')).'</b>: '.e($e['beat'] ?? '').'</li>')->implode('');
        $cover = $s->cover_path ? '<img src="'.e(asset($s->cover_path)).'" alt="" style="max-width:22rem;border-radius:.6rem;margin-bottom:.8rem">' : '';

        return $cover.'<p><b>'.e(__('পটভূমি')).':</b> '.e((string) ($b['setting'] ?? '')).'</p>'
            .'<p style="margin-top:.6rem"><b>'.e(__('চরিত্র')).'</b></p><ul style="padding-left:1.2rem;list-style:disc">'.$chars.'</ul>'
            .'<p style="margin-top:.6rem"><b>'.e(__('পর্বের পরিকল্পনা')).'</b></p><ol style="padding-left:1.2rem">'.$eps.'</ol>'
            // D212: a detective case shows its solution and clues to the editor only, to check the puzzle is fair
            .(! empty($b['solution']) ? '<div style="margin-top:.8rem;border:2px solid #CB1B32;border-radius:.75rem;padding:.75rem 1rem"><p><b>'.e(__('সমাধান (শুধু আপনার জন্য; পাঠক দেখবেন না)')).'</b></p>'
                .'<p><b>'.e(__('কে')).':</b> '.e(\App\Support\Bn::trim((string) ($b['solution']['culprit_name'] ?? '').' — '.(string) ($b['solution']['culprit'] ?? ''), ' —')).'</p><p><b>'.e(__('কীভাবে')).':</b> '.e((string) ($b['solution']['method'] ?? '')).'</p>'
                .'<p><b>'.e(__('কেন')).':</b> '.e((string) ($b['solution']['motive'] ?? '')).'</p><p><b>'.e(__('প্রমাণ')).':</b> '.e((string) ($b['solution']['proof'] ?? '')).'</p>'
                .'<p style="margin-top:.5rem"><b>'.e(__('সূত্র, আর কোন পর্বে পাঠক তা দেখবেন')).'</b></p><ul style="padding-left:1.2rem;list-style:disc">'
                .collect((array) ($b['clues'] ?? []))->map(fn ($c) => '<li>'.e(__('পর্ব').' '.\App\Support\Bn::num((string) ($c['episode'] ?? ''))).': '.e((string) ($c['clue'] ?? '')).' <span style="opacity:.75">('.e((string) ($c['means'] ?? '')).')</span></li>')->implode('')
                .'</ul>'.(! empty($b['thread']['step']) ? '<p style="margin-top:.5rem"><b>'.e(__('পাকড়াশীমশাইয়ের পুরনো রহস্য, এই কেসে এক ধাপ')).' ('.e(__('পর্ব').' '.\App\Support\Bn::num((string) ($b['thread']['episode'] ?? ''))).'):</b> '.e((string) $b['thread']['step']).'</p>' : '')
                .(($tally = \App\Support\CaseGuesses::tally($s)) ? '<p style="margin-top:.5rem"><b>'.e(__('পাঠকদের অনুমান এ পর্যন্ত')).':</b> '
                    .e(collect($tally)->map(fn ($n, $who) => $who.' '.\App\Support\Bn::num((string) $n))->implode(' · ')).'</p>' : '')
                .'<p style="margin-top:.5rem;opacity:.8">'.e(__('প্রথম পর্ব প্রকাশের আগে একবার পড়ে দেখুন: সমাধানে ফাঁক আছে কি না, আর সব সূত্র শেষ পর্বের আগে আসছে কি না।')).'</p></div>' : '');
    }

    private static function episodesHtml(?Serial $s): string
    {
        if (! $s) {
            return '';
        }
        // D281 (owner: "it is good if I see the scheduled date here"): number, title, state and its day in India time
        $when = function (Post $p) {
            if (! $p->published_at || ! in_array($p->status, ['scheduled', 'published'], true)) {
                return '';
            }
            $at = $p->published_at->copy()->setTimezone('Asia/Kolkata');

            return ' · <b>'.e(\App\Support\Bn::num($at->locale(app()->getLocale())->isoFormat('dddd, D MMMM, h:mm')).' '.($at->hour < 12 ? __('সকাল') : __('বিকেল'))).'</b>';
        };
        $rows = $s->episodes()->get()->map(fn (Post $p) => '<li style="padding:.3rem 0"><a href="'.e(PostResource::getUrl('edit', ['record' => $p])).'" style="text-decoration:underline;font-weight:600">'
            .e($p->episodeLabel()).'</a> · '.e(__(['draft' => 'খসড়া', 'scheduled' => 'নির্ধারিত', 'published' => 'প্রকাশিত', 'pending' => 'অপেক্ষায়'][$p->status] ?? $p->status)).$when($p)
            .($p->proposed_image_path ? ' · '.e(__('ছবি দেখার অপেক্ষায়')) : '').'</li>')->implode('');

        return $rows ? '<ul>'.$rows.'</ul>' : e(__('এখনও কোনো পর্ব নেই।'));
    }

    public static function getPages(): array
    {
        return ['index' => ListSerials::route('/'), 'edit' => EditSerial::route('/{record}/edit')];
    }
}
