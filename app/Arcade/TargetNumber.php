<?php

namespace App\Arcade;

/**
 * D494: লক্ষ্য সংখ্যা (Target Number), the daily math puzzle: reach the target with the given numbers and + − × ÷.
 * Every puzzle is made from a seed and then SOLVED by the solver below before it is shown; a puzzle the solver cannot
 * reach exactly is thrown away (ArcadeRegistryTest proves 200 seeds a level).
 *
 * What honestly changes with the level (also said on the page):
 *   সহজ    four numbers from 1 to 9, only + − ×, a target from 10 to 60, two steps at least
 *   মাঝারি  five numbers (four from 1 to 10 and one of 25 or 50), + − × ÷, a target from 50 to 300, three steps at least
 *   কঠিন   six numbers (two of 25, 50, 75, 100 and four from 1 to 10), + − × ÷, a target from 101 to 999, three steps at least
 * No step may give zero, a negative number or a fraction, at any level.
 */
final class TargetNumber
{
    /** PLAN 3: the stages of the পথ, per level. */
    public const STAGES = 60;

    public const LEVELS = [
        'sohoj' => ['small' => 4, 'smallMax' => 9, 'large' => [], 'nLarge' => 0, 'ops' => ['+', '-', '*'], 'min' => 10, 'max' => 60, 'steps' => [2, 3], 'need' => 2],
        'majhari' => ['small' => 4, 'smallMax' => 10, 'large' => [25, 50], 'nLarge' => 1, 'ops' => ['+', '-', '*', '/'], 'min' => 50, 'max' => 300, 'steps' => [3, 4], 'need' => 3],
        'kothin' => ['small' => 4, 'smallMax' => 10, 'large' => [25, 50, 75, 100], 'nLarge' => 2, 'ops' => ['+', '-', '*', '/'], 'min' => 101, 'max' => 999, 'steps' => [4, 5], 'need' => 3],
    ];

    /** @return array{0: array{numbers: list<int>, target: int, ops: list<string>, steps: int}, 1: string} the puzzle and its signature */
    public static function make(int $seed, string $level): array
    {
        $rule = self::LEVELS[$level];
        $r = new Rand($seed);
        for ($try = 0; $try < 400; $try++) {
            $numbers = [];
            foreach ($r->shuffle($rule['large']) as $i => $n) {
                if ($i < $rule['nLarge']) {
                    $numbers[] = $n;
                }
            }
            for ($i = 0; $i < $rule['small']; $i++) {
                $numbers[] = $r->between(1, $rule['smallMax']);
            }
            // walk some steps with the numbers to land on a target that can certainly be reached
            $pool = $numbers;
            $want = $r->between($rule['steps'][0], $rule['steps'][1]);
            $value = null;
            for ($s = 0; $s < $want && count($pool) >= 2; $s++) {
                $pool = $r->shuffle($pool);
                $a = max($pool[0], $pool[1]);
                $b = min($pool[0], $pool[1]);
                $ops = array_values(array_filter($rule['ops'], fn ($op) => self::apply($a, $b, $op) !== null && ! ($op === '*' && $b === 1) && ! ($op === '/' && $b === 1)));
                if (! $ops) {
                    continue;
                }
                $value = self::apply($a, $b, $r->pick($ops));
                $pool = array_merge([$value], array_slice($pool, 2));
            }
            if ($value === null || $value < $rule['min'] || $value > $rule['max'] || in_array($value, $numbers, true)) {
                continue;
            }
            $solution = self::solve($numbers, $value, $rule['ops']);
            // an honest puzzle needs real work: two steps at সহজ, three at মাঝারি and কঠিন, even by the shortest way
            if ($solution === null || count($solution) < $rule['need']) {
                continue;
            }
            sort($numbers);
            $numbers = $r->shuffle($numbers);
            $sorted = $numbers;
            sort($sorted);

            return [['numbers' => $numbers, 'target' => $value, 'ops' => $rule['ops'], 'steps' => count($solution)], implode(',', $sorted).'='.$value];
        }
        throw new \RuntimeException('লক্ষ্য সংখ্যা: no puzzle for seed '.$seed.' at '.$level);
    }

    /** a ≥ b. Null when the step is not allowed (zero, negative, a fraction). */
    public static function apply(int $a, int $b, string $op): ?int
    {
        return match ($op) {
            '+' => $a + $b,
            '-' => $a - $b > 0 ? $a - $b : null,
            '*' => $a * $b,
            '/' => $b > 0 && $a % $b === 0 ? intdiv($a, $b) : null,
            default => null,
        };
    }

    /**
     * The shortest way to the target, or null when there is none. @param list<int> $numbers
     *
     * @return list<array{0:int,1:string,2:int,3:int}>|null steps [a, op, b, result]
     */
    public static function solve(array $numbers, int $target, array $ops = ['+', '-', '*', '/']): ?array
    {
        for ($depth = 1; $depth < count($numbers); $depth++) {
            $found = self::search($numbers, $target, $ops, $depth, []);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private static function search(array $numbers, int $target, array $ops, int $left, array $path): ?array
    {
        $n = count($numbers);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = max($numbers[$i], $numbers[$j]);
                $b = min($numbers[$i], $numbers[$j]);
                $rest = $numbers;
                unset($rest[$i], $rest[$j]);
                foreach ($ops as $op) {
                    $v = self::apply($a, $b, $op);
                    if ($v === null) {
                        continue;
                    }
                    $step = [...$path, [$a, $op, $b, $v]];
                    if ($v === $target) {
                        return $step;
                    }
                    if ($left > 1 && ($found = self::search([...array_values($rest), $v], $target, $ops, $left - 1, $step)) !== null) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    /** Checks a player's-style list of steps against a puzzle (the tests use it on the solver's own answers). */
    public static function check(array $numbers, int $target, array $steps): bool
    {
        $have = array_values($numbers);
        $last = null;
        foreach ($steps as [$a, $op, $b, $v]) {
            foreach ([$a, $b] as $x) {
                $at = array_search($x, $have, true);
                if ($at === false) {
                    return false;
                }
                unset($have[$at]);
                $have = array_values($have);
            }
            if (self::apply(max($a, $b), min($a, $b), $op) !== $v) {
                return false;
            }
            $have[] = $last = $v;
        }

        return $last === $target;
    }
}
