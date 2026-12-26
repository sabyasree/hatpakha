<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/**
 * D515 (desk review: "server words shown to the owner"): the desk says in a plain sentence what went wrong or what is
 * not set up, and what to do; the server's own words (an exception, a setting's name, a file in docs/) sit behind a
 * small "কারিগরি তথ্য" that opens on a click, for whoever looks after the server. Everything is escaped.
 */
final class Tech
{
    public static function fold(?string $raw): HtmlString
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return new HtmlString('');
        }

        return new HtmlString('<details data-tech style="display:inline-block;vertical-align:top;font-weight:400;font-size:.82rem;opacity:.85;max-width:100%">'
            .'<summary style="cursor:pointer;text-decoration:underline">'.e(__('কারিগরি তথ্য')).'</summary>'
            .'<span dir="ltr" lang="en" style="display:block;margin-top:.2rem;font-family:ui-monospace,monospace;white-space:pre-wrap;overflow-wrap:anywhere">'.e(mb_substr($raw, 0, 600)).'</span></details>');
    }
}
