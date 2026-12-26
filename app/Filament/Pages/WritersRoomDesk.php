<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\AddaPost;
use App\Models\Setting;
use App\Models\User;
use App\Support\WritersRoom;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D420: the desk side of লেখকের আড্ডা (the writers-only room). What waits for the owner comes first: posts the AI was
 * unsure about, posts with a link or phone number, posts members reported. Then the newest talk, each with "remove",
 * and the writers shut out of the room. One switch: clearly fine posts show by themselves, or every post waits.
 */
class WritersRoomDesk extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.writers-room';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'আপনার সিদ্ধান্ত';   // D512

    protected static ?string $navigationLabel = 'আড্ডা';

    protected static ?string $title = 'আড্ডা';

    protected static ?string $slug = 'adda';

    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AddaPost::where('status', 'held')->orWhere(fn ($q) => $q->where('status', 'shown')->where('reports', '>', 0))->count();

        return $n ? (string) $n : null;
    }

    protected function getViewData(): array
    {
        $waiting = AddaPost::with('parent')->where('status', 'held')->orWhere(fn ($q) => $q->where('status', 'shown')->where('reports', '>', 0))->oldest('id')->limit(100)->get();
        $recent = AddaPost::with('parent')->where('status', 'shown')->where('reports', 0)->latest('id')->limit(60)->get();
        $blocked = User::whereNotNull('adda_blocked_at')->orderByDesc('adda_blocked_at')->limit(100)->get();

        return ['jobs' => collect(\App\Support\OpenAdda::JOBS)->map(fn ($j, $k) => [$j[0], $j[1], \App\Support\OpenAdda::jobOn($k)])->all(),
            'open' => ['posts' => AddaPost::where('room', 'khola')->where('status', 'shown')->whereNotNull('user_id')->count(), 'people' => AddaPost::where('room', 'khola')->where('status', 'shown')->whereNotNull('user_id')->distinct()->count('user_id')],
            'waiting' => $waiting, 'recent' => $recent, 'blocked' => $blocked, 'auto' => WritersRoom::auto(),
            'people' => WritersRoom::people($waiting->pluck('user_id')->merge($recent->pluck('user_id'))->merge($blocked->pluck('id'))),
            'counts' => ['posts' => AddaPost::where('status', 'shown')->whereNull('parent_id')->count(), 'replies' => AddaPost::where('status', 'shown')->whereNotNull('parent_id')->count(),
                'writers' => AddaPost::where('status', 'shown')->distinct()->count('user_id')]];
    }

    public function toggleAuto(): void
    {
        $on = ! WritersRoom::auto();
        Setting::put(WritersRoom::AUTO, $on ? '1' : '0');
        \App\Models\AuditLog::record('adda.auto', null, ['on' => $on]);
        Notification::make()->success()->title($on ? __('পরিষ্কার ভালো লেখা এখন নিজে থেকে উঠবে।') : __('এখন থেকে প্রতিটি লেখা আপনি দেখে ছাড়বেন।'))->send();
    }

    /** D453: one of the desk's own jobs in the open room, on or off. */
    public function toggleJob(string $job): void
    {
        if (isset(\App\Support\OpenAdda::JOBS[$job])) {
            \App\Support\OpenAdda::setJob($job, ! \App\Support\OpenAdda::jobOn($job));
            Notification::make()->success()->title(\App\Support\OpenAdda::jobOn($job) ? __('চালু হল') : __('বন্ধ হল'))->send();
        }
    }

    public string $hourWriter = '';

    public string $hourWords = '';

    /** D453: the owner names a writer who will answer readers' questions; the talk stays on top for a week. */
    public function openHour(): void
    {
        $writer = trim(strip_tags($this->hourWriter));
        $words = trim(strip_tags($this->hourWords));
        if (mb_strlen($writer) < 2 || mb_strlen($words) < 10) {
            Notification::make()->warning()->title(__('লেখকের নাম আর দু-এক লাইন লিখুন।'))->send();

            return;
        }
        \App\Support\OpenAdda::openHour($writer, $words);
        $this->hourWriter = $this->hourWords = '';
        Notification::make()->success()->title(__('প্রশ্নোত্তরের কথাটি আড্ডার উপরে এক সপ্তাহ থাকবে।'))->send();
    }

    public function showPost(int $id): void
    {
        if ($p = AddaPost::find($id)) {
            WritersRoom::show($p);
            WritersRoom::watch();
            Notification::make()->success()->title(__('লেখাটা আড্ডায় দেখানো হল।'))->send();
        }
    }

    public function removePost(int $id): void
    {
        if ($p = AddaPost::find($id)) {
            WritersRoom::remove($p, auth()->user());
            WritersRoom::watch();
            Notification::make()->success()->title(__('লেখাটা সরানো হল।'))->send();
        }
    }

    public function block(int $userId, bool $block = true): void
    {
        $u = User::find($userId);
        if ($u && ! WritersRoom::staff($u)) {
            WritersRoom::block($u, $block);
            Notification::make()->success()->title($block ? __('এই লেখকের জন্য আড্ডা বন্ধ করা হল।') : __('এই লেখকের জন্য আড্ডা আবার খোলা হল।'))->send();
        }
    }
}
