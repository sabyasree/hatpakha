<?php

namespace App\Console\Commands;

use App\Support\Arcade;
use App\Support\ArcadeDeal;
use Illuminate\Console\Command;

/**
 * The খেলাঘর's release gate on one screen, for the lead: every new game with whether it is built and shown, the
 * play-tester's mark (Arcade::FUN, "ready only at 4 or more"), its levels and kind, the size of its script as the
 * browser gets it, and for a daily game dealt from a list how many days of content are left. Changes nothing.
 *
 *   php artisan hatpakha:arcade-status            every new game
 *   php artisan hatpakha:arcade-status --held     only what the gate keeps (or would keep) back, what the lead holds
 *                                                 back, and what changed since its mark (to be played again)
 *   php artisan hatpakha:arcade-status --json     the same as JSON
 */
class ArcadeStatus extends Command
{
    protected $signature = 'hatpakha:arcade-status {--held : Only the games under the play-test mark or without one} {--json : Print JSON}';

    protected $description = 'The arcade games one by one: ready, play-test mark, levels, kind, script size, days of content left';

    /**
     * 2026-12-25: what to say about the opening day (config arcade.opened), from which the welcome line, the "where"
     * line and the first-day badge count. A release with the default still in place is the mistake this warns of.
     *
     * @return list<string>
     */
    public static function openingNotes(): array
    {
        $opened = (string) config('arcade.opened');
        if ($opened === '') {
            return ['ARCADE_OPENED is empty: no welcome line, no "where are the older games?" line, no first-day badge.'];
        }
        if (Arcade::opened() === '') {
            return ['ARCADE_OPENED="'.$opened.'" is not a date (YYYY-MM-DD): the welcome line is off.'];
        }
        $notes = [];
        if (! config('arcade.opened_set')) {
            $notes[] = 'ARCADE_OPENED is not set: the opening day is the default '.$opened.'. Before the release, put the real day in ENV_FILE (ARCADE_OPENED=YYYY-MM-DD); '
                .'the welcome line (14 days), the "where" line (30 days) and the first-day badge count from it.';
        }
        $today = now('Asia/Kolkata')->toDateString();
        $notes[] = $today < $opened ? 'The opening day '.$opened.' is still ahead: the welcome line shows from that day.'
            : (Arcade::welcoming() ? 'Opening day '.$opened.': the welcome line is showing (until '.\Illuminate\Support\Carbon::parse($opened)->addDays(Arcade::WELCOME_DAYS - 1)->toDateString().').'
                : 'Opening day '.$opened.': the welcome line\'s '.Arcade::WELCOME_DAYS.' days are over.');

        return $notes;
    }

