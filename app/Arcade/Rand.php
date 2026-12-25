<?php

namespace App\Arcade;

/** D494: a small seeded chance for the server-made puzzles: the same seed gives the same puzzle on every PHP. */
final class Rand
{
    private int $a;

    public function __construct(int $seed)
    {
        $this->a = $seed & 0x7FFFFFFF ?: 1;
    }

    /** 0 … n-1 */
    public function int(int $n): int
    {
        $this->a = ($this->a * 48271) % 2147483647;   // Park–Miller

        return $n > 0 ? $this->a % $n : 0;
    }

    public function between(int $from, int $to): int
    {
        return $from + $this->int($to - $from + 1);
    }

    public function pick(array $list): mixed
    {
        return $list[$this->int(count($list))];
    }

    public function shuffle(array $list): array
    {
        $list = array_values($list);
        for ($i = count($list) - 1; $i > 0; $i--) {
            $j = $this->int($i + 1);
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        }

        return $list;
    }
}
