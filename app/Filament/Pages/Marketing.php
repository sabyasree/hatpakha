<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\SocialPost;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * The marketing desk (D51): the marketing expert's ready-to-post text for Facebook, WhatsApp and
 * Instagram, with the graphic designer's cards to download as pictures. The owner copies, posts by
 * hand, and ticks "posted". Nothing is posted automatically.
 */
class Marketing extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;
    use \Livewire\WithFileUploads;

    protected string $view = 'filament.pages.marketing';

    /** The card the browser drew, as a JPEG, on its way to Instagram (owner, 2026-11-12). */
    public $cardJpeg = null;

    /** D395: a track for the reels, on its way to the private music folder. */
    public $reelMusic = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'মার্কেটিং';

    protected static ?string $title = 'মার্কেটিং';
    protected static string|\UnitEnum|null $navigationGroup = 'চিঠি ও প্রচার';   // D512

    protected static ?int $navigationSort = 3;

    public string $filter = 'ready';

    /** "নতুন পোস্ট তৈরি করুন" (D57): ask the marketing expert for a post right now. */
    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('create')->label(__('নতুন পোস্ট তৈরি করুন'))->icon('heroicon-o-sparkles')
                ->modalHeading(__('মার্কেটিং বিশেষজ্ঞকে কী লিখতে বলবেন?'))
                ->schema([
                    \Filament\Forms\Components\Radio::make('kind')->label(__('কী নিয়ে'))->required()->default('archive')->live()->options([
                        'archive' => __('আর্কাইভ থেকে একটি ভালো লেখা (এআই বাছবে)'),
                        'piece' => __('আমার বাছা একটি লেখা'),
                        'issue' => __('একটি সংখ্যা'),
                        'weekly' => __('এই সপ্তাহের পরিকল্পনা'),
                        'next_week' => __('পরের সপ্তাহের পরিকল্পনা'),
                        'newsletter' => __('সাপ্তাহিক চিঠি (ই-মেল নিউজলেটার)'),
                        'custom' => __('নিজের বিষয় (শুভেচ্ছা, ঘোষণা, প্রশ্ন…)'),
                    ]),
                    \Filament\Forms\Components\Select::make('post_id')->label(__('লেখা'))->searchable()
                        ->getSearchResultsUsing(fn (string $search) => Post::published()->where('title', 'like', '%'.$search.'%')->latest('published_at')->limit(30)->pluck('title', 'id'))
                        ->getOptionLabelUsing(fn ($value) => Post::find($value)?->title)
                        ->visible(fn ($get) => $get('kind') === 'piece')->required(fn ($get) => $get('kind') === 'piece'),
                    \Filament\Forms\Components\Select::make('issue_id')->label(__('সংখ্যা'))
                        ->options(fn () => Issue::where('status', 'published')->orderByDesc('slug')->pluck('title', 'id'))
                        ->visible(fn ($get) => $get('kind') === 'issue')->required(fn ($get) => $get('kind') === 'issue'),
                    \Filament\Forms\Components\Textarea::make('topic')->label(__('বিষয়'))->rows(3)->maxLength(1000)
                        ->placeholder(__('যেমন: দীপাবলির শুভেচ্ছা; পুজো সংখ্যার জন্য লেখা পাঠানোর শেষ তারিখ ২০ সেপ্টেম্বর'))
                        ->visible(fn ($get) => $get('kind') === 'custom')->required(fn ($get) => $get('kind') === 'custom'),
                ])
                ->modalSubmitActionLabel(__('তৈরি করুন'))
                ->action(function (array $data) {
                    $made = match ($data['kind']) {
                        'piece' => ($p = Post::published()->find($data['post_id'] ?? 0)) ? \App\Ai\Marketer::forPiece($p, force: true) : null,
                        'issue' => ($i = Issue::find($data['issue_id'] ?? 0)) ? \App\Ai\Marketer::forIssue($i, force: true) : null,
                        'weekly' => \App\Ai\Marketer::weekly(force: true),
                        'next_week' => \App\Ai\Marketer::weekly(force: true, next: true),
                        'newsletter' => \App\Ai\EditorJobs::newsletter(force: true),
                        'custom' => \App\Ai\Marketer::custom((string) $data['topic']),
                        default => self::archivePick(),
                    };
                    $this->filter = 'ready';
                    Notification::make()->title($made ? __('তৈরি হয়েছে, নিচে দেখুন') : __('এখন হলো না; এআই থামানো আছে কি না দেখুন'))->{$made ? 'success' : 'warning'}()->send();
                }),
        ];
    }

    private static function archivePick(): ?SocialPost
    {
        $p = Post::published()->whereNotIn('id', SocialPost::where('created_at', '>=', now()->subMonths(6))->whereNotNull('subject_id')->select('subject_id'))
            ->where('published_at', '<', now()->subMonths(3))->whereHas('section', fn ($q) => $q->where('slug', '!=', \App\Models\Section::KIDS))->inRandomOrder()->first();

        return $p ? \App\Ai\Marketer::forPiece($p, 'archive', true) : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';   // D279: red = waiting for you, grey = for information
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[\App\Models\SocialPost::where('status', 'ready')->where('kind', '!=', 'weekly')->count(), 'টি পোস্ট তৈরি, দেখে নিতে পারেন']]);   // D279: every number says what it counts
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = SocialPost::where('status', 'ready')->where('kind', '!=', 'weekly')->count()) ? \App\Support\Bn::num((string) $n) : null;
    }

    /** "পরের সপ্তাহের পরিকল্পনা" (D70): plan ahead without waiting for Monday. */
    public function nextWeek(): void
    {
        $made = \App\Ai\Marketer::weekly(force: true, next: true);
        Notification::make()->title($made ? __('পরের সপ্তাহের পরিকল্পনা তৈরি হয়েছে') : __('এখন হলো না; এআই থামানো আছে কি না দেখুন'))->{$made ? 'success' : 'warning'}()->send();
    }

    public function posted(int $id): void
    {
        $s = SocialPost::findOrFail($id);
        $s->forceFill(['status' => 'posted', 'posted_at' => now(), 'posted_by' => auth()->id()])->save();
        AuditLog::record('marketing.posted', null, ['social_post' => $s->id]);
        self::undoable($id, __('"পোস্ট করা / বাদ"-এ সরানো হলো'));
    }

    /** Facebook Page (owner, 2026-11-12): post this one now. */
    public function facebookNow(int $id): void
    {
        [$ok, $msg] = \App\Support\FacebookPage::publish(SocialPost::findOrFail($id), auth()->id());
        $ok ? Notification::make()->title(__('ফেসবুক পেজে পোস্ট হয়েছে'))->success()->send()
            : Notification::make()->title(__('ফেসবুকে যায়নি'))->body($msg)->danger()->send();
    }

    /** Owner (2026-11-14, a reel Facebook refused: "how to repost. no place"): try again only where it failed. */
    public function sendAgain(int $id): void
    {
        $s = SocialPost::findOrFail($id);
        $said = [];
        if (filled($s->fb_error) && ! $s->fb_post_id) {
            [$ok, $msg] = \App\Support\FacebookPage::send($s, auth()->id());
            $said[] = 'Facebook: '.($ok ? __('গেছে') : __('যায়নি').': '.$msg);
        }
        $s->refresh();
        if (filled($s->ig_error) && ! $s->ig_media_id) {
            $s->forceFill(['ig_error' => null, 'ig_container' => null])->save();
            [$ok, $msg] = \App\Support\InstagramPage::send($s, auth()->id());
            $said[] = 'Instagram: '.($ok ? __('গেছে') : __('যায়নি').': '.$msg);
        }
        Notification::make()->title(__('আবার পাঠানো হলো'))->body(implode("\n", $said) ?: __('পাঠানোর কিছু বাকি নেই'))->send();
    }

    /** Instagram: keep the card the browser just uploaded with the post (also done ahead of time for automatic posts). */
    public function storeCard(int $id): bool
    {
        $s = SocialPost::findOrFail($id);
        $ok = false;
        if ($this->cardJpeg instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
            $ok = \App\Support\InstagramPage::saveCard($s, $this->cardJpeg->getRealPath()) !== null;
            $this->cardJpeg->delete();
        }
        $this->cardJpeg = null;

        return $ok;
    }

    /**
     * D170 (owner): post one particular card (share, quote, or a new quote card) to Facebook or Instagram. The browser
     * has just drawn it and uploaded it as `cardJpeg`.
     */
    public function cardPost(int $id, string $key, string $net): void
    {
        $s = SocialPost::findOrFail($id);
        if (! preg_match('/^(share|q\d{1,2})$/', $key) || ! in_array($net, ['facebook', 'instagram'], true)) {
            return;
        }
        $path = null;
        if ($this->cardJpeg instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
            $path = \App\Support\InstagramPage::saveCard($s, $this->cardJpeg->getRealPath(), $key);
            $this->cardJpeg->delete();
        }
        $this->cardJpeg = null;
        if (! $path) {
            Notification::make()->title(__('কার্ডের ছবি রাখা গেল না'))->danger()->send();

            return;
        }
        [$ok, $msg] = $net === 'facebook'
            ? \App\Support\FacebookPage::publishCard($s->fresh(), $path, $key, auth()->id())
            : \App\Support\InstagramPage::publishCard($s->fresh(), $path, $key, auth()->id());
        $ok ? Notification::make()->title($net === 'facebook' ? __('ছবিসহ ফেসবুক পেজে পোস্ট হয়েছে') : __('ইনস্টাগ্রামে পোস্ট হয়েছে'))->success()->send()
            : Notification::make()->title($net === 'facebook' ? __('ফেসবুকে যায়নি') : __('ইনস্টাগ্রামে যায়নি'))->body($msg)->danger()->send();
    }

    /** D170: more quote cards from the same piece (lines copied exactly from it). */
    public function moreQuotes(int $id): void
    {
        $n = \App\Ai\Marketer::moreQuotes(SocialPost::findOrFail($id));
        Notification::make()->title($n ? __(':n টি নতুন উদ্ধৃতি কার্ড তৈরি হয়েছে', ['n' => \App\Support\Bn::num((string) $n)]) : __('লেখা থেকে আর নতুন লাইন পাওয়া গেল না'))
            ->{$n ? 'success' : 'warning'}()->send();
    }

    /** D170: drop an extra quote card the owner doesn't want. */
    public function removeQuote(int $id, int $i): void
    {
        $s = SocialPost::findOrFail($id);
        $texts = (array) $s->texts;
        $quotes = array_values((array) ($texts['quotes'] ?? []));
        if (isset($quotes[$i])) {
            array_splice($quotes, $i, 1);
            $texts['quotes'] = $quotes;
            $s->forceFill(['texts' => $texts])->save();
        }
    }

    /** Instagram: post it now, with the card just uploaded (or the piece's own picture). */
    public function instagramNow(int $id, bool $withCard = false): void
    {
        if ($withCard && ! $this->storeCard($id)) {
            Notification::make()->title(__('কার্ডের ছবি রাখা গেল না'))->danger()->send();

            return;
        }
        [$ok, $msg] = \App\Support\InstagramPage::publish(SocialPost::findOrFail($id), auth()->id());
        $ok ? Notification::make()->title(__('ইনস্টাগ্রামে পোস্ট হয়েছে'))->success()->send()
            : Notification::make()->title(__('ইনস্টাগ্রামে যায়নি'))->body($msg)->danger()->send();
    }

    /** Post it at the owner's chosen time (Kolkata); the scheduler checks every 5 minutes. */
    public function facebookSchedule(int $id, string $at): void
    {
        $s = SocialPost::findOrFail($id);
        $when = rescue(fn () => \Illuminate\Support\Carbon::parse($at, 'Asia/Kolkata'), null, false);
        if (! $when || $when->isPast()) {
            Notification::make()->title(__('ভবিষ্যতের একটি সময় বেছে নিন'))->warning()->send();

            return;
        }
        $s->forceFill(['fb_scheduled_at' => $when->utc(), 'fb_error' => null])->save();
        AuditLog::record('marketing.facebook_scheduled', null, ['social_post' => $s->id, 'at' => $when->toIso8601String()]);
        Notification::make()->title(__('সময়মতো ফেসবুকে যাবে'))->success()->send();
    }

    public function facebookUnschedule(int $id): void
    {
        SocialPost::findOrFail($id)->forceFill(['fb_scheduled_at' => null])->save();
        Notification::make()->title(__('সময় বাতিল হয়েছে'))->send();
    }

    /** Automatic mode: the owner's switch (D42), admins only. */
    public function toggleFacebookAuto(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = ! \App\Support\FacebookPage::auto();
        \App\Models\Setting::put(\App\Support\FacebookPage::AUTO, $on ? '1' : '0');
        AuditLog::record('marketing.facebook_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('নিজে থেকে পোস্ট চালু হয়েছে') : __('নিজে থেকে পোস্ট বন্ধ হয়েছে'))->success()->send();
    }

    /** D342: LinkedIn automatic mode, the owner's switch (D42), admins only. */
    public function toggleLinkedInAuto(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = ! \App\Support\LinkedInPage::auto();
        \App\Models\Setting::put(\App\Support\LinkedInPage::AUTO, $on ? '1' : '0');
        AuditLog::record('marketing.linkedin_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('LinkedIn-এ নিজে থেকে পোস্ট চালু হয়েছে') : __('LinkedIn-এ নিজে থেকে পোস্ট বন্ধ হয়েছে'))->success()->send();
    }

    /** D342: send the next LinkedIn post now (to try it, or on a busy day). */
    public function linkedInNow(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $s = \App\Support\LinkedInPage::next();
        if (! $s) {
            Notification::make()->title(__('LinkedIn-এ দেওয়ার মতো পোস্ট এখন নেই'))->warning()->send();

            return;
        }
        [$ok, $why] = \App\Support\LinkedInPage::publish($s, auth()->id());
        Notification::make()->title($ok ? __('LinkedIn-এ পোস্ট হয়েছে') : __('LinkedIn-এ যায়নি').': '.$why)->{$ok ? 'success' : 'danger'}()->send();
    }

    /** D391: the Telegram channel's automatic mode, the owner's switch (D42), admins only. */
    public function toggleTelegramAuto(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = ! \App\Support\TelegramChannel::auto();
        \App\Models\Setting::put(\App\Support\TelegramChannel::AUTO, $on ? '1' : '0');
        AuditLog::record('marketing.telegram_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('টেলিগ্রামে নিজে থেকে পোস্ট চালু হয়েছে') : __('টেলিগ্রামে নিজে থেকে পোস্ট বন্ধ হয়েছে'))->success()->send();
    }

    /** D391: send the next Telegram post now (to try it). */
    public function telegramNow(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $s = \App\Support\TelegramChannel::next();
        if (! $s) {
            Notification::make()->title(__('টেলিগ্রামে দেওয়ার মতো পোস্ট এখন নেই'))->warning()->send();

            return;
        }
        [$ok, $why] = \App\Support\TelegramChannel::publish($s, auth()->id());
        Notification::make()->title($ok ? __('টেলিগ্রামে পোস্ট হয়েছে') : __('টেলিগ্রামে যায়নি').': '.$why)->{$ok ? 'success' : 'danger'}()->send();
    }

    /** D358: a network's automatic mode through Buffer (x or linkedin), the owner's switch (D42), admins only. */
    public function toggleBufferAuto(string $net): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin() || ! isset(\App\Support\BufferPosts::NETWORKS[$net])) {
            return;
        }
        $on = \App\Support\BufferPosts::toggle($net);
        $label = \App\Support\BufferPosts::NETWORKS[$net]['label'];
        AuditLog::record('marketing.buffer_auto', null, ['network' => $net, 'on' => $on]);
        Notification::make()->title($on ? __(':network-এ নিজে থেকে পোস্ট চালু হয়েছে', ['network' => $label]) : __(':network-এ নিজে থেকে পোস্ট বন্ধ হয়েছে', ['network' => $label]))->success()->send();
    }

    /** D358: send a network's next post through Buffer now (to try it, or on a busy day). */
    public function bufferNow(string $net): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin() || ! isset(\App\Support\BufferPosts::NETWORKS[$net])) {
            return;
        }
        $label = \App\Support\BufferPosts::NETWORKS[$net]['label'];
        $s = \App\Support\BufferPosts::next($net);
        if (! $s) {
            Notification::make()->title(__(':network-এ দেওয়ার মতো পোস্ট এখন নেই', ['network' => $label]))->warning()->send();

            return;
        }
        [$ok, $why] = \App\Support\BufferPosts::publish($s, $net, auth()->id());
        Notification::make()->title($ok ? __(':network-এ পোস্ট পাঠানো হয়েছে (দু মিনিটের মধ্যে দেখা যাবে)', ['network' => $label]) : __(':network-এ যায়নি', ['network' => $label]).': '.$why)->{$ok ? 'success' : 'danger'}()->send();
    }

    /** D395: a track was chosen: check it and keep it (admins only). */
    public function updatedReelMusic(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin() || ! $this->reelMusic) {
            $this->reelMusic = null;

            return;
        }
        $this->validate(['reelMusic' => 'file|max:'.(\App\Support\ReelMusic::MAX_MB * 1024)], [], ['reelMusic' => __('গান')]);
        [$ok, $msg] = \App\Support\ReelMusic::add($this->reelMusic, auth()->id());
        $this->reelMusic = null;
        Notification::make()->title($msg)->{$ok ? 'success' : 'danger'}()->send();
    }

    public function toggleReelMusic(string $file): void
    {
        if (\App\Filament\Support\Deleting::isAdmin() && ($on = \App\Support\ReelMusic::toggle($file)) !== null) {
            Notification::make()->title($on ? __('গানটি রিলে বাজবে') : __('গানটি আর রিলে বাজবে না'))->success()->send();
        }
    }

    public function removeReelMusic(string $file): void
    {
        if (\App\Filament\Support\Deleting::isAdmin() && \App\Support\ReelMusic::remove($file)) {
            Notification::make()->title(__('গানটি মুছে ফেলা হয়েছে'))->success()->send();
        }
    }

    /** D394: the daily pin of the English printables, the owner's switch, admins only. */
    public function togglePinterestPrintables(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = \App\Support\PinterestPrintables::toggle();
        AuditLog::record('marketing.pinterest_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('Pinterest-এ ছাপার পাতার পিন চালু হয়েছে') : __('Pinterest-এ ছাপার পাতার পিন বন্ধ হয়েছে'))->success()->send();
    }

    /** D394: pin the next printable now (to try it). */
    public function pinterestPrintablesNow(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $key = \App\Support\PinterestPrintables::next();
        if (! $key) {
            Notification::make()->title(__('এখন পিন করার মতো পাতা নেই'))->warning()->send();

            return;
        }
        [$ok, $why] = \App\Support\PinterestPrintables::publish($key, auth()->id());
        Notification::make()->title($ok ? __(':network-এ পোস্ট পাঠানো হয়েছে (দু মিনিটের মধ্যে দেখা যাবে)', ['network' => 'Pinterest']) : __(':network-এ যায়নি', ['network' => 'Pinterest']).': '.$why)->{$ok ? 'success' : 'danger'}()->send();
    }

    /** D528: ask Buffer what became of the pins. */
    public function checkPinterest(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $r = \App\Support\PinterestCheck::run();
        Notification::make()->title($r['ok'] ? __('Pinterest ঠিক আছে') : __('Pinterest-এ সমস্যা আছে'))->{$r['ok'] ? 'success' : 'warning'}()->send();
    }

    /** D417: the YouTube channel's automatic mode, the owner's switch, admins only. */
    public function toggleYouTubeAuto(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = ! \App\Support\YouTubeChannel::auto();
        \App\Models\Setting::put(\App\Support\YouTubeChannel::AUTO, $on ? '1' : '0');
        AuditLog::record('marketing.youtube_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('YouTube-এ নিজে থেকে রিল দেওয়া চালু হয়েছে') : __('YouTube-এ নিজে থেকে রিল দেওয়া বন্ধ হয়েছে'))->success()->send();
    }

    /** D417: send the next reel to YouTube now (to try it). */
    public function youTubeNow(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $s = \App\Support\YouTubeChannel::next();
        if (! $s) {
            Notification::make()->title(__('YouTube-এ দেওয়ার মতো রিল এখন নেই'))->warning()->send();

            return;
        }
        [$ok, $why] = \App\Support\YouTubeChannel::publish($s, auth()->id());
        Notification::make()->title($ok ? __('YouTube-এ রিল গেছে') : __('YouTube-এ যায়নি').': '.$why)->{$ok ? 'success' : 'danger'}()->send();
    }

    public function youTubeDisconnect(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        \App\Support\YouTubeChannel::disconnect();
        AuditLog::record('marketing.youtube_disconnected', null, []);
        Notification::make()->title(__('YouTube সংযোগ সরানো হয়েছে'))->success()->send();
    }

    public function linkedInDisconnect(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        \App\Support\LinkedInPage::disconnect();
        AuditLog::record('marketing.linkedin_disconnected', null, []);
        Notification::make()->title(__('LinkedIn সংযোগ সরানো হয়েছে'))->success()->send();
    }

    /** Owner (2026-11-14): "I can't see the weekly report": make it now, without waiting for Sunday night. Admins only. */
    public function reviewNow(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        \App\Support\MarketingStats::collect();
        \App\Support\MarketingAnalyst::review();
        Notification::make()->title(__('সপ্তাহের হিসাব তৈরি হয়েছে'))->success()->send();
    }

    /** D189: the switch for answering readers' comments by itself. Admins only. */
    public function toggleReplies(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $on = ! \App\Support\CommentReplies::auto();
        \App\Models\Setting::put(\App\Support\CommentReplies::AUTO, $on ? '1' : '0');
        AuditLog::record('marketing.replies_auto', null, ['on' => $on]);
        Notification::make()->title($on ? __('কমেন্টের উত্তর চালু হয়েছে') : __('কমেন্টের উত্তর বন্ধ হয়েছে'))->success()->send();
    }

    /** D189: take back one reply (deleted on Facebook or Instagram too). */
    public function deleteReply(int $id): void
    {
        $ok = \App\Support\CommentReplies::delete(\App\Models\SocialComment::findOrFail($id));
        Notification::make()->title($ok ? __('উত্তরটি মুছে ফেলা হয়েছে') : __('মোছা গেল না; ফেসবুক বা ইনস্টাগ্রামে গিয়ে মুছুন'))->{$ok ? 'success' : 'danger'}()->send();
    }

    /** D189: the owner has seen a comment the team did not answer. */
    public function seenComment(int $id): void
    {
        \App\Models\SocialComment::where('status', 'flagged')->findOrFail($id)->forceFill(['status' => 'skipped'])->save();
    }

    /** Owner: "how to check you can comment on Facebook?" Asks Facebook what the Page's key may do. */
    public array $fbCheck = [];

    public function checkFacebook(): void
    {
        $this->fbCheck = \App\Support\FacebookPage::permissions();
    }

    public function dismiss(int $id): void
    {
        SocialPost::findOrFail($id)->forceFill(['status' => 'dismissed'])->save();
        self::undoable($id, __('বাদ দেওয়া হলো'));
    }

    /** Delete a weekly plan or a post for good (owner, 2026-11-09). Admins only, like every delete in the desk. */
    public function deleteSocial(int $id): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $s = SocialPost::findOrFail($id);
        AuditLog::record('marketing.deleted', null, ['social_post' => $s->id, 'kind' => $s->kind, 'title' => mb_substr((string) $s->title, 0, 120)]);
        $s->delete();
        Notification::make()->title(__('মুছে ফেলা হয়েছে'))->success()->send();
    }

    /** Clears the "পোস্ট করা / বাদ" list in one go. */
    public function clearDone(): void
    {
        if (! \App\Filament\Support\Deleting::isAdmin()) {
            return;
        }
        $n = SocialPost::where('kind', '!=', 'weekly')->where('status', '!=', 'ready')->delete();
        AuditLog::record('marketing.cleared', null, ['count' => $n]);
        Notification::make()->title(\App\Support\Bn::num((string) $n).__('টি মুছে ফেলা হয়েছে'))->success()->send();
    }

    /** Undo (D70): back to "পোস্টের জন্য তৈরি". From the notification, or from the "পোস্ট করা / বাদ" list. */
    #[\Livewire\Attributes\On('mk-restore')]
    public function restore(int $id): void
    {
        SocialPost::findOrFail($id)->forceFill(['status' => 'ready', 'posted_at' => null, 'posted_by' => null])->save();
        Notification::make()->title(__('ফিরিয়ে আনা হয়েছে'))->success()->send();
    }

    private static function undoable(int $id, string $title): void
    {
        Notification::make()->title($title)->success()->actions([
            \Filament\Actions\Action::make('undo')->label(__('ফিরিয়ে আনুন'))->button()->close()->dispatch('mk-restore', ['id' => $id]),
        ])->send();
    }

    public function data(): array
    {
        // The weekly plan is a guide, pinned on top whatever is ticked (D70); the list below holds the posts.
        $plans = SocialPost::where('kind', 'weekly')->latest()->limit(2)->get();
        $items = SocialPost::with('subject')->where('kind', '!=', 'weekly')->where('status', $this->filter === 'done' ? '!=' : '=', 'ready')->latest()->limit(40)->get();

        $newsletter = \App\Models\Newsletter::where('status', 'draft')->latest()->first();
        $readers = \App\Models\NewsletterSubscriber::whereNotNull('consented_at')->where('suppressed', false)->whereNotIn('status', ['unsubscribed', 'bounced'])->count();

        // D182: what goes out today and tomorrow, with what readers did
        $from = now('Asia/Kolkata')->startOfDay()->utc();
        $schedule = SocialPost::whereBetween('slot_at', [$from, $from->copy()->addDays(2)])->orderBy('slot_at')->limit(30)->get()
            ->map(fn (SocialPost $s) => ['s' => $s, 'sum' => \App\Support\MarketingStats::sum($s), 'where' => self::where($s)]);

        return ['schedule' => $schedule, 'whatsapp' => \App\Support\MarketingPlan::whatsapp(), 'fbChannel' => \App\Support\MarketingPlan::whatsapp('facebook_channel'), 'lessons' => \App\Support\MarketingStats::saved(), 'review' => \App\Support\MarketingAnalyst::saved(),
            'comments' => \App\Models\SocialComment::with('post')->whereIn('status', ['flagged', 'replied', 'failed'])->orderByRaw("status = 'flagged' desc")->latest('id')->limit(30)->get(), 'plans' => $plans, 'newsletter' => $newsletter, 'readers' => $readers, 'items' => $items->map(fn (SocialPost $s) => ['s' => $s, 'card' => self::card($s), 'link' => self::link($s)])];
    }

    /** The page a post is about (D87): the piece, the issue, else the home page. */
    public static function link(SocialPost $s): string
    {
        $subject = $s->subject;
        if (filled($s->texts['link'] ?? null) && str_starts_with((string) $s->texts['link'], url('/'))) {
            return (string) $s->texts['link'];   // D175: পাঠকের কলম posts point at the week's page
        }

        return $subject instanceof Post || $subject instanceof Issue ? $subject->url() : \App\Support\Url::to('/');
    }

    /** What the designer's card shows: only real data (title, writer, exact quote, picture). */
    public static function card(SocialPost $s): ?array
    {
        $subject = $s->subject;
        if ($s->kind === 'kolom') {   // D175: the week's theme, or a reader's line, as a quote card
            return ['title' => $s->title, 'by' => 'পাঠকের কলম', 'section' => 'পাঠকের কলম', 'quote' => (string) ($s->texts['quote'] ?? ''), 'image' => null];
        }
        if ($subject instanceof Post) {
            return [
                'title' => $subject->title,
                'by' => $subject->authors->first()?->publicName() ?? '',
                'section' => $subject->section?->name_bn ?? '',
                'quote' => $s->texts['quote'] ?? '',
                'image' => $subject->featured_image_path ? asset(ltrim($subject->featured_image_path, '/')) : null,
            ];
        }
        if ($s->kind === 'poster' && filled($s->texts['image'] ?? null)) {   // the designer's poster: picture + headline + line
            return ['title' => $s->title, 'by' => 'হাতপাখা', 'section' => '', 'quote' => $s->texts['quote'] ?? '', 'image' => asset(ltrim($s->texts['image'], '/'))];
        }
                if ($subject instanceof Issue) {
            return ['title' => $subject->title, 'by' => 'সংখ্যা', 'section' => '', 'quote' => '', 'image' => $subject->cover_path ? asset(ltrim($subject->cover_path, '/')) : null];
        }

        return null;
    }

    /**
     * Owner (2026-11-14: "it shows posted but I can't see it on Facebook or Instagram. How to see details? Is it really
     * posted? What is the error?"): for one post, what happened on each network, in plain words, with the address
     * where it can be seen, when it went and whether a person or the plan sent it.
     *
     * @return list<array{net: string, text: string, link: ?string, bad: bool}>
     */
    public static function where(SocialPost $s): array
    {
        $log = AuditLog::whereIn('action', ['marketing.facebook', 'marketing.instagram'])->where('meta->social_post', $s->id)->latest('id')->get()->keyBy('action');
        $when = function (string $action) use ($log): string {
            $l = $log[$action] ?? null;

            return $l ? ' ('.\App\Support\Bn::num($l->created_at->timezone('Asia/Kolkata')->format('d/m H:i')).', '.($l->user_id ? __('হাতে') : __('নিজে থেকে')).')' : '';
        };
        $waiting = $s->status === 'ready' ? ($s->format !== 'link' && ! $s->media ? __('ছবি তৈরি হচ্ছে') : __('সময়ের অপেক্ষায়')) : __('যায়নি');
        $out = [];
        $fbState = $s->texts['fb_state'] ?? null;
        $out[] = ['net' => 'Facebook'] + match (true) {
            blank($s->texts['facebook'] ?? null) => ['text' => __('এখানে যাবে না'), 'link' => null, 'bad' => false],
            filled($s->texts['fb_skip'] ?? null) && ! $s->fb_post_id => ['text' => $s->texts['fb_skip'] === 'reel' ? __('রিল ফেসবুকে নিজে থেকে যায় না') : __('আজকের ফেসবুক পোস্ট হয়ে গেছে, এটি যাবে না'), 'link' => null, 'bad' => false],   // D405
            filled($s->fb_error) => ['text' => __('যায়নি').': '.mb_substr((string) $s->fb_error, 0, 160), 'link' => null, 'bad' => true],
            (bool) $s->fb_post_id && $s->format === 'reel' && $s->media && $fbState !== 'ready' => ['text' => __('ফেসবুক নিয়েছে, ভিডিও তৈরি করছে').$when('marketing.facebook'), 'link' => \App\Support\FacebookPage::linkTo($s), 'bad' => false],
            (bool) $s->fb_post_id => ['text' => __('পোস্ট হয়েছে').$when('marketing.facebook'), 'link' => \App\Support\FacebookPage::linkTo($s), 'bad' => false],
            default => ['text' => $waiting, 'link' => null, 'bad' => false],
        };
        // D401: Facebook lets no app tag a person; the writer's own Facebook, to tag by hand once the post is up
        if (filled($s->texts['facebook'] ?? null)) {
            foreach (\App\Support\SocialTags::byHand($s) as [$name, $fb]) {
                $out[] = ['net' => 'Facebook', 'text' => __('লেখককে নিজে ট্যাগ করুন: :name', ['name' => $name]), 'link' => $fb, 'bad' => false];
            }
        }
        $out[] = ['net' => 'Instagram'] + match (true) {
            blank($s->texts['instagram'] ?? null) => ['text' => __('এখানে যাবে না'), 'link' => null, 'bad' => false],
            filled($s->ig_error) => ['text' => __('যায়নি').': '.mb_substr((string) $s->ig_error, 0, 160), 'link' => null, 'bad' => true],
            (bool) $s->ig_media_id => ['text' => __('পোস্ট হয়েছে').$when('marketing.instagram'), 'link' => $s->ig_permalink, 'bad' => false],
            (bool) $s->ig_container => ['text' => __('ইনস্টাগ্রাম ভিডিও তৈরি করছে'), 'link' => null, 'bad' => false],
            default => ['text' => $waiting, 'link' => null, 'bad' => false],
        };

        return $out;
    }
}
