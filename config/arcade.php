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
     * PLAN 4 (7, 10): the day the খেলাঘর opened on this site (YYYY-MM-DD). For 14 days from it, returning players see
     * a one-time welcome strip; for 30 days the games home has the "where are the older games?" line. Empty = neither.
     */
    'opened' => env('ARCADE_OPENED', '2026-12-26'),
];
