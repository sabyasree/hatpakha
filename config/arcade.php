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
     * a one-time welcome strip; for 30 days the games home has the "where are the older games?" line. Empty = neither.
     */
    'opened' => env('ARCADE_OPENED', '2026-12-26'),
];
