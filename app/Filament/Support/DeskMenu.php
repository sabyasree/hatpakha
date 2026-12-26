<?php

namespace App\Filament\Support;

/**
 * The desk's menu (D512): seven groups in the order of the work, and the words of the menu.
 * A page or resource says its own group, place and Bengali name; this class holds the groups
 * and gives a menu entry its English name when that differs from the same word used elsewhere
 * (a list is "Writers", one record is "Writer").
 */
class DeskMenu
{
    /** The groups, in order; true = folded until opened (it opens by itself when the current page is in it). */
    public const GROUPS = [
        'আপনার সিদ্ধান্ত' => false,
        'সংখ্যা ও প্রকাশ' => false,
        'লেখক' => false,
        'চিঠি ও প্রচার' => false,
        'ছোটরা, শেখা ও খেলা' => true,
        'রিপোর্ট ও খাতা' => true,
        'সেটিং ও এআই' => true,
    ];

    /** A menu word in the desk's language: "মেনু: …" in lang/en.json wins over the plain word. */
    public static function text(?string $bn): string
    {
        $bn = (string) $bn;
        $key = 'মেনু: '.$bn;
        $menu = __($key);

        return $menu === $key ? __($bn) : $menu;
    }
}
