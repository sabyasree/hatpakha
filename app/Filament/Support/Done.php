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

    /** Count the menu's numbers again, without loading the page again. */
    public static function menu(mixed $livewire): void
    {
        if (is_object($livewire) && method_exists($livewire, 'dispatch')) {
            rescue(fn () => $livewire->dispatch('refresh-sidebar'), null, false);
        }
    }
}
