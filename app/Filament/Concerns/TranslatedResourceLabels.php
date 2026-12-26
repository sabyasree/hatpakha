<?php

namespace App\Filament\Concerns;

/** Resource names are written in Bengali and shown in the desk's chosen language (D45). */
trait TranslatedResourceLabels
{
    public static function getModelLabel(): string
    {
        return __((string) static::$modelLabel);
    }

    public static function getPluralModelLabel(): string
    {
        return __((string) static::$pluralModelLabel);
    }

    public static function getNavigationLabel(): string
    {
        return \App\Filament\Support\DeskMenu::text(static::$navigationLabel ?? static::$pluralModelLabel);
    }

    /** The list's heading and breadcrumb say what the menu says (D512). */
    public static function getTitleCasePluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    /** Groups are matched by their visible name, so the group name is translated too. */
    public static function getNavigationGroup(): ?string
    {
        return static::$navigationGroup ? \App\Filament\Support\DeskMenu::text((string) static::$navigationGroup) : null;
    }
}
