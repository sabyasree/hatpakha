<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Editor form. body_html is sanitised again on save by the Post model (docs/SECURITY.md §4). */
class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            // D279: a serial's episode names its serial at the top; a new serial shows the writer's whole proposal
            \Filament\Schemas\Components\View::make('filament.serial-banner')->columnSpanFull()
                ->visible(fn (?Post $record) => (bool) $record?->serial_id && ! in_array($record?->status, ['published'], true)),
            // What to do with a waiting submission, at the top (owner, 2026-11-12).
            \Filament\Schemas\Components\View::make('filament.review-guide')->columnSpanFull()
                ->visible(fn (?Post $record) => $record?->status === 'pending'),
            Section::make(__('লেখার পাঠ'))->collapsible()->columnSpan(2)->schema([
                TextInput::make('title')->label(__('শিরোনাম'))->required()->maxLength(400),
                TextInput::make('slug')->label(__('ঠিকানা'))->required()->maxLength(380)
                    ->helperText(__('প্রকাশিত লেখার ঠিকানা বদলালে পুরনো ঠিকানা থেকে পাঠক নিজে থেকেই নতুনটিতে পৌঁছবেন।'))
                    ->unique(ignoreRecord: true),
                Textarea::make('excerpt')->label(__('সারাংশ'))->rows(2),
                // D172: one line under a serial episode about what comes next
                TextInput::make('episode_teaser')->label(__('পরের পর্বে (এক লাইন)'))->maxLength(300)
                    ->visible(fn (?Post $record) => (bool) $record?->serial_id)
                    ->helperText(__('পর্বের শেষে "পরের পর্বে" লেখার নিচে দেখায়, পরের পর্ব প্রকাশ না হওয়া পর্যন্ত। কিছু ফাঁস না করে কৌতূহল জাগান। খালি রাখলে দেখাবে না।')),
                RichEditor::make('body_html')->label(__('লেখার পাঠ'))->required()
                    ->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'superscript', 'subscript'], ['h3', 'blockquote', 'bulletList', 'orderedList', 'horizontalRule'], ['alignStart', 'alignCenter', 'alignEnd'], ['link', 'clearFormatting', 'undo', 'redo']])
                    // Stored alignment is a ta-* class (D40); the editor reads it as text-align.
                    ->formatStateUsing(fn (?string $state) => \App\Support\HtmlSanitizer::alignmentForEditor($state))
                    // D338 (owner: "I can't remove the space between the lines"; "invisible zero-width spaces, I can't fix it")
                    ->hintAction(self::joinLinesAction()),
                // D515: the three decisions again, under the text, so a long piece does not need a scroll back to the top
                \Filament\Schemas\Components\View::make('filament.decide-here')
                    ->visible(fn (?Post $record, $livewire) => $record?->status === 'pending' && $livewire instanceof \App\Filament\Resources\Posts\Pages\EditPost),
            ]),
            Group::make()->columnSpan(1)->schema([
                // D101: children's pieces: age band and word meanings (the AI teacher suggests; the owner edits)
                Section::make(__('ছোটদের হাতপাখা'))->collapsible()->visible(fn (?Post $record) => $record?->section?->slug === \App\Models\Section::KIDS)->schema([
                    \Filament\Forms\Components\Select::make('age_band')->label(__('বয়স'))->options(\App\Support\Lang::t(\App\Ai\KidsTeacher::AGES)),
                    // D321: a child who has finished this unit of বাংলা শিখি can read this piece; the unit's page suggests it
                    \Filament\Forms\Components\Select::make('reading_unit')->label(__('বাংলা শিখি: কোন পাঠের পরে পড়া যায়'))
                        ->options(collect(\App\Support\LearnCourse::units())->mapWithKeys(fn ($u) => [$u['n'] => \App\Support\Bn::num((string) $u['n']).'. '.$u['title']])->all())
                        ->helperText(__('শিশু এই পাঠ শেষ করলে গল্পটা নিজে পড়তে পারবে। ফাঁকা রাখলে বাংলা শিখিতে দেখানো হবে না।')),
                    \Filament\Forms\Components\Repeater::make('glossary')->label(__('শব্দের মানে'))->schema([
                        TextInput::make('word')->label(__('শব্দ'))->required()->maxLength(40),
                        TextInput::make('bn')->label(__('বাংলায়'))->required()->maxLength(160),
                        TextInput::make('en')->label(__('ইংরেজিতে'))->maxLength(160),
                    ])->columns(1)->reorderable()->addActionLabel(__('শব্দ যোগ করুন'))->maxItems(12)->defaultItems(0),
                ]),
                // D95: an AI draft's desk-only note (facts to check, photo ideas). Never shown to readers.
                Section::make(__('এআই খসড়ার নোট'))->collapsible()->visible(fn (?Post $record) => filled($record?->ai_note))->schema([
                    Placeholder::make('ai_note_text')->hiddenLabel()->content(fn (Post $record) => new \Illuminate\Support\HtmlString('<div style="white-space:pre-wrap;line-height:1.7">'.e($record->ai_note).'</div>')),
                ]),
                // What an editor needs to decide on a form submission, without leaving the page.
                Section::make(__('জমার তথ্য'))->collapsible()->visible(fn (?Post $record) => $record?->submitted_by !== null)->schema([
                    Placeholder::make('writer')->label(__('লেখক অ্যাকাউন্ট'))
                        ->content(fn (Post $record) => ($record->submittedBy?->name ?? '—').' · '.($record->submittedBy?->email ?? '')),
                    Placeholder::make('writer_history')->label(__('এর আগে প্রকাশিত'))
                        ->content(fn (Post $record) => \App\Support\Bn::num((int) $record->authors->sum('published_count')).__('টি লেখা')),
                    Placeholder::make('words')->label(__('দৈর্ঘ্য'))
                        ->content(fn (Post $record) => \App\Support\Bn::num(count(preg_split('/\s+/u', trim(strip_tags((string) $record->body_html)), -1, PREG_SPLIT_NO_EMPTY))).__(' শব্দ')),
                    // A draft is not a submission: say when it was started and last changed (owner, 2026-11-12).
                    Placeholder::make('submitted')->label(fn (Post $record) => $record->submitted_at ? __('জমা') : __('খসড়া, এখনও জমা দেননি'))
                        ->content(fn (Post $record) => $record->submitted_at
                            ? \App\Support\Bn::num((string) $record->submitted_at->diffForHumans())
                            : __('শুরু').' '.\App\Support\Bn::num((string) $record->created_at?->diffForHumans()).' · '.__('শেষ বদল').' '.\App\Support\Bn::num((string) $record->updated_at?->diffForHumans())),
                    Placeholder::make('original')->label(__('মৌলিকতার ঘোষণা'))
                        ->content(fn (Post $record) => $record->originality_confirmed_at ? __('লেখক নিশ্চিত করেছেন') : __('নেই')),
                    Placeholder::make('ai')->label(__('এআই পরামর্শ'))
                        ->content(fn (Post $record) => $record->latestAiReview?->score !== null ? \App\Support\Bn::num($record->latestAiReview->score).__('/১০ (উপরে "এআই রিপোর্ট")') : __('নেই')),
                    Placeholder::make('last_note')->label(__('শেষ বার্তা লেখককে'))
                        ->content(fn (Post $record) => $record->review_note ?: '—'),
                    // D161: the letters that actually went to the writer about this piece, exactly as sent.
                    Placeholder::make('letters')->label(__('লেখককে পাঠানো চিঠি'))
                        ->content(function (Post $record) {
                            $letters = \App\Models\SentLetter::where('post_id', $record->id)->latest('sent_at')->limit(5)->get(['kind', 'sent_at']);
                            if ($letters->isEmpty()) {
                                return __('এখনও কোনও চিঠি যায়নি');
                            }
                            $url = \App\Filament\Resources\SentLetters\SentLetterResource::getUrl('index').'?post='.$record->id;

                            return new \Illuminate\Support\HtmlString($letters->map(fn ($l) => e(__(\App\Support\WriterLetters::KINDS[$l->kind] ?? $l->kind)).' · '.e(\App\Support\Bn::num((string) $l->sent_at?->diffForHumans())))->implode('<br>')
                                .'<br><a href="'.e($url).'" style="text-decoration:underline">'.e(__('চিঠিগুলো পড়ুন')).'</a>');
                        }),
                ]),
                // D113: human readers' feedback on this AI-written piece, and the rewrite waiting beside the current text.
                Section::make(__('মানুষের মতামত'))->collapsible()->visible(fn (?Post $record) => $record && ($record->rewrite_html || \App\Models\WritingFeedback::where('post_id', $record->id)->exists()))
                    ->schema([
                        Placeholder::make('feedback_view')->hiddenLabel()->content(fn (Post $record) => new \Illuminate\Support\HtmlString(view('filament.post-feedback', ['post' => $record])->render())),
                    ])->footerActions([
                        \Filament\Actions\Action::make('useRewrite')->size('sm')->icon('heroicon-o-check')->color('success')
                            ->label(fn (?Post $record) => $record?->rewrite_kind === 'previous' ? __('আগের সংস্করণে ফিরুন') : __('নতুন সংস্করণ বসান'))
                            ->visible(fn (?Post $record) => (bool) $record?->rewrite_html)->requiresConfirmation()
                            ->action(function (Post $record, $livewire) {
                                \App\Ai\Rewriter::swap($record);
                                $livewire->refreshFormData(['title', 'body_html']);
                                \Filament\Notifications\Notification::make()->title(__('বসানো হয়েছে'))->body(__('অন্য সংস্করণটি রাখা আছে; চাইলে ফিরতে পারেন।'))->success()->send();
                            }),
                        \Filament\Actions\Action::make('dropRewrite')->size('sm')->icon('heroicon-o-x-mark')->color('gray')->label(__('বাদ দিন'))
                            ->visible(fn (?Post $record) => $record?->rewrite_kind === 'proposed')->requiresConfirmation()
                            ->action(fn (Post $record) => \App\Ai\Rewriter::discard($record)),
                    ]),
                // D64: the cover, and any picture the designer has drawn for it, always visible on the edit page.
                Section::make(__('প্রচ্ছদ'))->collapsible()->visible(fn (?Post $record) => $record !== null)->schema([
                    Placeholder::make('cover_now')->hiddenLabel()->content(fn (Post $record) => new \Illuminate\Support\HtmlString(
                        view('filament.post-cover', ['post' => $record])->render())),
                ])->footerActions([
                    // Owner (2026-11-07): replace the cover with your own picture; the old one can be put back.
                    \Filament\Actions\Action::make('uploadCover')->icon('heroicon-o-arrow-up-tray')->color('gray')->size('sm')
                        ->label(fn (?Post $record) => $record?->featured_image_path ? __('ছবি বদলান') : __('ছবি দিন'))
                        ->modalHeading(__('প্রচ্ছদের ছবি'))
                        ->modalDescription(__('JPG, PNG বা WebP, ৮ MB পর্যন্ত। চওড়া ছবি (অন্তত ১২০০ পিক্সেল) সবচেয়ে ভালো দেখায়। এখনকার ছবি রাখা থাকবে, "আগের প্রচ্ছদে ফিরুন" টিপে ফেরানো যাবে।'))
                        ->schema([
                            \Filament\Forms\Components\FileUpload::make('cover')->hiddenLabel()->image()->required()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(8192)
                                ->disk('local')->directory('cover-uploads')->visibility('private'),
                        ])
                        ->action(function (Post $record, array $data, $livewire) {
                            $disk = \Illuminate\Support\Facades\Storage::disk('local');
                            $path = (string) $data['cover'];
                            try {
                                \App\Support\CoverImage::replaceByEditor($record, $disk->path($path));
                            } finally {
                                $disk->delete($path);
                            }
                            \App\Models\AuditLog::record('post.cover_replaced', $record);
                            $livewire->refreshFormData(['featured_image_path']);
                            \Filament\Notifications\Notification::make()->title(__('প্রচ্ছদ বদলানো হয়েছে'))->success()->send();
                        }),
                    \Filament\Actions\Action::make('useDrawn')->label(__('এটা বসান'))->icon('heroicon-o-check')->color('success')->size('sm')
                        ->visible(fn (?Post $record) => (bool) $record?->proposed_image_path)
                        ->action(function (Post $record, $livewire) {
                            \App\Support\CoverImage::acceptProposed($record);
                            \App\Models\AuditLog::record('post.ai_images_approved', $record, ['count' => 1]);
                            $livewire->refreshFormData(['featured_image_path']);
                            \Filament\Notifications\Notification::make()->title(__('ছবি বসানো হয়েছে'))->success()->send();
                        }),
                    \Filament\Actions\Action::make('dropDrawn')->label(__('বাদ দিন'))->icon('heroicon-o-x-mark')->color('gray')->size('sm')
                        ->visible(fn (?Post $record) => (bool) $record?->proposed_image_path)
                        ->action(function (Post $record) {
                            \App\Support\CoverImage::discardProposed($record);
                            \Filament\Notifications\Notification::make()->title(__('বাদ দেওয়া হয়েছে। ভুল হলে "ফিরিয়ে আনুন" টিপুন।'))->send();
                        }),
                    // D70: undo a drop, or go back to the cover that was replaced.
                    \Filament\Actions\Action::make('restoreSpare')->icon('heroicon-o-arrow-uturn-left')->color('gray')->size('sm')
                        ->label(fn (?Post $record) => ($record ? \App\Support\CoverImage::spare($record)['kind'] ?? '' : '') === 'dropped' ? __('বাদ দেওয়া ছবি ফিরিয়ে আনুন') : __('আগের প্রচ্ছদে ফিরুন'))
                        ->visible(fn (?Post $record) => $record && \App\Support\CoverImage::spare($record))
                        ->action(function (Post $record, $livewire) {
                            \App\Support\CoverImage::restoreSpare($record);
                            \App\Models\AuditLog::record('post.cover_restored', $record);
                            $livewire->refreshFormData(['featured_image_path']);
                            \Filament\Notifications\Notification::make()->title(__('ফিরিয়ে আনা হয়েছে'))->success()->send();
                        }),
                ]),
                // D73: the certificate, as the writer sees it (published pieces).
                Section::make(__('শংসাপত্র'))->collapsible()->visible(fn (?Post $record) => (bool) $record?->isLive() && $record->authors()->where('is_desk', false)->exists())
                    ->collapsible()->schema([
                        Placeholder::make('cert_now')->hiddenLabel()->content(function (Post $record) {
                            $c = \App\Models\Certificate::with('post.issue')->where('post_id', $record->id)->where('kind', 'publication')->whereNull('revoked_at')->first();
                            $sample = $c ?? new \App\Models\Certificate(['kind' => 'publication', 'post_id' => $record->id, 'author_name_snapshot' => $record->authors->first()?->publicName(),
                                'title_snapshot' => $record->title, 'issue_label' => $record->issue?->status === 'published' ? $record->issue->title : null]);
                            $sample->setRelation('post', $record);
                            $note = $c ? '<div style="font-size:.85rem;margin-top:.5rem"><a href="'.e($c->verifyUrl()).'" target="_blank" style="text-decoration:underline;font-weight:600">'.e(__('শংসাপত্রের পাতা খুলুন')).'</a> · '.e($c->code).'</div>'
                                : '<div style="font-size:.85rem;opacity:.75;margin-top:.5rem">'.e(__('এখনও দেওয়া হয়নি; এটি নমুনা। উপরের "শংসাপত্র" মেনু থেকে দিন।')).'</div>';

                            return new \Illuminate\Support\HtmlString(view('filament.partials.cert-preview', ['certificate' => $sample])->render().$note);
                        }),
                    ]),
                // D67: the writer's own reading: listen, then approve or remove.
                Section::make(__('লেখকের পাঠ'))->collapsible()->visible(fn (?Post $record) => (bool) $record?->audio_path)->schema([
                    Placeholder::make('audio_now')->hiddenLabel()->content(fn (Post $record) => new \Illuminate\Support\HtmlString(
                        '<audio controls preload="none" src="'.e($record->audio_path).'" style="width:100%"></audio><div style="font-size:.85rem;opacity:.75;margin-top:.35rem">'
                        .e($record->audio_status === 'approved' ? __('লেখার পাতায় চলছে।') : __('অনুমোদনের অপেক্ষায়। শুনে ঠিক থাকলে অনুমোদন দিন।')).'</div>')),
                ])->footerActions([
                    \Filament\Actions\Action::make('approveAudio')->label(__('অনুমোদন দিন'))->icon('heroicon-o-check')->color('success')->size('sm')
                        ->visible(fn (?Post $record) => $record?->audio_status === 'pending')
                        ->action(fn (Post $record) => \App\Support\AudioReading::approve($record)),
                    \Filament\Actions\Action::make('removeAudio')->label(__('পাঠ সরান'))->icon('heroicon-o-trash')->color('gray')->size('sm')->requiresConfirmation()
                        ->action(fn (Post $record) => \App\Support\AudioReading::remove($record)),
                ]),
                Section::make(__('প্রকাশ'))->collapsible()->schema([
                    Select::make('status')->label(__('অবস্থা'))->required()->default('draft')
                        // D272: "waiting for the writer's agreement" only through মনোনীত with a word change (it needs the word list)
                        ->options(fn (?Post $record) => \App\Support\Lang::t(array_filter(\App\Filament\Resources\Posts\Tables\PostsTable::STATUS,
                            fn ($k) => $k !== 'confirm' || $record?->status === 'confirm', ARRAY_FILTER_USE_KEY))),
                    DateTimePicker::make('published_at')->label(__('প্রকাশের সময়'))->native(false)->displayFormat('d/m/Y, h:i A')->seconds(false)->live()
                        ->rule(fn (?Post $record) => \App\Support\SerialDay::rule($record))->helperText(fn (?Post $record) => $record?->serial ? ($record->serial->isDaily() ? __('রোজের ধারাবাহিকের পর্ব: দিনে একটি। সময় ভারতের।') : __('ধারাবাহিকের পর্ব: শুধু শনিবার। সময় ভারতের।')) : __('সময় ভারতের।')),
                    // Owner, 2026-11-23: a writer already told a date hears of a new one, when the editor saves with this ticked.
                    Toggle::make('tell_new_date')->label(__('লেখককে নতুন তারিখ জানান (ই-মেলে)'))->default(true)->dehydrated(false)
                        ->helperText(__('সংরক্ষণ করলে লেখক আগের আর নতুন তারিখ দিয়ে একটি ছোট ই-মেল পাবেন।'))
                        ->visible(fn (?Post $record, $get) => \App\Support\DateChange::applies($record, $get('published_at'), $get('status'))),
                    Select::make('section_id')->label(__('বিভাগ'))->relationship('section', 'name_bn')->preload(),
                    Select::make('authors')->label(__('লেখক'))->relationship('authors', 'display_name')->multiple()->searchable()->required(),
                    Select::make('issue_id')->label(__('সংখ্যা'))->relationship('issue', 'title'),
                    // D293: topic pages; the archivist (AI) suggests, a choice made here is kept
                    \Filament\Forms\Components\CheckboxList::make('topics')->label(__('বিষয়ের পাতা'))->options(\App\Support\Topics::options())->columns(2)
                        ->helperText(fn (?Post $record) => $record?->topics_by === 'ai' ? __('এআই সংগ্রাহক বেছেছে। বদলালে আপনার পছন্দই থাকবে।') : __('এখানে টিক দিলে লেখাটি সেই বিষয়ের পাতায় দেখা যাবে।')),
                    Select::make('format')->label(__('পড়ার ধরন'))->options(['poem' => __('কবিতা (লাইন ধরে)'), 'prose' => __('গদ্য')])->required()->default('prose'),
                    Select::make('language')->label(__('ভাষা'))->options(['bn' => __('বাংলা'), 'en' => __('ইংরেজি'), 'hi' => __('হিন্দি')])->required()->default('bn'),
                ]),
            ]),
            Section::make(__('গুগল ও শেয়ার'))->collapsible()->columnSpan(2)->collapsible()->schema([
                TextInput::make('seo_title')->label(__('গুগলের জন্য শিরোনাম'))->maxLength(70),
                Textarea::make('seo_description')->label(__('গুগলের জন্য বিবরণ'))->maxLength(160)->rows(2),
                Toggle::make('noindex')->label(__('গুগলে দেখাবে না')),
                // D442: the owner may write or change the note by hand; saving it here is the approval
                Textarea::make('why_note')->label(__('সম্পাদকের টীকা'))->rows(2)->maxLength(500)
                    ->helperText(__('লেখার নিচে দেখানো হয়: এক-দু লাইনে, লেখাটি কেন নিলেন। ফাঁকা রাখলে কিছু দেখানো হয় না।')),
                // D447: the same subject's piece in the other language; each page then links to the other
                Select::make('twin_post_id')->label(__('অন্য ভাষায় এই লেখা'))->searchable()
                    ->getSearchResultsUsing(fn (string $search) => \App\Models\Post::published()->where('title', 'like', '%'.$search.'%')->limit(20)->pluck('title', 'id')->all())
                    ->getOptionLabelUsing(fn ($value) => \App\Models\Post::find($value)?->title)
                    ->helperText(__('একই বিষয়ে ইংরেজি (বা বাংলা) লেখাটি বেছে দিন। দুই পাতাতেই একে অন্যের লিংক দেখাবে। একটিতে দিলেই হয়।')),
                // D111: no ads on a piece where they would feel wrong (grief, a death, a tragedy).
                Toggle::make('no_ads')->label(__('এই লেখায় বিজ্ঞাপন নয়'))->helperText(__('শোক, মৃত্যু বা দুর্ঘটনার লেখায় বিজ্ঞাপন বেমানান লাগলে চালু করুন।')),
                TextInput::make('seo_keyphrase')->label(__('মূল শব্দগুচ্ছ'))->maxLength(120),
                Textarea::make('share_text')->label(__('হোয়াটসঅ্যাপ / ফেসবুকের লেখা'))->maxLength(300)->rows(2),
                TextInput::make('featured_image_alt')->label(__('ছবির বর্ণনা (চোখে দেখতে না পাওয়া পাঠকের জন্য)'))->maxLength(200),
                Placeholder::make('related')->label(__('আরও পড়ুন (এসইও বিশেষজ্ঞের বাছাই)'))
                    ->content(fn (?Post $record) => $record && $record->related_ids ? Post::whereIn('id', $record->related_ids)->pluck('title')->implode(' · ') : '—'),
                Placeholder::make('seo_done')->label(__('এসইও বিশেষজ্ঞ'))
                    ->content(fn (?Post $record) => $record?->seo_proposal ? __('প্রস্তাব অপেক্ষায় (উপরে "এসইও প্রস্তাব বসান")') : ($record?->seo_done_at ? __('কাজ হয়েছে').' · '.\App\Support\Bn::num((string) $record->seo_done_at->diffForHumans()) : __('এখনও হয়নি'))),
]),
        ]);
    }

    /**
     * D338: join lines that stand one per paragraph into stanzas, and drop invisible spaces, on the saved text, with a
     * live preview. Words never change (BodyFormatter::joinLines refuses otherwise). The open form then takes the new
     * text, so a later "save" does not write the old one back (the lesson of 2026-11-14).
     */
    public static function joinLinesAction(): \Filament\Actions\Action
    {
        $modes = ['blank' => __('একলা লাইনগুলো জোড়া দিন; ফাঁকা লাইনে নতুন স্তবক'), 'single' => __('একলা লাইনগুলো জোড়া দিন; আগের স্তবকগুলো যেমন আছে থাকবে'), 'all' => __('পুরো লেখাটা একটাই স্তবক')];

        return \Filament\Actions\Action::make('joinLines')->label(__('লাইনের ফাঁক সরান'))->icon('heroicon-o-bars-3-bottom-left')->color('gray')
            ->visible(fn (?Post $record) => $record !== null && trim((string) $record->body_html) !== '')
            ->modalHeading(__('লাইনের মাঝের ফাঁক সরান'))
            ->modalDescription(__('প্রতিটি লাইন আলাদা অনুচ্ছেদ হলে লাইনের মাঝে বড় ফাঁক দেখায়। এখানে লাইনগুলো জোড়া দিয়ে স্তবক হয়, অদৃশ্য অক্ষরও সরে যায়। শব্দ একটুও বদলায় না। সেভ না-করা বদল থাকলে আগে সেভ করুন।'))
            ->modalSubmitActionLabel(__('এভাবে বসান'))
            ->schema([
                Radio::make('mode')->label(__('কীভাবে জোড়া দেবেন'))->options($modes)->default('blank')->required()->live(),
                Placeholder::make('preview')->label(__('কেমন দেখাবে'))
                    ->content(fn (?Post $record, $get) => \App\Filament\Support\Safe::html(fn () => new \Illuminate\Support\HtmlString(
                        '<div class="hp-join-preview" style="max-height:24rem;overflow:auto;border:1px solid rgba(127,127,127,.3);border-radius:.75rem;padding:.75rem 1rem;line-height:1.8">'
                        .\App\Support\BodyFormatter::joinLines((string) $record?->body_html, (string) ($get('mode') ?: 'blank')).'</div>'
                        .'<style>.hp-join-preview p{margin:0 0 1em}</style>'))),
            ])
            ->action(function (Post $record, array $data, $livewire) {
                $new = \App\Support\BodyFormatter::joinLines((string) $record->body_html, (string) ($data['mode'] ?? 'blank'));
                if (\App\Support\BodyFormatter::$refused) {
                    \Filament\Notifications\Notification::make()->title(__('এই লেখায় এটা করা গেল না; কিছুই বদলানো হয়নি।'))->danger()->send();

                    return;
                }
                $record->forceFill(['body_html' => $new])->save();
                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['body_html']);
                }
                \Filament\Notifications\Notification::make()->title(__('লাইনের ফাঁক সরানো হয়েছে'))->success()->send();
            });
    }
}
