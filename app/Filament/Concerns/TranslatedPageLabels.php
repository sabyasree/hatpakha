<?php

namespace App\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;

/** Page titles are written in Bengali and shown in the desk's chosen language (D45). */
trait TranslatedPageLabels
{
    public function getTitle(): string|Htmlable
    {
        // A page named like its menu entry reads the same in both places (D512).
        return static::$title === (static::$navigationLabel ?? null)
            ? \App\Filament\Support\DeskMenu::text(static::$title)
            : __((string) static::$title);
    }

    public static function getNavigationLabel(): string
    {
        return \App\Filament\Support\DeskMenu::text(static::$navigationLabel ?? static::$title);
    }

    /** Groups are matched by their visible name, so the group name is translated too. */
    public static function getNavigationGroup(): ?string
    {
        return static::$navigationGroup ? \App\Filament\Support\DeskMenu::text((string) static::$navigationGroup) : null;
    }
}
