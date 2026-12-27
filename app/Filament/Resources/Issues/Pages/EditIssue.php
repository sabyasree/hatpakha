<?php

namespace App\Filament\Resources\Issues\Pages;

use App\Ai\IssuePlanner;
use App\Enums\Role;
use App\Filament\Resources\Issues\IssueResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Issue;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;

class EditIssue extends EditRecord
{
    protected static string $resource = IssueResource::class;

    use \App\Filament\Concerns\AsksBeforeSave;

    /**
     * D512 (owner approved): changing "অবস্থা" to প্রকাশিত and saving puts the whole issue before readers at once, with
     * no summary; it now asks first, says what is still missing and how many pieces go out, and points to the button
     * that does the same with a date ("সংখ্যা প্রকাশ করুন"). Taking a published issue back asks too.
     */
    protected function saveQuestion(): ?array
    {
        $old = (string) $this->record->status;
        $new = (string) ($this->data['status'] ?? $old);
        if ($new === $old || ($new !== 'published' && $old !== 'published')) {
            return null;
        }
        if ($new === 'published') {
            $needs = rescue(fn () => array_filter(\App\Ai\IssueWatch::needs($this->record)), [], false);
            $pieces = \App\Models\Post::where('issue_id', $this->record->id)->count();

            return [
                __('সংখ্যাটি প্রকাশ করবেন?').' '.$this->record->title,
                __('সংরক্ষণ করলেই সংখ্যাটি পাঠকেরা দেখবেন।').' '.__('এই সংখ্যায় লেখা').': '.\App\Support\Bn::num((string) $pieces).__('টি').'. '
                    .($needs ? __('এখনও বাকি').': '.implode(' · ', $needs).'. ' : '')
                    .__('দিন ঠিক করে প্রকাশ করতে এই জানালা বন্ধ করে উপরের "সংখ্যা প্রকাশ করুন" বোতামটি ব্যবহার করুন।'),
                __('হ্যাঁ, এখনই প্রকাশ করুন'),
            ];
        }

        return [
            __('প্রকাশিত সংখ্যাটি ফিরিয়ে নেবেন?').' '.$this->record->title,
            __('সংরক্ষণ করলে সংখ্যাটি সাইটে আর দেখা যাবে না। এর লেখাগুলো যেমন আছে তেমনই থাকবে।'),
            __('হ্যাঁ, ফিরিয়ে নিন'),
        ];
    }