    public function handle(): int
    {
        $rows = self::rows();
        if ($this->option('held')) {
            // under the mark or unmarked, held back by the lead (no 'ready'), or changed since its mark and to be played again
            $rows = array_values(array_filter($rows, fn ($r) => ($r['built'] && ($r['fun'] === null || $r['fun'] < Arcade::FUN_MIN)) || $r['held'] || $r['replay']));
        }
        if ($this->option('json')) {
            $this->line(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }
        $this->table(['game', 'shelf', 'kind', 'levels', 'built', 'shown', 'fun', 'gate', 'script gz', 'days left'], array_map(fn ($r) => [
            $r['slug'], $r['group'], $r['kind'], $r['levels'], $r['built'] ? 'yes' : ($r['held'] ? 'held back' : '-'), $r['ready'] ? 'yes' : '-', $r['fun'] ?? '?', $r['gate'].($r['replay'] ? ' · play again' : ''),
            $r['kb'] === null ? '-' : number_format($r['kb'], 2).' KB', $r['days'] === null ? '-' : $r['days'],
        ], $rows));

        $all = self::rows();
        $built = array_filter($all, fn ($r) => $r['built']);
        $under = array_filter($built, fn ($r) => $r['fun'] !== null && $r['fun'] < Arcade::FUN_MIN);
        $unmarked = array_filter($built, fn ($r) => $r['fun'] === null);
        $gate = config('arcade.fun_gate');
        $this->line(sprintf('%d planned new games, %d built, %d shown now. Gate (ARCADE_FUN_GATE): %s.', count($all), count($built),
            count(array_filter($all, fn ($r) => $r['ready'])), $gate === 'strict' ? 'strict' : ($gate ? 'on' : 'off')));
        $this->line(sprintf('Marked %d or more: %d. Under %d (kept back when the gate is on): %d%s', Arcade::FUN_MIN,
            count($built) - count($under) - count($unmarked), Arcade::FUN_MIN, count($under), $under ? ': '.implode(', ', array_column($under, 'slug')).'.' : '.'));
        $this->line(sprintf('No mark yet (kept back only when the gate is strict): %d%s', count($unmarked), $unmarked ? ': '.implode(', ', array_column($unmarked, 'slug')).'.' : '.'));
        $held = array_filter($all, fn ($r) => $r['held']);
        $this->line(sprintf('Held back by the lead (no page whatever the gate says): %d%s', count($held), $held ? ': '.implode(', ', array_column($held, 'slug')).'.' : '.'));
        $replay = array_filter($all, fn ($r) => $r['replay']);
        $this->line(sprintf('Changed since their mark, to be played again by a tester: %d%s', count($replay), $replay ? ': '.implode(', ', array_column($replay, 'slug')).'.' : '.'));
        foreach (self::openingNotes() as $note) {
            $this->warn($note);
        }
        $low = array_filter($all, fn ($r) => $r['days'] !== null && $r['days'] < ArcadeDeal::WARN_DAYS);
        if ($low) {
            $this->warn('Under '.ArcadeDeal::WARN_DAYS.' days of content left: '.implode(', ', array_map(fn ($r) => $r['slug'].' ('.$r['days'].')', $low)).'.');
        }

        return self::SUCCESS;
    }

    /**
     * One row a new game. `gate`: ok | under | no mark; `kb`: the built script, gzipped (null before `npm run build`);
     * `days`: the fewest days of dealt content left over the game's levels (null: not a daily game dealt from a list).
     *
     * `held`: built once and kept back by the lead (a detail file without 'ready'); `replay`: changed since its mark.
     *
     * @return list<array{slug:string,group:string,kind:string,levels:string,built:bool,held:bool,replay:bool,ready:bool,fun:?int,gate:string,kb:?float,days:?int}>
     */
    public static function rows(): array
    {
        $manifest = is_file($file = public_path('build/manifest.json')) ? (array) json_decode((string) file_get_contents($file), true) : [];
        $rows = [];
        foreach (Arcade::all() as $slug => $g) {
            if ($g['classic']) {
                continue;
            }
            $built = (bool) ($g['built'] ?? $g['ready']);
            $levels = $built ? Arcade::levels($g) : [];
            $chunk = $manifest['resources/js/arcade/games/'.$slug.'.js']['file'] ?? null;
            $kb = $chunk && is_file(public_path('build/'.$chunk)) ? strlen((string) gzencode((string) file_get_contents(public_path('build/'.$chunk)), 9)) / 1024 : null;
            $days = null;
            if ($built && $g['kind'] === 'daily' && is_callable($g['pool'] ?? null)) {
                foreach ($levels as $level) {
                    $pool = rescue(fn () => ($g['pool'])($level), null, false);
                    if (is_numeric($pool)) {
                        $left = rescue(fn () => ArcadeDeal::daysLeft($slug, $level, (int) $pool, max(1, (int) ($g['per_day'] ?? 1))), null, false);
                        $days = $left === null ? $days : ($days === null ? $left : min($days, $left));
                    }
                }
            }
            $rows[] = ['slug' => $slug, 'group' => $g['group'], 'kind' => $g['kind'], 'levels' => implode(' ', array_map(fn ($l) => Arcade::LEVELS[$l][2] ?? '-', $levels)) ?: '-',
                'built' => $built, 'held' => (bool) ($g['held'] ?? false), 'replay' => in_array($slug, Arcade::REPLAY, true), 'ready' => (bool) $g['ready'], 'fun' => $g['fun'],
                'gate' => $g['fun'] === null ? 'no mark' : ($g['fun'] >= Arcade::FUN_MIN ? 'ok' : 'under'), 'kb' => $kb, 'days' => $days];
        }

        return $rows;
    }
}
