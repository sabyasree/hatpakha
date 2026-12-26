<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\Role;
use App\Models\Post;
use App\Support\ContentAudit;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use App\Ai\EditorPackage;
use App\Support\Bn;
use App\Support\Review;
use App\Support\Schedule;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;
use App\Support\Transliterate;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PostsTable
{
    /** One label per Post::STATUSES entry (a test checks they stay in sync). */
    public const STATUS = ['published' => 'প্রকাশিত', 'pending' => 'অপেক্ষায়', 'changes' => 'বদল চাওয়া হয়েছে', 'confirm' => 'লেখকের সম্মতির অপেক্ষায়', 'draft' => 'খসড়া', 'scheduled' => 'নির্ধারিত', 'archived' => 'আর্কাইভ', 'rejected' => 'বাতিল'];

    /** The statuses in the order the desk works through them (an SQL CASE, the same on MySQL and SQLite). */
    public static function statusOrder(): string
    {
        $order = ['pending', 'changes', 'confirm', 'scheduled', 'draft', 'published', 'archived', 'rejected'];

        return 'CASE posts.status '.implode(' ', array_map(fn ($s, $i) => "WHEN '{$s}' THEN {$i}", $order, array_keys($order))).' ELSE 99 END';
    }

    public static function configure(Table $table): Table
    {
        $isAdmin = fn () => auth()->user()?->hasRole(Role::Admin) ?? false;
        $actionable = fn (Post $p) => $p->audit_label && $p->audit_label !== 'keep' && ! $p->audit_decision;

        // D515 (desk review): a piece still waiting has no publishing day, no audit label and no tier; on the two
        // waiting tabs those three columns were always empty, so they are not drawn there.
        $notWaiting = fn ($livewire) => ! in_array(data_get($livewire, 'activeTab'), ['review', 'episodes'], true);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['authors', 'section', 'latestAiReview', 'serial']))
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('শিরোনাম'))->searchable()->sortable()->wrap()->limit(80)
                    // D279: a serial's episode says so ("নতুন ধারাবাহিকের প্রস্তাব · পর্ব ১" / "ধারাবাহিক ‘…’ · পর্ব ৩")
                    // D478: a piece selected earlier, taken back by its writer and sent again says so first
                    ->description(fn (Post $p) => trim((($again = rescue(fn () => \App\Support\Reselect::line($p), null, false)) ? $again.' · ' : '').($p->serial_id && $p->serial ? ($p->serial->status === 'proposed' ? __('নতুন ধারাবাহিকের প্রস্তাব').' ‘'.$p->serial->title.'’' : __('ধারাবাহিক').' ‘'.$p->serial->title.'’').' · '.__('পর্ব').' '.\App\Support\Bn::num((string) $p->episode_no).' · ' : '')
                        .($p->status === 'draft' && $p->ai_drafted_at ? __('এআই খসড়া').' · ' : '')
                        // নতুন কলম (2026-11-24): a submission from a writer with nothing published here yet
                        .(in_array($p->status, ['pending', 'changes', 'confirm', 'scheduled'], true) && \App\Support\Debut::firstFromWriter($p) ? __('প্রথম লেখা').' · ' : '')
                        .($p->authors->first()?->publicName() ?? '').' · '.($p->section?->name_bn ?? ''), ' ·')),
                TextColumn::make('status')->label(__('অবস্থা'))->badge()
                    // owner, 2026-11-29: sortable; in the order the desk works through them, not by the stored word
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByRaw(self::statusOrder().' '.($direction === 'desc' ? 'desc' : 'asc')))
                    ->formatStateUsing(fn ($state) => __(self::STATUS[$state] ?? $state))
                    ->color(fn ($state) => match ($state) { 'published' => 'success', 'pending' => 'warning', 'archived', 'rejected' => 'gray', default => 'info' }),
                TextColumn::make('published_at')->label(__('প্রকাশ'))->visibleFrom('md')->visible($notWaiting)->date('j M Y')->placeholder('—')->sortable()->toggleable()
                    // a scheduled piece also shows its hour, in Kolkata time
                    ->description(fn ($record) => $record->status === 'scheduled' && $record->published_at ? $record->published_at->timezone('Asia/Kolkata')->format('g:i A').' '.__('(ভারতীয় সময়)') : null),
                TextColumn::make('submitted_at')->label(__('জমা'))->visibleFrom('md')->date('j M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('latestAiReview.score')->label(__('এআই'))->visibleFrom('md')->badge()->placeholder('—')
                    // owner, 2026-11-29: sortable by the latest (non-blind) report's score, as shown
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy(\App\Models\AiReview::select('score')->whereColumn('ai_reviews.post_id', 'posts.id')->whereNull('blind_run')->orderByDesc('id')->limit(1), $direction === 'desc' ? 'desc' : 'asc'))
                    ->formatStateUsing(fn ($state) => \App\Support\Bn::num((string) $state).__('/১০'))
                    ->color(fn ($state) => $state >= 7 ? 'success' : ($state >= 5 ? 'warning' : 'gray'))
                    ->tooltip(fn (Post $record) => $record->latestAiReview?->report['summary'] ?? null)->toggleable(),
                TextColumn::make('audit_label')->label(__('অডিট'))->visibleFrom('md')->visible($notWaiting)->badge()->placeholder('—')->sortable()
                    ->formatStateUsing(fn ($state, Post $p) => __(ContentAudit::LABELS[$state] ?? $state).($p->audit_decision ? ' ✓' : ''))
                    ->color(fn ($state) => match ($state) { 'remove' => 'danger', 'noindex' => 'warning', 'merge' => 'info', 'improve' => 'gray', default => 'success' })
                    ->tooltip(fn (Post $p) => implode(' · ', $p->audit_reasons ?? []))->toggleable(),
                TextColumn::make('backlog_tier')->label(__('স্তর'))->visibleFrom('md')->visible($notWaiting)->badge()->placeholder('—')->sortable()
                    ->color(fn ($state) => match ($state) { 'A' => 'success', 'B' => 'gray', default => 'info' })
                    ->tooltip(fn (Post $p) => $p->backlog_tier ? __(ContentAudit::TIERS[$p->backlog_tier]).' · '.implode(' · ', $p->audit_reasons ?? []) : null)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('অবস্থা'))->options(\App\Support\Lang::t(self::STATUS)),
                SelectFilter::make('issue_id')->label(__('সংখ্যা'))->relationship('issue', 'title')->searchable()->preload(),   // owner, 2026-11-23: who sent pieces for an issue
                SelectFilter::make('section_id')->label(__('বিভাগ'))->options(fn () => \App\Models\Section::orderBy('sort')->pluck('name_bn', 'id')->all()),
                SelectFilter::make('language')->label(__('ভাষা'))->options(['bn' => __('বাংলা'), 'en' => __('ইংরেজি'), 'hi' => __('হিন্দি/উর্দু')]),
                SelectFilter::make('audit_label')->label(__('অডিট সুপারিশ'))->options(\App\Support\Lang::t(ContentAudit::LABELS)),
                TernaryFilter::make('audit_open')->label(__('অডিট সিদ্ধান্ত'))
                    ->trueLabel(__('বাকি আছে'))->falseLabel(__('নেওয়া হয়েছে'))
                    ->queries(true: fn (Builder $query) => $query->whereNull('audit_decision')->whereNotNull('audit_label')->where('audit_label', '!=', 'keep'),
                        false: fn (Builder $query) => $query->whereNotNull('audit_decision')),
                SelectFilter::make('backlog_tier')->label(__('অপেক্ষার স্তর'))->options(\App\Support\Lang::t(ContentAudit::TIERS)),
                TrashedFilter::make()->visible($isAdmin),
            ])
            // D280 (UX audit: eight buttons stacked in each row): one main button opens the piece, where the decision is
            // made with the AI report beside it; the same buttons as before are under "⋯"
            ->recordActions([
                EditAction::make()->label(fn (Post $record) => $record->status === 'pending' ? __('দেখুন ও সিদ্ধান্ত') : __('খুলুন'))->button()->size('sm'),
                \Filament\Actions\ActionGroup::make([
                ...self::reviewActions(),
                \App\Support\PieceReviews::assignAction(),   // D168
                Action::make('view')->label(__('দেখুন'))->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Post $p) => $p->url())->openUrlInNewTab()->visible(fn (Post $p) => $p->status === 'published'),
                // Applying audit suggestions changes what readers/Google see → admin only (CLAUDE.md §3).
                Action::make('applyAudit')->label(__('সুপারিশ মানুন'))->icon('heroicon-o-check')->color('warning')
                    ->visible(fn (Post $p) => $isAdmin() && $actionable($p))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Post $p) => __(ContentAudit::LABELS[$p->audit_label]).': '.$p->title)
                    ->modalDescription(fn (Post $p) => self::effect($p).__(' কারণ: ').implode(' · ', $p->audit_reasons ?? []))
                    ->action(function (Post $p) {
                        ContentAudit::apply($p, auth()->user());
                        Notification::make()->title(__('সুপারিশ কার্যকর হয়েছে'))->success()->send();
                    }),
                Action::make('dismissAudit')->label(__('রাখুন'))->icon('heroicon-o-x-mark')->color('gray')
                    ->visible(fn (Post $p) => $isAdmin() && $actionable($p))
                    ->action(fn (Post $p) => ContentAudit::dismiss($p, auth()->user())),
                \App\Filament\Support\Deleting::row(),
                ...\App\Filament\Support\Deleting::trashActions(),
                ])->label(__('আরও'))->tooltip(__('আরও')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    \App\Filament\Support\Deleting::bulk(\App\Models\Post::class),
                    ...\App\Filament\Support\Deleting::trashBulk(),
                    // D60: draw covers for several pieces at once (proposals; approve on ছবি অনুমোদন).
                    BulkAction::make('drawCovers')->label(__('এআই দিয়ে ছবি আঁকান'))->icon('heroicon-o-paint-brush')
                        ->requiresConfirmation()->modalDescription(__('একবারে ১০টি পর্যন্ত। ছবিগুলো তৈরি হলে "ছবি অনুমোদন" পাতায় দেখে বসাবেন।'))
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $why = null;
                            foreach ($records->take(10) as $r) {
                                $why ??= \App\Ai\Illustrator::queue($r);
                            }
                            $why
                                ? Notification::make()->title(__('এখন আঁকা যাবে না: ').$why)->warning()->send()
                                : Notification::make()->title(__('আঁকা শুরু হয়েছে; কয়েক মিনিট পরে "ছবি অনুমোদন" দেখুন।'))->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    // D73: certificates for several published pieces at once (old ones too); writers with accounts are told.
                    BulkAction::make('certificates')->label(__('শংসাপত্র দিন'))->icon('heroicon-o-academic-cap')
                        ->visible(fn () => auth()->user()?->hasRole(\App\Enums\Role::Admin))
                        ->requiresConfirmation()->modalDescription(__('বেছে নেওয়া প্রকাশিত লেখাগুলোর প্রত্যেক লেখক শংসাপত্র পাবেন (আগে দেওয়া থাকলে নতুন হবে না)। অ্যাকাউন্ট থাকলে ই-মেল যাবে।'))
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $n = $records->filter(fn ($p) => $p->isLive())->take(50)->sum(fn ($p) => count(\App\Models\Certificate::issueFor($p)));
                            \App\Models\AuditLog::record('certificate.issued_bulk', null, ['count' => $n]);
                            Notification::make()->title(\App\Support\Bn::num((string) $n).__('টি নতুন শংসাপত্র দেওয়া হয়েছে'))->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('applyAudit')->label(__('বেছে নেওয়া লেখায় সুপারিশ মানুন'))->icon('heroicon-o-check')->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription(__('প্রতিটি লেখায় তার নিজের অডিট সুপারিশ কার্যকর হবে (গুগল থেকে লুকানো, বা আর্কাইভ করে ৪১০/৩০১)। সব বদল লগে থাকে এবং ফেরানো যায়।'))
                        ->action(function (Collection $records) {
                            $n = 0;
                            foreach ($records as $p) {
                                if ($p->audit_label && $p->audit_label !== 'keep' && ! $p->audit_decision) {
                                    ContentAudit::apply($p, auth()->user());
                                    $n++;
                                }
                            }
                            Notification::make()->title(__(':nটি লেখায় সুপারিশ কার্যকর হয়েছে', ['n' => $n]))->success()->send();
                        }),
                    BulkAction::make('dismissAudit')->label(__('বেছে নেওয়া লেখা রাখুন'))->icon('heroicon-o-x-mark')
                        ->action(fn (Collection $records) => $records->each(fn ($p) => ContentAudit::dismiss($p, auth()->user()))),
                ])->visible($isAdmin),
            ]);
    }

    /** Plain-language effect of applying a suggestion, shown before the admin confirms. */
    /**
     * Review decisions (3c) + AI report (3d), shared by the queue table and the post edit page.
     * A person always decides; the writer gets one kind email.
     *
     * @return array<Action>
     */
    public static function reviewActions(): array
    {
        return [
            // Review decisions (3c): a person always decides; the writer gets one kind email.
            // D272 (audit): a piece waiting for the writer's agreement had no button at all
            Action::make('withoutWords')->label(__('শব্দ বদল ছাড়াই প্রকাশ'))->icon('heroicon-o-check')->color('gray')
                ->visible(fn (Post $record) => $record->status === 'confirm')
                ->requiresConfirmation()->modalHeading(fn (Post $record) => __('শব্দ বদল ছাড়াই প্রকাশ: ').$record->title)
                ->modalDescription(__('লেখক উত্তর দেননি। লেখাটি লেখক যেমন পাঠিয়েছিলেন তেমনই (ছোট সংশোধনসহ) প্রকাশ হবে, প্রস্তাবিত শব্দ বদল বাদ যাবে। দিন: ঠিক করা দিন, সেটি পেরিয়ে গেলে পরের ঠিক দিন। লেখক "মনোনীত" ই-মেল পাবেন।'))
                ->action(function (Post $record) {
                    EditorPackage::publishWithoutWords($record, auth()->user());
                    Notification::make()->title(__('মনোনীত হয়েছে'))->success()->send();
                }),
            // D478 (owner, 2026-12-24): a piece selected with a day, taken back for a small change and sent again. One click
            // selects it again by the ordinary approval: the earlier day while it is ahead, else the next day the desk offers.
            Action::make('keepDecision')->label(__('আগের সিদ্ধান্ত বহাল রাখুন'))->icon('heroicon-o-arrow-path-rounded-square')->color('success')
                ->visible(fn (Post $record) => \App\Support\Reselect::waiting($record) !== null)
                ->modalHeading(fn (Post $record) => __('আগের সিদ্ধান্ত বহাল: ').$record->title)->modalSubmitActionLabel(__('আবার মনোনীত করুন'))
                ->modalDescription(fn (Post $record) => __('লেখাটি আগে মনোনীত হয়েছিল; লেখক ফিরিয়ে নিয়ে বদলে আবার পাঠিয়েছেন। নিচে বদলটুকু দেখে নিন। “আবার মনোনীত করুন” টিপলে লেখাটি নিচের দিনে প্রকাশের জন্য ঠিক হবে, আর লেখক সেই দিন-সহ “মনোনীত” ই-মেল পাবেন। অন্য দিন দিতে, বদল চাইতে বা বাতিল করতে এই জানলা বন্ধ করে “মনোনীত”, “বদল চাই” বা “বাতিল” ব্যবহার করুন।'))
                ->modalContent(fn (Post $record) => \App\Filament\Support\Safe::view('filament.post-reselect', ['post' => $record]))
                ->action(function (Post $record) {
                    $at = \App\Support\Reselect::keep($record, auth()->user());
                    Notification::make()->title(__('আবার মনোনীত হয়েছে, লেখককে জানানো হয়েছে'))
                        ->body(\App\Filament\Support\Done::offLive(__('প্রকাশ').': '.Bn::date($at).', '.Bn::num($at->copy()->timezone('Asia/Kolkata')->format('g:i A'))))->success()->send();
                }),
            Action::make('approve')->label(__('মনোনীত'))->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn (Post $record) => $record->status === 'pending')
                ->modalHeading(fn (Post $record) => __('মনোনীত: ').$record->title)->modalSubmitActionLabel(__('মনোনীত করুন'))
                ->modalDescription(fn (Post $record) => self::whatHappens($record, 'approved'))
                ->schema([
                    // The AI editor's copy-edits (D42): only spelling/punctuation/spacing/typos are ticked by default.
                    CheckboxList::make('edits')->label(__('এআই-এর সংশোধন (টিক দেওয়াগুলো লেখায় বসবে)'))
                        ->options(fn (Post $record) => EditorPackage::openOptions($record))   // what is already in the piece is not offered again
                        ->default(fn (Post $record) => EditorPackage::openSafe($record))
                        ->bulkToggleable()->columns(1)->live()
                        ->helperText(__('"শব্দ বদল" টিক দিলে লেখক আগে দেখে সম্মতি দেবেন, তারপর প্রকাশ হবে।'))
                        ->visible(fn (Post $record) => EditorPackage::openOptions($record) !== []),
                    // Proofreader (D50): a typo fix in the title, and its note for the editor.
                    Toggle::make('title_fix')->label(fn (Post $record) => __('শিরোনাম ঠিক করুন: ').($record->proof['title_fix'] ?? ''))->default(true)
                        ->visible(fn (Post $record) => ($record->proof['title_fix'] ?? '') !== ''),
                    \Filament\Forms\Components\Placeholder::make('proof_note')->label(__('প্রুফরিডারের মন্তব্য'))
                        ->content(fn (Post $record) => $record->proof['note'] ?? '')
                        ->visible(fn (Post $record) => ($record->proof['note'] ?? '') !== ''),
                    \Filament\Forms\Components\Placeholder::make('plagiarism')->label(__('মৌলিকতা যাচাই'))
                        ->content(fn (Post $record) => trim(\App\Ai\PlagiarismCheck::summary($record).' '.\App\Support\TextPrints::summary($record)))
                        ->visible(fn (Post $record) => \App\Ai\PlagiarismCheck::summary($record) !== '' || \App\Support\TextPrints::summary($record) !== ''),
                    Toggle::make('use_ai_image')->label(__('এআই-এর আঁকা প্রচ্ছদ ব্যবহার করুন'))->default(true)
                        ->helperText(fn (Post $record) => $record->proposed_image_path ? new \Illuminate\Support\HtmlString('<img src="'.e(asset($record->proposed_image_path)).'" alt="" style="margin-top:.5rem;max-height:10rem;border-radius:.75rem">') : null)
                        ->visible(fn (Post $record) => $record->proposed_image_path && ! $record->featured_image_path),
                    Toggle::make('metadata')->label(__('এআই-এর ট্যাগ, এক লাইনের পরিচিতি আর গুগলের তথ্য বসান'))->default(true)
                        ->visible(fn (Post $record) => EditorPackage::report($record) !== null),
                    // D404: a time chosen on the planner (প্রকাশের পরিকল্পনা) comes first, once
                    DateTimePicker::make('at')->label(__('প্রকাশের সময়'))->default(fn (Post $record) => \App\Filament\Pages\Planner::takeChosenTime($record) ?? ($record->serial ? $record->serial->nextEpisodeAt($record->id) : (\App\Support\WriterInvites::forIssue($record) ? \App\Support\WriterInvites::issueAt() : Schedule::nextSlot())))->required()->seconds(false)->native(false)->displayFormat('d/m/Y, h:i A')
                        ->rule(fn (Post $record) => \App\Support\SerialDay::rule($record))
                        ->helperText(fn (Post $record) => $record->serial
                            ? ($record->serial->isDaily() ? __('রোজের ধারাবাহিকের পর্ব: পরের খালি দিনের সকাল ৯টা দেওয়া আছে।') : __('ধারাবাহিকের পর্ব: শুধু শনিবার প্রকাশ হয়। পরের খালি শনিবার সকাল ৯টা দেওয়া আছে।'))
                            : (\App\Support\WriterInvites::forIssue($record)
                            ? __('ফিরে আসা সংখ্যার লেখা: সংখ্যার দিন (১৪ ডিসেম্বর সকাল ৯টা) দেওয়া আছে। লেখক এখনই "মনোনীত" ই-মেল পাবেন, লেখা প্রকাশ হবে সেদিন।')
                            : __('পরের খালি সময় দেওয়া আছে (রোজ চারবার: সকাল ৯টা, দুপুর সাড়ে ১২টা, বিকেল ৪টে, সন্ধে সাড়ে ৭টা)। যে কোনো সময় দিতে পারেন।'))),
                    TextInput::make('slug')->label(__('ঠিকানা'))->prefix('/')->suffix('/')->maxLength(120)
                        ->default(fn (Post $record) => Transliterate::slug($record->title))
                        ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->helperText(__('ইংরেজি ছোট অক্ষর, সংখ্যা আর হাইফেন।')),
                    Textarea::make('note')->label(__('লেখককে বার্তা (ঐচ্ছিক)'))->rows(3)->maxLength(1500)->live(onBlur: true)
                        ->default(fn (Post $record) => (EditorPackage::report($record)['decision'] ?? null) === 'publish' ? EditorPackage::report($record)['note_to_writer'] : null),
                    self::emailPreview('approved'),
                ])
                ->action(function (Post $record, array $data) {
                    if ($data['use_ai_image'] ?? false) {
                        \App\Support\CoverImage::acceptProposed($record);
                    }
                    $result = EditorPackage::approve($record, auth()->user(), \Illuminate\Support\Carbon::parse($data['at']), $data['slug'] ?? null,
                        $data['note'] ?? null, (array) ($data['edits'] ?? []), (bool) ($data['metadata'] ?? false), (bool) ($data['title_fix'] ?? false));
                    Notification::make()->title($result === 'confirm' ? __('লেখকের সম্মতি চাওয়া হয়েছে; সম্মতি দিলেই প্রকাশ হবে') : __('মনোনীত হয়েছে, লেখককে জানানো হয়েছে'))->body(\App\Filament\Support\Done::offLive())->success()->send();
                }),
            Action::make('requestChanges')->label(__('বদল চাই'))->icon('heroicon-o-pencil-square')->color('warning')
                ->visible(fn (Post $record) => $record->status === 'pending')
                ->modalHeading(fn (Post $record) => __('বদল চাই: ').$record->title)->modalSubmitActionLabel(__('লেখককে পাঠান'))
                ->modalDescription(fn (Post $record) => self::whatHappens($record, 'changes'))
                ->schema([
                    // D512: the desk's own Bengali line when the box is empty (the browser showed an English bubble), and the
                    // help line says the truth when the AI has written no letter for this piece.
                    Textarea::make('note')->label(__('লেখককে বার্তা'))->markAsRequired()->rule('required')->validationMessages(['required' => __('লেখককে কী বদলাতে হবে, এখানে লিখুন; বার্তা ছাড়া পাঠানো যায় না।')])
                        ->rows(10)->maxLength(4000)->live(onBlur: true)
                        ->helperText(fn (Post $record) => filled(Review::changesMessage($record))
                            ? __('এআই-এর লেখা চিঠি বসানো আছে। যা খুশি বদলান; নিচে পুরো ই-মেলটি দেখুন।')
                            : __('এই লেখার জন্য এআই-এর চিঠি নেই। নিজে লিখুন, বা নিচের তালিকা থেকে একটি তৈরি বার্তা নিন।'))
                        ->default(fn (Post $record) => Review::changesMessage($record)),
                    Select::make('template')->label(__('এআই-এর খসড়ার বদলে তৈরি বার্তা নিতে চাইলে'))->placeholder(__('দরকার নেই'))
                        ->options(array_combine(array_keys(Review::CHANGE_TEMPLATES), array_map('__', array_keys(Review::CHANGE_TEMPLATES))))
                        ->live()->afterStateUpdated(fn ($state, Set $set) => $state ? $set('note', Review::CHANGE_TEMPLATES[$state] ?? '') : null),
                    self::emailPreview('changes'),
                    CheckboxList::make('edits')->label(__('ছোট সংশোধনগুলো এখনই লেখায় বসান'))
                        ->helperText(__('বানান, যতিচিহ্ন, ফাঁক আর টাইপো। লেখক সংশোধিত লেখাটি পাবেন; ই-মেলে টিক দেওয়া সংশোধনগুলোর তালিকা থাকে। শব্দ বদল এখানে নেই।'))
                        ->options(fn (Post $record) => EditorPackage::waitingFixes($record))
                        ->default(fn (Post $record) => EditorPackage::openSafe($record))
                        ->bulkToggleable()->columns(1)->live()
                        ->visible(fn (Post $record) => EditorPackage::openSafe($record) !== []),
                ])
                ->action(function (Post $record, array $data) {
                    $fixed = EditorPackage::applySafeEdits($record, (array) ($data['edits'] ?? []));
                    Review::requestChanges($record->refresh(), auth()->user(), $data['note']);
                    Notification::make()->title(__('লেখককে ই-মেল পাঠানো হয়েছে'))
                        ->body(\App\Filament\Support\Done::offLive($fixed ? Bn::num((string) $fixed).__('টি ছোট সংশোধন লেখায় বসানো হয়েছে।') : null))->success()->send();
                }),
            // D425: the first piece of a writer's serial proposal can be taken as an ordinary piece instead
            Action::make('makeSingle')->label(__('একক লেখা হিসেবে নিন'))->icon('heroicon-o-document-text')->color('gray')
                ->visible(fn (Post $record) => in_array($record->status, ['pending', 'changes', 'draft', 'confirm'], true) && $record->serial?->isWriterProposal())
                ->requiresConfirmation()->modalHeading(fn (Post $record) => __('ধারাবাহিক নয়, একক লেখা: ').$record->title)
                ->modalDescription(fn (Post $record) => __('লেখকের ধারাবাহিকের প্রস্তাব').' “'.$record->serial?->title.'” '.__('বন্ধ হবে, আর এই লেখাটি সাধারণ লেখা হয়ে যেমন ছিল তেমন থাকবে। তারপর অন্য লেখার মতোই মনোনীত, বদল চাই বা বাতিল করবেন। লেখক এখন কোনো ই-মেল পাবেন না।'))
                ->modalSubmitActionLabel(__('একক লেখা করুন'))
                ->action(function (Post $record) {
                    $record->serial?->makeSingle();
                    Notification::make()->title(__('প্রস্তাব বন্ধ হল; লেখাটি এখন সাধারণ লেখা'))->success()->send();
                }),
            Action::make('reject')->label(__('এবার নয়'))   // D512: never "বাতিল", which is the form's leave button
               ->icon('heroicon-o-x-circle')->color('gray')
                ->visible(fn (Post $record) => $record->status === 'pending')
                ->modalHeading(fn (Post $record) => __('এবার নয়: ').$record->title)->modalSubmitActionLabel(__('লেখককে পাঠান'))
                ->modalDescription(fn (Post $record) => self::whatHappens($record, 'rejected'))
                ->schema([
                    Textarea::make('note')->label(__('লেখককে বার্তা'))->markAsRequired()->rule('required')->validationMessages(['required' => __('লেখককে একটি বার্তা লিখুন, বা নিচ থেকে তৈরি বার্তা নিন; বার্তা ছাড়া পাঠানো যায় না।')])
                        ->rows(5)->maxLength(2000)->live(onBlur: true)
                        ->default(fn (Post $record) => (EditorPackage::report($record)['decision'] ?? null) === 'decline' ? EditorPackage::report($record)['note_to_writer'] : null),
                    Select::make('template')->label(__('তৈরি বার্তা নিতে চাইলে'))->placeholder(__('দরকার নেই'))
                        ->options(array_combine(array_keys(Review::REJECT_TEMPLATES), array_map('__', array_keys(Review::REJECT_TEMPLATES))))
                        ->live()->afterStateUpdated(fn ($state, Set $set) => $state ? $set('note', Review::REJECT_TEMPLATES[$state] ?? '') : null),
                    self::emailPreview('rejected'),
                ])
                ->action(function (Post $record, array $data) {
                    Review::reject($record, auth()->user(), $data['note']);
                    Notification::make()->title(__('লেখককে ই-মেল পাঠানো হয়েছে'))->body(\App\Filament\Support\Done::offLive())->send();
                }),
            // D192 (owner: "how to apply the corrections as an admin, without sending back to the writer?"): the small
            // fixes go into the piece now; nothing is sent and the piece stays where it is.
            Action::make('applyFixes')->label(__('সংশোধন বসান'))->icon('heroicon-o-check-badge')->color('gray')
                ->visible(fn (Post $record) => $record->status !== 'changes' && EditorPackage::waitingFixes($record) !== [])
                ->modalHeading(fn (Post $record) => __('ছোট সংশোধন বসান: ').$record->title)->modalSubmitActionLabel(__('লেখায় বসান'))
                ->modalDescription(__('টিক দেওয়া সংশোধনগুলো এখনই লেখায় বসবে। লেখকের কাছে কিছু যাবে না, লেখার অবস্থাও বদলাবে না। পরে লেখককে যে চিঠি যাবে, তাতে এই সংশোধনগুলোর তালিকা থাকবে। কী বদলাল তা “বদলের ইতিহাস”-এ দেখা যাবে।'))
                ->schema([
                    CheckboxList::make('edits')->label(__('বানান, যতিচিহ্ন, ফাঁক আর টাইপের ভুল'))
                        ->options(fn (Post $record) => EditorPackage::waitingFixes($record))
                        ->default(fn (Post $record) => array_keys(EditorPackage::waitingFixes($record)))
                        ->bulkToggleable()->columns(1)->required(),
                    \Filament\Forms\Components\Placeholder::make('word_changes')->label(__('শব্দ বদলের প্রস্তাব (এখান থেকে বসে না)'))
                        ->visible(fn (Post $record) => EditorPackage::wordChanges($record) !== [])
                        ->content(fn (Post $record) => new \Illuminate\Support\HtmlString(e(implode("\n", EditorPackage::wordChanges($record))).'<br><span style="opacity:.75">'
                            .e(__('এগুলো লেখকের শব্দ বদলায়, তাই লেখকের সম্মতি লাগে: “মনোনীত” করার সময় টিক দিলে লেখক আগে দেখে সম্মতি দেবেন। নিজে হাতে বদলাতে চাইলে নিচে লেখাটি সম্পাদনা করুন।')).'</span>'))
                        ->extraAttributes(['style' => 'white-space:pre-line']),
                ])
                ->action(function (Post $record, array $data) {
                    $n = EditorPackage::applyNow($record, (array) ($data['edits'] ?? []));
                    Notification::make()->title($n ? Bn::num((string) $n).__('টি সংশোধন লেখায় বসানো হয়েছে') : __('কোনো সংশোধন বসানো যায়নি; লেখায় শব্দগুলো আর নেই'))->{$n ? 'success' : 'warning'}()->send();
                }),
            // AI report (3d): advice for editors only; the decision stays with a person. The footer goes straight on
            // to the three decisions, the AI's choice first (owner, 2026-11-12: "whats next?").
            Action::make('aiReport')->label(__('এআই রিপোর্ট'))->icon('heroicon-o-sparkles')->color('info')
                ->visible(fn (Post $record) => $record->latestAiReview !== null)
                ->modalHeading(fn (Post $record) => __('এআই রিপোর্ট: ').$record->title)
                ->modalContent(fn (Post $record) => \App\Filament\Support\Safe::view('filament.ai-report', ['review' => $record->latestAiReview]))
                ->modalSubmitAction(false)->modalCancelActionLabel(__('রিপোর্ট বন্ধ করুন'))
                ->extraModalFooterActions(fn (Action $action, Post $record) => $record->status !== 'pending' ? [] : array_map(
                    fn (string $next) => $action->makeModalSubmitAction('go_'.$next, ['next' => $next])
                        ->label(__(self::DECISIONS[$next][0]))
                        ->color(self::recommended($record) === $next ? self::DECISIONS[$next][1] : 'gray'),
                    self::decisionOrder($record),
                ))
                ->action(function (Action $action, array $arguments, $livewire) {
                    if (in_array($next = $arguments['next'] ?? null, array_keys(self::DECISIONS), true)) {
                        $context = $livewire->mountedActions[array_key_last($livewire->mountedActions)]['context'] ?? [];
                        $livewire->replaceMountedAction($next, [], $context);
                        $action->halt();
                    }
                }),
            Action::make('runAi')->label(__('এআই দিয়ে পড়ান'))->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn (Post $record) => in_array($record->status, ['pending', 'changes'], true))
                ->requiresConfirmation()->modalDescription(__('এআই একটি পরামর্শ-রিপোর্ট লিখবে (খরচ লগে থাকবে)। সিদ্ধান্ত আপনারই।'))
                ->action(function (Post $record) {
                    $review = app(\App\Ai\ReviewService::class)->run($record, effort: \App\Ai\ReviewService::DESK_EFFORT);   // D297: the editor asked: think harder
                    $review->status === 'done'
                        ? Notification::make()->title(__('এআই রিপোর্ট তৈরি: ').$review->score.__('/১০'))->success()->send()
                        : Notification::make()->title(__('রিপোর্ট হয়নি'))->body($review->error)->warning()->send();
                }),
        ];
    }

    /** The three decisions: button label, colour when it is the AI's choice. */
    public const DECISIONS = [
        'approve' => ['মনোনীত করুন', 'success'],
        'requestChanges' => ['বদল চাই', 'warning'],
        'reject' => ['এবার নয়', 'danger'],
    ];

    /** The decision the AI editor recommends, as an action name, or null. */
    public static function recommended(Post $p): ?string
    {
        return ['publish' => 'approve', 'changes' => 'requestChanges', 'decline' => 'reject'][EditorPackage::report($p)['decision'] ?? ''] ?? null;
    }

    /** @return list<string> the AI's choice first */
    public static function decisionOrder(Post $p): array
    {
        $all = array_keys(self::DECISIONS);
        $first = self::recommended($p);

        return $first ? array_values(array_unique([$first, ...$all])) : $all;
    }

    /**
     * The writer's e-mail inside the decision dialog, exactly as it will be sent, with the message as typed
     * (owner, 2026-11-12: "what email will go? where is the review before sending").
     */
    public static function emailPreview(string $decision): \Filament\Forms\Components\Placeholder
    {
        return \Filament\Forms\Components\Placeholder::make('email_preview')
            ->label(__('লেখক ঠিক এই ই-মেলটি পাবেন'))
            ->visible(fn (Post $record) => $record->submittedBy !== null)
            ->content(function (Post $record, $get) use ($decision) {
                $copy = clone $record;
                $copy->review_note = (string) $get('note');
                // The small fixes as ticked, listed in the e-mail (D160); none when not this time.
                $copy->review_fixes = null;
                $fixes = $decision === 'rejected' ? [] : EditorPackage::fixesPreview($record, (array) ($get('edits') ?? []));
                $copy->review_fixes = $fixes ?: null;
                if ($decision === 'approved' && $get('at')) {
                    $copy->published_at = rescue(fn () => \Illuminate\Support\Carbon::parse($get('at')), now(), false);
                }
                // A preview that cannot be drawn must never stop the editor from deciding: it says so, and is logged.
                // D272 (audit): a ticked word change sends the "agree?" letter, not the "selected" one: show that one
                $edits = EditorPackage::edits($record);
                if ($decision === 'approved' && collect((array) ($get('edits') ?? []))->contains(fn ($i) => ($edits[(int) $i]['kind'] ?? null) === 'word')) {
                    $decision = 'confirm';
                }

                return rescue(function () use ($copy, $decision, $record) {
                    $mail = (new \App\Notifications\SubmissionDecision($copy, $decision))->toMail($record->submittedBy);

                    return new \Illuminate\Support\HtmlString('<p style="margin:0 0 .4rem;font-size:.9rem"><b>'.e(__('বিষয়:')).'</b> '.e((string) $mail->subject).'</p>'
                        .view('filament.partials.mail-preview', ['html' => (string) $mail->render(), 'height' => '28rem'])->render());
                }, fn () => new \Illuminate\Support\HtmlString('<p>'.e(__('ই-মেলের নমুনা এখন দেখানো গেল না; চিঠি তবু ঠিকমতো যাবে।')).'</p>'), true);
            });
    }

    /** Plain words for the dialog: what this button does, and who gets an e-mail. */
    public static function whatHappens(Post $p, string $decision): string
    {
        $who = $p->submittedBy ? __('লেখক (').$p->submittedBy->email.__(') ই-মেল পাবেন') : __('লেখকের অ্যাকাউন্ট নেই, তাই কোনও ই-মেল যাবে না');

        return match ($decision) {
            'changes' => __('লেখাটি লেখকের কাছে ফিরে যাবে। ').$who.__('; ই-মেলটি নিচে হুবহু দেখানো আছে। “লেখককে পাঠান” না চাপা পর্যন্ত কিছু যায় না। লেখক ঠিক করে (বা না বদলেই) আবার জমা দিলে লেখাটি আবার “অনুমোদনের অপেক্ষায়” আসবে, এআই আবার পড়বে।'),
            'approved' => __('লেখাটি নিচের দিনে-সময়ে সাইটে প্রকাশ হবে। ').$who.__('। টিক দেওয়া সংশোধনগুলো বসবে; “শব্দ বদল” টিক দিলে লেখক আগে দেখে সম্মতি দেবেন, তারপর প্রকাশ।'),
            'rejected' => __('লেখাটি এবার নেওয়া হবে না, সাইটে উঠবে না। ').$who.__('; ই-মেলটি নিচে হুবহু দেখানো আছে।'),
            default => '',
        };
    }

    public static function effect(Post $p): string
    {
        return match ($p->audit_label) {
            'noindex' => __('লেখাটি সাইটে থাকবে, কিন্তু গুগল-এ দেখাবে না।'),
            'remove' => __('লেখাটি আর্কাইভ হবে, আর তার ঠিকানা "410 — আর নেই" দেখাবে। পরে ফেরানো যায়।'),
            'merge' => __('লেখাটি আর্কাইভ হবে, আর তার ঠিকানা মূল লেখায় (#').$p->audit_merge_into_id.__(') চলে যাবে (৩০১)।'),
            default => __('শুধু সিদ্ধান্ত নথিভুক্ত হবে; লেখায় কোনও বদল হবে না।'),
        };
    }
}
