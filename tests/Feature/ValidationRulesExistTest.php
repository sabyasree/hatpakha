<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * 2026-12-25: `'detail.*' => 'nullable|scalar'` in the খেলাঘর's score address named a rule this Laravel does not have.
 * The framework finds that out only when the field is filled, so every signed-in score with a detail answered 500
 * while the tests (which sent none) stayed green. This walks every validation rule written as text in app/ and checks
 * that the installed framework has it.
 */
class ValidationRulesExistTest extends TestCase
{
    /** Rule words the validator handles without a `validate…` method of that name. */
    private const NO_METHOD = ['bail', 'nullable', 'sometimes'];

    public function test_every_rule_name_written_in_app_exists_in_this_laravel(): void
    {
        $sites = 0;
        $seen = [];
        $bad = [];
        foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
            foreach (self::rules(token_get_all($file->getContents())) as [$name, $line]) {
                $seen[$name] = true;
                if (! self::exists($name)) {
                    $bad[] = $file->getRelativePathname().':'.$line.' "'.$name.'"';
                }
            }
            $sites += substr_count($file->getContents(), 'validate(') + substr_count($file->getContents(), 'Validator::make(');
        }
        $this->assertSame([], $bad, 'validation rules that this Laravel does not have (they fail only when the field is filled)');
        // the walk really read the rules: the common ones were met, and many of them
        $this->assertGreaterThan(40, $sites);
        $this->assertGreaterThan(15, count($seen), implode(' ', array_keys($seen)));
        foreach (['required', 'string', 'integer', 'max', 'nullable', 'boolean', 'in', 'email', 'array'] as $name) {
            $this->assertArrayHasKey($name, $seen);
        }
    }

    public function test_the_walk_catches_a_rule_that_does_not_exist(): void
    {
        $code = '<?php $request->validate(["a" => "required|scalar", "k" => [$kind === "advertise" ? "required" : "prohibited"], "b" => ["nullable", "strnig", "regex:/^a|b$/", "in:".implode(",", ["x|y"])], "c" => fn ($a, $v, $f) => $f("not a rule")]);'
            .' Validator::make(["scalar" => "notarule"], ["d" => "sometimes|numeric|wholenumber"], ["d.numeric" => "message|text"]);';
        $names = array_column(self::rules(token_get_all($code)), 0);
        $this->assertSame(['required', 'scalar', 'required', 'prohibited', 'nullable', 'strnig', 'regex', 'in', 'sometimes', 'numeric', 'wholenumber'], $names);
        $this->assertSame(['scalar', 'strnig', 'wholenumber'], array_values(array_filter($names, fn ($n) => ! self::exists($n))));
    }

    private static function exists(string $name): bool
    {
        return in_array($name, self::NO_METHOD, true) || method_exists(Validator::class, 'validate'.Str::studly($name));
    }

    /**
     * The rule names in a file's tokens: the first argument of `->validate(` / `->validateWithBag(` (second there) and
     * the second of `Validator::make(` / `validator(`. Only text written straight in the rules array counts: what
     * stands inside a call's brackets or a closure's body (a message, the values of an `in`) is not a rule name.
     *
     * @return list<array{0:string,1:int}>
     */
    private static function rules(array $tokens): array
    {
        $tokens = array_values(array_filter($tokens, fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $out = [];
        $n = count($tokens);
        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];
            if (! is_array($t) || $t[0] !== T_STRING || ($tokens[$i + 1] ?? null) !== '(') {
                continue;
            }
            $before = $tokens[$i - 1] ?? null;
            $call = strtolower($t[1]);
            $arg = match (true) {
                $call === 'validate' && is_array($before) && in_array($before[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true) => 0,
                $call === 'validatewithbag' && is_array($before) && $before[0] === T_OBJECT_OPERATOR => 1,
                $call === 'make' && is_array($before) && $before[0] === T_DOUBLE_COLON && is_array($tokens[$i - 2] ?? null) && str_ends_with($tokens[$i - 2][1], 'Validator') => 1,
                $call === 'validator' && ! (is_array($before) && in_array($before[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)) => 1,
                default => null,
            };
            if ($arg === null) {
                continue;
            }
            // walk the call's arguments; depth 0 = straight in the call, square brackets do not count as depth
            $at = 0;
            $round = 0;
            $curly = 0;
            for ($j = $i + 2; $j < $n; $j++) {
                $x = $tokens[$j];
                if ($x === '(') {
                    $round++;
                } elseif ($x === ')') {
                    if ($round === 0) {
                        break;
                    }
                    $round--;
                } elseif ($x === '{' || (is_array($x) && $x[0] === T_CURLY_OPEN)) {
                    $curly++;
                } elseif ($x === '}') {
                    $curly--;
                } elseif ($x === ',' && $round === 0 && $curly === 0 && self::squareDepth($tokens, $i + 2, $j) === 0) {
                    $at++;
                } elseif ($at === $arg && $round === 0 && $curly === 0 && is_array($x) && $x[0] === T_CONSTANT_ENCAPSED_STRING) {
                    $next = $tokens[$j + 1] ?? null;
                    $compared = fn ($y) => is_array($y) && in_array($y[0], [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_EQUAL, T_IS_NOT_EQUAL], true);
                    if ((is_array($next) && $next[0] === T_DOUBLE_ARROW) || $compared($next) || $compared($tokens[$j - 1])) {
                        continue;   // a field's name, or a word something is compared with ($kind === 'advertise' ? 'required' : 'prohibited')
                    }
                    $text = stripcslashes(substr($x[1], 1, -1));
                    $parts = preg_match('/(^|\|)(not_)?regex:/', $text) ? [preg_replace('/^(.*\|)?((not_)?regex):.*$/s', '$2', $text)] : explode('|', $text);
                    foreach ($parts as $part) {
                        $name = strtolower(trim(explode(':', $part, 2)[0]));
                        if ($name !== '' && preg_match('/^[a-z_]+$/', $name)) {
                            $out[] = [$name, $x[2]];
                        }
                    }
                }
            }
        }

        return $out;
    }

    private static function squareDepth(array $tokens, int $from, int $to): int
    {
        $d = 0;
        for ($k = $from; $k < $to; $k++) {
            $d += $tokens[$k] === '[' ? 1 : ($tokens[$k] === ']' ? -1 : 0);
        }

        return $d;
    }
}