    protected function getHeaderActions(): array
    {
        $isAdmin = fn () => auth()->user()?->hasRole(Role::Admin) ?? false;

        return [
            // D68: the issue as a book: EPUB for Google Play Books, print-ready page for PDF, and the listing pack.
            \Filament\Actions\ActionGroup::make([
                Action::make('epub')->label(__('ই-বুক (EPUB) নামান'))->icon('heroicon-o-arrow-down-tray')
                    ->action(function (Issue $record) {
                        abort_if(\App\Support\IssueBook::pieces($record)->isEmpty(), 404);
                        $path = \App\Support\IssueBook::epub($record);

                        return response()->download($path, 'hatpakha-'.$record->slug.'.epub', ['Content-Type' => 'application/epub+zip'])->deleteFileAfterSend();
                    }),
                Action::make('listing')->label(__('Google Play Books-এর তথ্য'))->icon('heroicon-o-book-open')->slideOver()
                    ->fillForm(fn (Issue $record) => ['book_description' => $record->book_description, 'book_keywords' => $record->book_keywords])
                    ->schema(fn (Issue $record) => [
                        \Filament\Forms\Components\Placeholder::make('pack')->hiddenLabel()->content(new \Illuminate\Support\HtmlString(view('filament.book-listing', ['issue' => $record, 'pieces' => \App\Support\IssueBook::pieces($record)])->render())),
                        \Filament\Forms\Components\Textarea::make('book_description')->label(__('বইয়ের বিবরণ (দোকানে দেখা যাবে)'))->rows(7)->maxLength(4000),
                        \Filament\Forms\Components\TextInput::make('book_keywords')->label(__('খোঁজার শব্দ (কমা দিয়ে)'))->maxLength(300),
                    ])
                    ->extraModalFooterActions(fn (Action $action) => [$action->makeModalSubmitAction('draft', ['draft' => true])->label(__('কপিরাইটারকে দিয়ে লেখান'))->color('gray')])
                    ->modalSubmitActionLabel(__('রাখুন'))
                    ->action(function (Issue $record, array $data, array $arguments) {
                        if ($arguments['draft'] ?? false) {
                            $ok = \App\Support\IssueBook::draftListing($record);
                            Notification::make()->title($ok ? __('খসড়া তৈরি; আবার খুলে দেখুন') : __('এখন হলো না; এআই থামানো আছে কি না দেখুন'))->{$ok ? 'success' : 'warning'}()->send();

                            return;
                        }
                        $record->forceFill(['book_description' => strip_tags((string) $data['book_description']), 'book_keywords' => strip_tags((string) $data['book_keywords'])])->save();
                        Notification::make()->title(__('রাখা হয়েছে'))->success()->send();
                    }),
            ])->label(__('বই'))->icon('heroicon-o-book-open')->button()->color('gray')
                ->visible(fn () => $this->record->status === 'published'),
            // D402: the printed issue (owner: "i cant see ছাপার তথ্য… price can change"): before and after approval
            \Filament\Actions\ActionGroup::make([
                Action::make('print')->label(__('ছাপার PDF (A5, ভেতরে সাদা-কালো)'))->icon('heroicon-o-printer')
                    ->url(fn (Issue $record) => route('issue.print', $record))->openUrlInNewTab(),
                Action::make('printInfo')->label(__('দাম ও ছাপার তথ্য'))->icon('heroicon-o-identification')
                    ->visible($isAdmin)
                    ->fillForm(fn (Issue $record) => ['price' => $record->print_price ?? Issue::whereNotNull('print_price')->latest('published_at')->value('print_price')] + \App\Support\PrintInfo::all())
                    ->schema([
                        \Filament\Forms\Components\TextInput::make('price')->label(__('এই সংখ্যার দাম (টাকা)'))->integer()->minValue(1)->maxValue(9999)->prefix('₹')
                            ->helperText(__('শুধু এই সংখ্যার; প্রচ্ছদে আর প্রথম পাতার পেছনে ছাপা হয়। খালি রাখলে দাম ছাপা হয় না।')),
                        \Filament\Forms\Components\TextInput::make('editor')->label(__('সম্পাদক'))->maxLength(120),
                        \Filament\Forms\Components\TextInput::make('publisher')->label(__('প্রকাশক ও স্বত্বাধিকারী (নাম, ঠিকানা)'))->maxLength(250),
                        \Filament\Forms\Components\TextInput::make('printer')->label(__('মুদ্রক (ছাপাখানার নাম, শহর)'))->maxLength(250)
                            ->helperText(__('যে ছাপাখানা ছাপবে, অর্ডার দেওয়ার পর লিখুন।')),
                        \Filament\Forms\Components\TextInput::make('contact')->label(__('যোগাযোগ'))->maxLength(200)
                            ->helperText(__('সম্পাদক থেকে যোগাযোগ পর্যন্ত সব সংখ্যায় একই থাকে; যখন খুশি বদলানো যায়।')),
                    ])
                    ->action(function (Issue $record, array $data) {
                        $record->forceFill(['print_price' => filled($data['price'] ?? null) ? (int) $data['price'] : null])->save();
                        \App\Support\PrintInfo::save($data);
                        \App\Models\AuditLog::record('print.info_saved', $record, ['by' => auth()->id()]);
                        Notification::make()->title(__('ছাপার তথ্য রাখা হলো'))->success()->send();
                    }),
            ])->label(__('ছাপা'))->icon('heroicon-o-printer')->button()->color('gray')
                ->visible(fn () => in_array($this->record->status, ['proposed', 'published'], true)),
            // D42: the owner gives the final approval of the AI editor's issue.
            Action::make('approveIssue')->label(__('সংখ্যা অনুমোদন'))->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn (Issue $record) => $isAdmin() && $record->status === 'proposed')
                ->modalHeading(fn (Issue $record) => __('অনুমোদন: ').$record->title)
                ->schema([
                    // Owner (2026-11-12): never publish without knowing the editorial or the cover is not ready.
                    \Filament\Forms\Components\Placeholder::make('not_ready')->hiddenLabel()
                        ->visible(fn (Issue $record) => (bool) array_filter(\App\Ai\IssueWatch::needs($record)))
                        ->content(fn (Issue $record) => new \Illuminate\Support\HtmlString('<div style="border-left:4px solid #CB1B32;padding:.6rem .8rem;background:rgba(203,27,50,.08);font-weight:700">⚠ '
                            .e(__('এখনও বাকি')).': '.e(implode(' · ', array_filter(\App\Ai\IssueWatch::needs($record), fn ($n) => $n !== __('পাঠক আর লেখকদের খবর দিন'))))
                            .'<br><span style="font-weight:400">'.e(__('অনুমোদন দিলে সংখ্যাটি এখনই পাঠকেরা দেখবেন। আগে ঠিক করতে:')).' <a style="text-decoration:underline" href="'.e(\App\Filament\Pages\Ebooks::getUrl()).'">'.e(__('মাসের পত্রিকা')).'</a> · <a style="text-decoration:underline" target="_blank" href="'.e(\App\Support\Url::to('/issue-preview/'.$record->id)).'">'.e(__('পত্রিকা কেমন দেখাবে')).'</a></span></div>')),
                    CheckboxList::make('posts')->label(__('লেখা (টিক তুলে দিলে বাদ যাবে)'))
                        // D523: the pieces the issue holds now (the list after "লেখা বদলান"), not the AI's first list
                        ->options(fn (Issue $record) => IssuePlanner::chosen($record)->mapWithKeys(fn ($p) => [$p->id => IssuePlanner::label($p, $record)])->all())
                        ->default(fn (Issue $record) => IssuePlanner::chosen($record)->pluck('id')->all())->columns(1)->bulkToggleable(),
                    DateTimePicker::make('at')->label(__('প্রকাশের দিন'))->seconds(false)->native(false)->displayFormat('d/m/Y, h:i A')->required()
                        ->default(fn (Issue $record) => preg_match('/^\d{4}-\d{2}$/', (string) $record->slug) ? max(now(), \App\Ai\IssuePlanner::publishAt($record->slug)) : now())
                        ->helperText(__('উৎসব সংখ্যা উৎসবের দিনে, অন্য সংখ্যা মাসের ১ তারিখে; ডিসেম্বরের বর্ষসেরা ২৭ তারিখে (PLAN.md)।')),
                ])
                ->action(function (Issue $record, array $data) {
                    IssuePlanner::approve($record, auth()->user(), Carbon::parse($data['at']), array_map('intval', (array) $data['posts']));
                    $draft = $record->editorialPost()?->publishState() === 'draft';   // D272: a scheduled editorial is not a draft
                    Notification::make()->title(__('সংখ্যা অনুমোদিত'))->body($draft ? __('সম্পাদকীয়টি এখনও খসড়া: সম্পাদনা করে প্রকাশ করুন।') : null)->success()->send();
                    $this->refreshFormData(['status']);
                }),
            // D426: an issue made by hand is in planning and never had the approve button.
            Action::make('publishIssue')->label(__('সংখ্যা প্রকাশ করুন'))->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn (Issue $record) => $isAdmin() && $record->status === 'planning')
                ->modalHeading(fn (Issue $record) => __('প্রকাশ: ').$record->title)
                ->modalDescription(__('আজকের বা আগের দিন দিলে সংখ্যাটি এখনই পাঠকেরা দেখবেন। পরের দিন দিলে সেই দিন নিজে থেকে প্রকাশ হবে।'))
                ->schema([
                    \Filament\Forms\Components\Placeholder::make('not_ready')->hiddenLabel()
                        ->visible(fn (Issue $record) => (bool) array_filter(\App\Ai\IssueWatch::needs($record)))
                        ->content(fn (Issue $record) => new \Illuminate\Support\HtmlString('<div style="border-left:4px solid #CB1B32;padding:.6rem .8rem;background:rgba(203,27,50,.08);font-weight:700">⚠ '
                            .e(__('এখনও বাকি')).': '.e(implode(' · ', array_filter(\App\Ai\IssueWatch::needs($record)))).'</div>')),
                    DateTimePicker::make('at')->label(__('প্রকাশের দিন'))->seconds(false)->native(false)->displayFormat('d/m/Y, h:i A')->required()
                        ->default(fn (Issue $record) => $record->published_at ?? now()),
                ])
                ->action(function (Issue $record, array $data) {
                    IssuePlanner::approve($record, auth()->user(), Carbon::parse($data['at']), []);
                    \Illuminate\Support\Facades\Cache::forget('issue.latest');
                    Notification::make()->title($record->isLive() ? __('সংখ্যা প্রকাশিত') : __('সংখ্যাটি দিনে নিজে থেকে প্রকাশ হবে'))->success()->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $record]));
                }),
            // Owner (2026-11-12): the magazine as it will look, before readers see it.
            Action::make('previewMagazine')->label(__('পত্রিকা কেমন দেখাবে'))->icon('heroicon-o-eye')->color('gray')
                ->url(fn (Issue $record) => \App\Support\Url::to('/issue-preview/'.$record->id), shouldOpenInNewTab: true),
            Action::make('editorial')->label(__('সম্পাদকীয় খসড়া'))->icon('heroicon-o-pencil')->color('gray')
                ->visible(fn (Issue $record) => $record->editorial_post_id !== null)
                ->url(fn (Issue $record) => PostResource::getUrl('edit', ['record' => $record->editorial_post_id])),
            // D402 (owner: "there should be an option to rechoose any piece inside the shonkha, instead of changing the whole
            // theme"): take pieces out and put others in, one by one; the theme, title, editorial and cover stay.
            Action::make('swapPieces')->label(__('লেখা বদলান'))->icon('heroicon-o-arrows-right-left')->color('gray')
                ->visible(fn (Issue $record) => $isAdmin() && in_array($record->status, ['proposed', 'published'], true))
                ->modalHeading(fn (Issue $record) => __('লেখা বদলান: ').$record->title)
                ->schema([
                    \Filament\Forms\Components\Placeholder::make('pages')->hiddenLabel()
                        ->content(fn (Issue $record) => __('এখন ছাপা পত্রিকায় আনুমানিক :n পাতা (লক্ষ্য :max)। আসল হিসাব "ছাপার PDF"-এ।', [
                            'n' => \App\Support\Bn::num((string) \App\Support\IssueBook::printPages(IssuePlanner::chosen($record), 3)),
                            'max' => \App\Support\Bn::num((string) \App\Support\IssueBook::PRINT_PAGES)])
                            .(IssuePlanner::fillSuggestions(IssuePlanner::chosen($record), IssuePlanner::candidates($record)) ? ' '.__('পাতা পূর্ণ করতে এআই সম্পাদকের বাছাই করা ভালো লেখা "যোগ করুন"-এ বসানো আছে; না চাইলে সরিয়ে দিন।') : '')),
                    CheckboxList::make('remove')->label(__('বাদ দিন (টিক দিন)'))
                        ->options(fn (Issue $record) => IssuePlanner::chosen($record)->mapWithKeys(fn ($p) => [$p->id => IssuePlanner::label($p, $record)])->all())
                        ->columns(1),
                    // D523 (owner: "in the piece selection search, it need to show everything. So i can search from all"):
                    // typing searches every piece on the server (title or writer); before typing, the AI editor's own picks
                    \Filament\Forms\Components\Select::make('add')->label(__('যোগ করুন'))->multiple()->searchable()->live()
                        ->searchPrompt(__('লেখার নাম বা লেখকের নাম লিখুন'))->noSearchResultsMessage(__('এই নামে কোনো লেখা পাওয়া গেল না'))
                        ->helperText(__('লেখার নাম বা লেখকের নাম লিখে সব লেখার মধ্যে খুঁজুন: যে-কোনো বিভাগ, ডেস্কের লেখাও (প্রকাশিত, সময়-ঠিক-করা বা লেখকের সম্মতির অপেক্ষায় থাকা; সম্পাদকীয় ছাড়া)। যে লেখা আগেই অন্য কোনো সংখ্যায় আছে, তা এখানে দেখায় না। কিছু না লিখলে এআই সম্পাদকের বাছাই (শুধু আসল লেখকদের লেখা) দেখায়; পাশে মান (১০-এর মধ্যে)।'))
                        ->default(fn (Issue $record) => IssuePlanner::fillSuggestions(IssuePlanner::chosen($record), IssuePlanner::candidates($record)))
                        ->options(fn (Issue $record) => IssuePlanner::candidates($record)->mapWithKeys(fn ($p) => [$p->id => IssuePlanner::label($p, $record)])->all())
                        ->getSearchResultsUsing(fn (string $search, Issue $record) => IssuePlanner::search($record, $search)->mapWithKeys(fn ($p) => [$p->id => IssuePlanner::label($p, $record)])->all())
                        ->getOptionLabelsUsing(fn (array $values, Issue $record) => \App\Models\Post::with(['authors', 'section', 'serial', 'latestAiReview'])->whereIn('id', $values)->get()
                            ->mapWithKeys(fn ($p) => [$p->id => IssuePlanner::label($p, $record)])->all()),
                    // what the chosen pieces will do that the owner may not expect: said before the click, not after
                    \Filament\Forms\Components\Placeholder::make('moves')->hiddenLabel()
                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get, Issue $record) => self::swapNotes($record, (array) $get('add')) !== [])
                        ->content(fn (\Filament\Schemas\Components\Utilities\Get $get, Issue $record) => \App\Filament\Support\Safe::html(fn () => '<div style="border-left:4px solid #CB1B32;padding:.6rem .8rem;background:rgba(203,27,50,.08)">'
                            .collect(self::swapNotes($record, (array) $get('add')))->map(fn ($n) => '<p style="margin:0 0 .25rem">'.e($n).'</p>')->implode('').'</div>')),
                ])
                ->action(function (Issue $record, array $data) {
                    $n = IssuePlanner::swap($record, array_map('intval', (array) ($data['remove'] ?? [])), array_map('intval', (array) ($data['add'] ?? [])), auth()->user());
                    // D523: what follows from the new list is redone at once or pointed to: the cover and the lists redraw
                    // themselves; the e-book is rebuilt now (no AI); the editorial is the owner's call
                    $record->refresh();
                    if ($record->ebook_path && $record->isLive() && $record->liveEditorial()) {
                        rescue(fn () => \App\Support\IssueEbook::build($record), null, true);
                    }
                    Notification::make()->title(__('লেখা বদলানো হলো'))
                        ->body(__(':out টি বাদ, :in টি যোগ', ['out' => \App\Support\Bn::num((string) $n[0]), 'in' => \App\Support\Bn::num((string) $n[1])])
                            .'। '.__('প্রচ্ছদ, তালিকা আর ছাপার পাতা এখনকার লেখা থেকে নতুন করে সাজানো হলো।')
                            .' '.__('সম্পাদকীয় আগের মতোই আছে: নতুন লেখা ধরে আবার লেখাতে উপরের "নতুন সম্পাদকীয় খসড়া" বোতামটি চাপুন।'))
                        ->success()->persistent()->send();
                }),
            // D523 (owner: "After changing pieces, how to create new editorial based on the new selection"): the AI drafts
            // from the pieces the issue holds now; the owner edits and publishes (D42). A live editorial is never touched.
            Action::make('newEditorial')->label(__('নতুন সম্পাদকীয় খসড়া'))->icon('heroicon-o-sparkles')->color('gray')
                ->visible(fn (Issue $record) => $isAdmin())
                ->modalHeading(fn (Issue $record) => __('নতুন সম্পাদকীয় খসড়া (এখনকার লেখা থেকে): ').$record->title)
                ->modalDescription(fn (Issue $record) => self::editorialPlan($record))
                ->modalSubmitActionLabel(__('হ্যাঁ, খসড়া লেখান'))
                ->schema([
                    \Filament\Forms\Components\Textarea::make('brief')->label(__('সম্পাদকীয়তে কী থাকুক (না লিখলেও চলে)'))->rows(3)->maxLength(1000)
                        ->helperText(__('যেমন: কোন লেখার কথা বলতে চান, কোন সুরে। এআই এই সংখ্যার এখনকার লেখাগুলো পড়ে খসড়া লেখে।')),
                ])
                ->action(function (Issue $record, array $data) {
                    abort_unless(auth()->user()?->hasRole(Role::Admin), 403);
                    if (IssuePlanner::chosen($record)->isEmpty()) {
                        Notification::make()->title(__('এখন হলো না'))->body(__('এই সংখ্যায় এখনও কোনো লেখা নেই। আগে লেখা যোগ করুন।'))->warning()->send();

                        return;
                    }
                    if ($why = \App\Ai\Claude::blocked() ?? \App\Ai\Team::blockedFor('editorial_draft')) {
                        Notification::make()->title(__('এখন হলো না'))->body(\App\Filament\Support\AiOff::say($why).' '.__('কাজটি নেওয়া হয়নি।'))->warning()->persistent()->send();

                        return;
                    }
                    $owner = auth()->user();
                    $id = $record->id;
                    $brief = filled($data['brief'] ?? null) ? trim(strip_tags((string) $data['brief'])) : null;
                    $how = ! ($current = $record->editorialPost()) ? 'new' : ($current->status === 'draft' ? 'replaced' : 'separate');
                    dispatch(fn () => \App\Ai\EditorialWriter::redraft(Issue::findOrFail($id), $owner, $brief))->afterResponse();
                    Notification::make()->title(__('সম্পাদকীয়র খসড়া লেখা হচ্ছে; দু-তিন মিনিট পরে পাতাটি আবার খুলুন'))
                        ->body($how === 'separate'
                            ? __('এখনকার সম্পাদকীয়তে হাত পড়বে না। নতুন খসড়াটি আলাদা লেখা হিসেবে "সম্পাদকীয়" পাতায় থাকবে; পছন্দ হলে এই পাতার "সম্পাদকীয়" ঘরে সেটি বেছে নিন।')
                            : __('খসড়া তৈরি হলে উপরের "সম্পাদকীয় খসড়া" বোতামে খুলবে। আপনি পড়ে, ঠিক করে প্রকাশ করবেন; নিজে থেকে কিছু প্রকাশ হয় না।'))
                        ->success()->persistent()->send();
                }),
            Action::make('rePropose')->label(__('নতুন প্রস্তাব'))->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn (Issue $record) => $isAdmin() && $record->status === 'proposed' && preg_match('/^\d{4}-\d{2}$/', (string) $record->slug))   // monthly issues only (D272)
                ->requiresConfirmation()->modalDescription(__('এআই সম্পাদক আবার বেছে নেবে (সম্পাদকীয় খসড়াও নতুন হবে)।'))
                ->action(function (Issue $record) {
                    [$issue, $err] = IssuePlanner::propose(auth()->user(), Carbon::parse($record->slug.'-01'));
                    $issue ? Notification::make()->title(__('নতুন প্রস্তাব তৈরি'))->success()->send()
                           : Notification::make()->title(__('হলো না'))->body($err)->warning()->send();
                    $this->refreshFormData(['title', 'theme_key', 'kind']);
                }),
            \App\Filament\Support\Deleting::page(static::$resource),
        ];
    }

    /** D523: what the owner should know about the pieces picked in "যোগ করুন" before the click: which are desk pieces. @return list<string> */
    public static function swapNotes(Issue $issue, array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));
        if (! $ids) {
            return [];
        }
        $posts = \App\Models\Post::with('authors')->whereIn('id', $ids)->get();
        $notes = [];
        $desk = $posts->filter(fn ($p) => $p->authors->contains(fn ($a) => (bool) $a->is_desk));
        if ($desk->isNotEmpty()) {
            $notes[] = __('ডেস্কের লেখা').': '.$desk->pluck('title')->implode(', ').'. '.__('আপনি নিজে বেছে নিলে ডেস্কের লেখাও সংখ্যায় থাকে; প্রচ্ছদে ডেস্কের নাম লেখা হয় না।');
        }

        return $notes;
    }

    /** D523: what "নতুন সম্পাদকীয় খসড়া" will do to this issue's editorial, said in the dialog before the click. */
    public static function editorialPlan(Issue $issue): string
    {
        $n = \App\Support\Bn::num((string) IssuePlanner::chosen($issue)->count());
        $start = __('এআই এই সংখ্যার এখনকার :nটি লেখা ধরে সম্পাদকীয়র একটি নতুন খসড়া লিখবে। খসড়া শুধু আপনার জন্য: আপনি পড়ে, ঠিক করে প্রকাশ করবেন; নিজে থেকে কিছু প্রকাশ হয় না।', ['n' => $n]);
        $current = $issue->editorialPost();
        if (! $current) {
            return $start.' '.__('এই সংখ্যার এখনও কোনো সম্পাদকীয় নেই; খসড়াটি এই সংখ্যার সম্পাদকীয় হিসেবে বসবে।');
        }
        if ($current->status === 'draft') {
            return $start.' '.__('এখনকার খসড়া ":t"-এর লেখা বদলে নতুন খসড়া বসবে। আগের লেখা হারাবে না: সেটি ওই লেখার "বদলের ইতিহাস"-এ থেকে যাবে।', ['t' => $current->title]);
        }

        return $start.' '.($current->isLive()
            ? __('এই সংখ্যার সম্পাদকীয় ":t" প্রকাশিত; তাতে হাত পড়বে না।', ['t' => $current->title])
            : __('এই সংখ্যার সম্পাদকীয় ":t" প্রকাশের অপেক্ষায় (:d); তাতে হাত পড়বে না।', ['t' => $current->title, 'd' => $current->goesOutText()]))
            .' '.__('নতুন খসড়াটি আলাদা লেখা হিসেবে "সম্পাদকীয়" পাতায় থাকবে; পছন্দ হলে এই পাতার "সম্পাদকীয়" ঘরে সেটি বেছে নিন।');
    }

    /** D270: the editorial chosen here belongs to this issue (so nothing can drift it away again). */
    protected function afterSave(): void
    {
        if ($this->record->editorial_post_id) {
            \App\Models\Post::whereKey($this->record->editorial_post_id)->update(['issue_id' => $this->record->id]);
        }
    }
}
