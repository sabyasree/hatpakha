<?php

namespace App\Support;

/**
 * D119: whether this page carries the Google Analytics tag. Only on the live site (hatpakha.com), only with a
 * valid measurement id, never on children's pages (D101: children's pages carry no ads or tracking).
 */
final class Analytics
{
    /** EU/EEA, UK and Switzerland: analytics waits for the visitor's consent there. */
    public const CONSENT_REGIONS = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
        'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'GB', 'CH'];

    /** 2026-12-19 (owner: "don't count analytics for admin visits"): signed in with a desk account (editor or above). */
    public static function staff(): bool
    {
        return auth()->user()?->hasRole(\App\Enums\Role::Editor) ?? false;
    }

    public static function id(): ?string
    {
        $id = strtoupper(trim((string) config('services.google.measurement_id')));
        if (! preg_match('/^G-[A-Z0-9]{4,14}$/', $id) || ! RelaunchLetters::onLiveSite() || request()->attributes->get('hp.no_ads') || self::staff()) {
            return null;
        }

        return $id;
    }

    /**
     * 2026-12-02 (outside review: "distinguish readers, writers and players"): what kind of page this is, sent to
     * Google Analytics as its content group, so game traffic never looks like readers. Decided by the address; a
     * page Seo calls an article and no rule claims is a piece.
     */
    public const GROUPS = [
        'game' => '#^/khela(/|$)#',
        'english' => '#^/(english|festivals|numbers|phrases|your-name-in-bengali|bengali-baby-names)(/|$)#',
        'learn' => '#^/(janun/learn-bengali|worksheets|charts|start|parents)(/|$)#',
        'tool' => '#^/(bangla-typing|tools|bijoy-converter|bangla-number-to-words|bangla-word-counter|bangla-date-converter|bangla-age-calculator|bangla-typing-test|bangla-text-on-photo|bangla-text-fixer|bangla-handwriting-sheet|unicode-to-bijoy|bangla-calendar-pdf|photo-signature-resizer|land-measurement-converter|gpa-calculator|bangla-invitation-card|print|pdf)(/|$)#',
        'reference' => '#^/janun(/|$)#',
        'reader_column' => '#^/kolom(/|$)#',
        'adda' => '#^/adda(/|$)#',   // D453
        'writer' => '#^/(submit|account|login|register|golpo-kobita-likhun|lekhar-dak|hatpakhay-ki-ache|lekhoker-pata|author-profile|lekhok-porichiti|@)#',
        'list' => '#^/(category|tag|author|archive|bishoy|lekhok|dharabahik|sonkha|sonkolon|pathoker-pochhondo|search)(/|$)#',
    ];

    public static function group(string $path, ?string $seoType = null): string
    {
        $path = '/'.ltrim(rawurldecode($path), '/');
        if ($path === '/' || $path === '') {
            return 'home';
        }
        foreach (self::GROUPS as $group => $pattern) {
            if (preg_match($pattern, $path)) {
                return $group;
            }
        }

        return $seoType === 'article' ? 'piece' : 'other';
    }
}
