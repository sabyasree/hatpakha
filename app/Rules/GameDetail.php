<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The small "detail" a game of the খেলাঘর sends with its result (resources/js/arcade/games/*.js, `detail: { … }`): a
 * flat list of a few named numbers, yes/no values or short words ({ right: 7, asked: 10 }), kept beside the score.
 *
 * Deliberately strict, and never a server error: a list inside the list, a long word, a strange name or too many
 * values is refused with 422. (Until 2026-12-25 the rule here was `scalar`, which this Laravel does not have: every
 * signed-in score with a detail answered 500. `ValidationRulesExistTest` now walks every rule name in app/.)
 */
final class GameDetail implements ValidationRule
{
    public const MAX_KEYS = 12;

    public const MAX_KEY = 24;

    public const MAX_TEXT = 60;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }
        if (! is_array($value) || count($value) > self::MAX_KEYS) {
            $fail('detail');

            return;
        }
        foreach ($value as $key => $v) {
            // a name as the games write it: letters, digits, underscore; a list (0, 1, 2…) has no names and is refused
            if (! is_string($key) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,'.(self::MAX_KEY - 1).'}$/', $key)) {
                $fail('detail');

                return;
            }
            $fine = $v === null || is_bool($v) || is_int($v) || (is_float($v) && is_finite($v))
                || (is_string($v) && mb_strlen($v) <= self::MAX_TEXT && mb_check_encoding($v, 'UTF-8'));
            if (! $fine) {
                $fail('detail');

                return;
            }
        }
    }
}
