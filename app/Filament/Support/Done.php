<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;

/**
 * D512: a one-click action says what it did, and the red numbers in the menu follow at once (they kept the old
 * number until the page was loaded again).
 */
final class Done
{
    /** A short "done" line, and the menu's numbers counted again. */
    public static function say(mixed $livewire, string $title, ?string $body = null): void
    {
        Notification::make()->title($title)->body($body)->success()->send();
        self::menu($livewire);
    }

    /**
     * D515 (desk review: "the message says the writer was told, while this server sends no mail"): off the live site
     * (staging, a test copy) mail to readers and writers is held back on purpose (App\Support\MailGuard). A message
     * that says "sent" gets this line under it there; on the live site it adds nothing.
     */
    public static function offLive(?string $body = null): ?string
    {
        if (rescue(fn () => \App\Support\MailGuard::live(), true, false)) {
            return $body;
        }
        $note = __('এটি আসল সাইট নয়: এখান থেকে পাঠক বা লেখকের কাছে ই-মেল যায় না, তাই এই চিঠিটি কারও কাছে পৌঁছয়নি।');

        return filled($body) ? $body.' '.$note : $note;
    }

    /** Count the menu's numbers again, without loading the page again. */
    public static function menu(mixed $livewire): void
    {
        if (is_object($livewire) && method_exists($livewire, 'dispatch')) {
            rescue(fn () => $livewire->dispatch('refresh-sidebar'), null, false);
        }
    }
}
