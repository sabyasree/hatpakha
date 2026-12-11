<?php

namespace App\Support;

use App\Models\Setting;

/**
 * D402: the printed issue's imprint (Press and Registration of Periodicals Act, 2023: editor, publisher and owner,
 * printer and place, contact). The owner fills it in /desk (an issue → ছাপা → "দাম ও ছাপার তথ্য"), changes it any time; ENV_FILE values
 * (config('app.print')) are only a fallback. Real values only; the print page warns while one is missing.
 */
class PrintInfo
{
    public const KEYS = ['editor', 'publisher', 'printer', 'contact'];   // the price is each issue's own (issues.print_price)

    public const CONTACT = 'editor@hatpakha.com';   // owner, 2026-12-10

    /** @return array<string, ?string> */
    public static function all(): array
    {
        $out = [];
        foreach (self::KEYS as $k) {
            $v = trim((string) (Setting::get('print.'.$k) ?? config('app.print.'.$k) ?? ''));
            $out[$k] = $v !== '' ? $v : ($k === 'contact' ? self::CONTACT : null);
        }

        return $out;
    }

    public static function save(array $data): void
    {
        foreach (self::KEYS as $k) {
            if (array_key_exists($k, $data)) {
                $v = trim((string) $data[$k]);
                Setting::put('print.'.$k, $v !== '' ? $v : null);
            }
        }
    }
}
