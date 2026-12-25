<?php

/**
 * D494: the খেলাঘর (arcade). Everything here is OFF until the owner decides otherwise.
 */
return [
    // Membership locks. Off: every game is open to everyone and nothing about membership is shown anywhere.
    'locks' => (bool) env('ARCADE_LOCKS', false),

    'ads' => [
        // An ad between rounds (ctx.adBreak()). Needs Google's H5 Games Ads approval first: off, and the hook does nothing.
        'interstitial' => (bool) env('ARCADE_ADS_INTERSTITIAL', false),
        // A hint or an extra try for watching an ad (ctx.reward()). Same approval: off.
        'rewarded' => (bool) env('ARCADE_ADS_REWARDED', false),
    ],
    /*
     * The play-test gate (Arcade::FUN_MIN). Off for now: every built game is shown. On (true): a game the play-testers
     * marked under 4 is kept back (no page, no tile). "strict": a game with no mark yet is kept back too.
     * `php artisan hatpakha:arcade-status` shows what each setting would keep back.
     */
    'fun_gate' => match (strtolower((string) env('ARCADE_FUN_GATE', 'off'))) {
        '1', 'true', 'on' => true,
        'strict' => 'strict',
        default => false,
    },
    /*
     * PLAN 4 (7, 10): the day the খেলাঘর opened on this site (YYYY-MM-DD). For 14 days from it, returning players see
     * a one-time welcome line; for 30 days the games home has the "where are the older games?" line. Empty = neither.
     *
     * RELEASE STEP (docs/PROGRESS.md): set ARCADE_OPENED in ENV_FILE to the day the খেলাঘর really goes live. The
     * welcome line (14 days), the "where" line (30 days) and the badge "প্রথম দিনের খেলোয়াড়" (an account with a score
     * dated before this day) all count from it; with the default below and a later release, the welcome is cut short
     * and the badge's line is drawn on the wrong day. `php artisan hatpakha:arcade-status` warns while it is not set.
     */
    'opened' => env('ARCADE_OPENED', '2026-12-26'),
    // was ARCADE_OPENED given, or is 'opened' the default above? (for the warning only)
    'opened_set' => env('ARCADE_OPENED') !== null,
];
