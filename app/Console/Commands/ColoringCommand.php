<?php

namespace App\Console\Commands;

use App\Ai\ColoringArtist;
use App\Models\ColoringPage;
use App\Support\ColoringPages;
use Illuminate\Console\Command;

/**
 * The illustrated coloring pages (/coloring-pages/). `load` matches the rows to the plan and to our line art in
 * resources/coloring/art (publishing each valid picture); `status` shows the counts. `draw` is the image-model path:
 * paid, proposals only (a person approves each in /desk, D42), and switched off unless COLORING_AI_DRAW is on.
 */
class ColoringCommand extends Command
{
    protected $signature = 'hatpakha:coloring {action : load, draw or status}
        {--limit=20 : draw: how many pictures at most}
        {--category= : draw: only this category (its address, e.g. animals)}
        {--dry : draw: say how many and what it would cost, and do nothing}
        {--yes : draw: do not ask before spending}';

    protected $description = 'Coloring pages: load the plan and our line art, show the counts, or (when switched on) draw with the image model';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'load' => $this->load(),
            'draw' => $this->draw(),
            'status' => $this->status(),
            default => $this->bad(),
        };
    }

    private function bad(): int
    {
        $this->error('Use: hatpakha:coloring load | draw | status');

        return self::INVALID;
    }

    /** The plan and the art folder → the rows (ColoringPages::sync). Safe to run again; it also runs with the seeder on every deploy. */
    private function load(): int
    {
        $r = ColoringPages::sync();
        $this->info(sprintf('Coloring pages: %d new planned rows; %d picture(s) newly published from resources/coloring/art; %d taken off (file gone or not valid).', $r['added'], $r['published'], $r['unpublished']));
        foreach ($r['invalid'] as $slug => $errors) {
            $this->warn("  not served, {$slug}.svg: ".implode('; ', $errors));
        }
        foreach ($r['unplanned'] as $slug) {
            $this->warn("  not served, {$slug}.svg: no page with this address in the plan");
        }
        $listed = ColoringPages::listed();
        $this->line('Published: '.ColoringPage::approved()->count().' pictures; '.count($listed).' categories listed on the site ('.ColoringPages::MIN.'+ pictures each).');

        return self::SUCCESS;
    }

    /** Only the plan's rows, without looking at the art folder. @return array{0:int,1:int} [added, already there] */
    public static function loadPlan(): array
    {
        $have = ColoringPage::pluck('slug')->flip();
        $new = 0;
        foreach (ColoringPages::plan() as $row) {
            if (! isset($have[$row['slug']])) {
                ColoringPage::create($row + ['status' => 'planned']);
                $new++;
            }
        }

        return [$new, count(ColoringPages::plan()) - $new];
    }

    private function draw(): int
    {
        $category = $this->option('category');
        if ($category && ! isset(ColoringPages::categories()[$category])) {
            $this->error("No such category: {$category}. Categories: ".implode(', ', array_keys(ColoringPages::categories())));

            return self::INVALID;
        }
        $limit = max(1, min(300, (int) $this->option('limit')));
        // the drawing order (ColoringPages::DRAW_FIRST), whole categories one after another
        $rows = ColoringPages::nextToDraw($limit, $category ?: null);
        $cost = $rows->count() * ColoringArtist::price();
        $this->info(sprintf('Coloring pages: %d planned picture(s) to draw%s. Estimated cost: $%.2f (%s, $%.3f a picture).',
            $rows->count(), $category ? " in {$category}" : '', $cost, ColoringArtist::size(), ColoringArtist::price()));
        if ($this->option('dry') || $rows->isEmpty()) {
            $this->option('dry') ? $this->line('Dry run: nothing was drawn and nothing was spent.') : null;

            return self::SUCCESS;
        }
        if ($why = ColoringArtist::blocked()) {
            $this->warn("Not drawn: {$why}.");

            return self::SUCCESS;
        }
        if (! $this->option('yes') && ! $this->confirm(sprintf('Draw %d picture(s) for about $%.2f?', $rows->count(), $cost))) {
            $this->line('Nothing was drawn.');

            return self::SUCCESS;
        }
        $drawn = $rejected = $failed = 0;
        foreach ($rows as $row) {
            $why = ColoringArtist::draw($row);
            if ($why !== null && ColoringArtist::blocked()) {   // paused or switched off in between: stop spending
                $this->warn("Stopped: {$why}.");
                break;
            }
            $why !== null ? $failed++ : ($row->status === 'rejected' ? $rejected++ : $drawn++);
            $this->line(sprintf('  %-44s %s', $row->slug, $why !== null ? 'failed: '.$why : ($row->status === 'rejected' ? 'turned down by the check ('.$row->note.')' : 'drawn')));
        }
        $this->info("Drawn: {$drawn}. Turned down by the automatic check: {$rejected}. Failed: {$failed}. Nothing is public until approved in /desk → রং করার ছবি.");

        return self::SUCCESS;
    }

    private function status(): int
    {
        $by = ColoringPage::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $this->table(['planned', 'drawn (waiting)', 'approved (public)', 'rejected', 'on the draw list', 'spent'], [[
            (int) ($by['planned'] ?? 0), (int) ($by['drawn'] ?? 0), (int) ($by['approved'] ?? 0), (int) ($by['rejected'] ?? 0),
            ColoringPage::whereNotNull('queued_at')->count(), sprintf('$%.2f', (float) ColoringPage::sum('cost_usd')),
        ]]);
        $listed = ColoringPages::listed();
        $this->line('Categories listed on the site ('.ColoringPages::MIN.'+ approved pictures): '.(count($listed) ? implode(', ', array_map(fn ($s, $n) => "{$s} ({$n})", array_keys($listed), $listed)) : 'none yet'));
        $thin = array_diff_key(ColoringPages::counts(), $listed);
        if ($thin) {
            $this->line('Not listed yet (fewer than '.ColoringPages::MIN.'): '.implode(', ', array_map(fn ($s, $n) => "{$s} ({$n})", array_keys($thin), $thin)));
        }
        if ($why = ColoringArtist::blocked()) {
            $this->warn("Drawing is not possible right now: {$why}.");
        }

        return self::SUCCESS;
    }
}
