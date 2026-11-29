<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\AuthorBook;
use App\Models\AuthorElsewhere;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * লেখকের ঘর (D337, owner: "light check"): the books and pieces-published-elsewhere that writers added. An editor
 * only checks that they look real and the links open, then shows them, or does not. Nothing a writer adds is shown
 * before a person clicks here (D42); nothing here is done by the AI.
 */
class WriterExtras extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.writer-extras';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'সংখ্যা ও প্রকাশ';

    protected static ?string $navigationLabel = 'লেখকের বই ও অন্যত্র লেখা';

    protected static ?string $title = 'লেখকের বই ও অন্যত্র লেখা';

    protected static ?string $slug = 'writer-extras';

    protected static ?int $navigationSort = 11;

    public string $only = 'pending';   // pending | approved | rejected

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    public static function waiting(): int
    {
        return AuthorBook::where('status', 'pending')->count() + AuthorElsewhere::where('status', 'pending')->count();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = self::waiting();

        return $n ? \App\Support\Bn::num((string) $n) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('লেখকের দেওয়া, দেখা বাকি');
    }

    protected function getViewData(): array
    {
        $status = in_array($this->only, ['pending', 'approved', 'rejected'], true) ? $this->only : 'pending';

        return [
            'books' => AuthorBook::with('author')->where('status', $status)->latest('updated_at')->limit(100)->get(),
            'elsewhere' => AuthorElsewhere::with('author')->where('status', $status)->latest('updated_at')->limit(100)->get(),
        ];
    }

    public function decide(string $kind, int $id, string $to): void
    {
        abort_unless(in_array($to, ['approved', 'rejected', 'pending'], true), 422);
        $item = $kind === 'book' ? AuthorBook::find($id) : AuthorElsewhere::find($id);
        if (! $item) {
            return;
        }
        // saved quietly: an editor's decision is not a change by the writer (which would send it back to wait)
        $item->forceFill(['status' => $to, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()])->saveQuietly();
        \App\Support\WriterHome::forget($item->author_id);
        AuditLog::record('writer_extra.'.$to, $item->author, [$kind => $id]);
        Notification::make()->title($to === 'approved' ? __('ঘরে দেখানো হচ্ছে') : ($to === 'rejected' ? __('দেখানো হবে না') : __('আবার দেখা বাকি')))->success()->send();
    }
}
