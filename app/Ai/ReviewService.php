<?php

namespace App\Ai;

use App\Http\Controllers\SubmissionController;
use App\Models\AiReview;
use App\Models\AiUsage;
use App\Models\Post;

/**
 * Runs AI reviews with the cost guards from PLAN.md §4: off unless enabled + keyed, cheap pre-filter before
 * any call, an admin pause switch (no cap, D37), and every call's tokens and cost logged. Reports are advice for editors only.
 */
final class ReviewService
{
    public function reviewer(string $provider): Reviewer
    {
        return match ($provider) {
            'openai' => app(OpenAiReviewer::class),
            default => app(AnthropicReviewer::class),
        };
    }

    /**
     * D297 (owner, 2026-11-25: "Lower effort on submission reports. Only more effort if from desk I click এআই দিয়ে পড়ান"):
     * a report made by itself (a new submission, the hourly shift) thinks less; one the editor asks for thinks more.
     */
    public const AUTO_EFFORT = 'low';

    public const DESK_EFFORT = 'high';

    public function run(Post $post, ?string $provider = null, string $purpose = 'review', ?string $blindRun = null, ?string $label = null, ?string $effort = null): AiReview
    {
        AnthropicReviewer::$effortNow = $effort ?? self::AUTO_EFFORT;
        try {
            return $this->runNow($post, $provider, $purpose, $blindRun, $label);
        } finally {
            AnthropicReviewer::$effortNow = null;
        }
    }

    private function runNow(Post $post, ?string $provider, string $purpose, ?string $blindRun, ?string $label): AiReview
    {
        $provider ??= (string) config('ai.provider');
        $reviewer = $this->reviewer($provider);
        $base = ['post_id' => $post->id, 'provider' => $provider, 'model' => $reviewer->model() ?: '-', 'blind_run' => $blindRun, 'blind_label' => $label];

        if ($why = $this->blockedReason($post, $provider)) {
            return AiReview::create($base + ['status' => 'skipped', 'error' => $why]);
        }

        $outcome = $reviewer->review($post, SubmissionController::sections()->pluck('slug')->all());
        $this->logUsage($provider, $reviewer->model(), $purpose, $post->id, $outcome->usage);

        return AiReview::create($base + [
            'status' => $outcome->report ? 'done' : 'failed',
            'report' => $outcome->report,
            'score' => $outcome->report['quality_score'] ?? null,
            'error' => $outcome->error,
        ]);
    }

    /** Null when a call may go ahead; otherwise a plain reason (stored with the skipped review). */
    public function blockedReason(Post $post, string $provider): ?string
    {
        if (! config('ai.enabled')) {
            return 'AI is switched off (AI_ENABLED=false)';
        }
        // The owner's pause button in /desk → এআই সেটিং ও খরচ (no spending cap, D37).
        if (AiSwitch::paused()) {
            return 'AI is paused by an admin';
        }
        if (app()->environment('production') && ! \App\Support\RelaunchLetters::onLiveSite() && ! config('ai.allow_off_live')) {
            return 'Not the live site: AI spends nothing here';   // D273
        }
        if (Team::paused('editor')) {
            return 'AI editor is paused';
        }
        if (blank(config("ai.{$provider}.key"))) {
            return "No API key for {$provider}";
        }
        $words = count(preg_split('/\s+/u', trim(strip_tags((string) $post->body_html)), -1, PREG_SPLIT_NO_EMPTY));
        if ($words < (int) config('ai.min_words')) {
            return "Too short for an AI review ({$words} words)";
        }

        return null;
    }

    public static function cost(string $model, array $u): float
    {
        $p = config("ai.prices.{$model}") ?? (str_starts_with($model, 'claude-') ? null : config('ai.prices.openai'));
        if (! $p) {
            return 0.0;
        }

        return ($u['in'] * $p['in'] + $u['out'] * $p['out'] + $u['cache_read'] * $p['cache_read'] + $u['cache_write'] * $p['cache_write']) / 1_000_000;
    }

    private function logUsage(string $provider, string $model, string $purpose, int $postId, array $u): void
    {
        if (array_sum($u) === 0) {
            return;
        }
        AiUsage::create([
            'provider' => $provider, 'model' => $model, 'purpose' => $purpose, 'post_id' => $postId,
            'input_tokens' => $u['in'], 'output_tokens' => $u['out'], 'cache_read_tokens' => $u['cache_read'], 'cache_write_tokens' => $u['cache_write'],
            'cost_usd' => self::cost($model, $u),
        ]);
    }
}
