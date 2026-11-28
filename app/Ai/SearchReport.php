<?php

namespace App\Ai;

use App\Models\EditorTask;
use App\Models\Post;
use App\Support\GoogleData;
use App\Support\Slug;

/**
 * The weekly search report (D333; owner: "whatever people search on Google, Hatpakha should show" → "yes, turn on the
 * weekly search report"). Every Monday the SEO expert reads 28 days of Search Console and puts one report on
 * আজকের কাজ:
 *  - clicks and showings this week against the week before;
 *  - the searches that bring readers;
 *  - "almost there": searches where a page shows on Google's page 2 or 3 (position 8–30);
 *  - "seen but not opened": a first-page place but hardly anyone clicks;
 *  - searches with no fitting page (position beyond 30): ideas for new pages.
 * For pieces in the second and third groups the SEO expert drafts a new Google title and description that use the
 * searched words where the piece truly fits them. They wait as proposals on the piece (never applied by themselves);
 * the owner accepts each with one click. Site pages (games, sections) are only listed: their titles live in the code.
 * Nothing runs until Search Console is connected (docs/GOOGLE.md).
 */
final class SearchReport
{
    /** At most this many pieces get a drafted title a week (cost). */
    public const DRAFTS = 5;

    /** @return EditorTask|null the report, or null when Search Console is not connected or gave nothing */
    public static function weekly(): ?EditorTask
    {
        if (! GoogleData::configured() || blank(config('services.google.search_console_site'))) {
            return null;
        }
        [$rows, $err] = GoogleData::search(['query', 'page'], 1000, 28);
        if ($err || ! $rows) {
            return null;
        }
        [$days] = GoogleData::search('date', 20, 14);
        $report = self::analyse($rows, $days);

        // pieces with a place to win: a new Google title and description from the words people typed
        $drafted = [];
        foreach (array_merge($report['near'], $report['unclicked']) as $row) {
            if (count($drafted) >= self::DRAFTS) {
                break;
            }
            $post = self::post($row['page']);
            if (! $post || $post->seo_proposal || isset($drafted[$post->id])) {
                continue;
            }
            $queries = array_values(array_unique(array_column(array_filter($rows, fn ($r) => $r['page'] === $row['page']), 'query')));
            if (rescue(fn () => SeoExpert::run($post, proposeOnly: true, queries: $queries), 'failed', false) === null) {
                $drafted[$post->id] = ['post' => $post->id, 'title' => $post->title, 'query' => $row['query']];
            }
        }
        $report['drafted'] = array_values($drafted);

        EditorTask::where('type', 'search_report')->where('status', 'open')->get()->each->close('replaced');

        return EditorTask::propose('search_report', __('গুগলে খোঁজ: সাপ্তাহিক হিসাব'), $report);
    }

    /**
     * Sorts the rows into the report's groups (no AI, no network: tested on its own).
     *
     * @param  list<array{query: string, page: string, clicks: int, impressions: int, ctr: float, position: float}>  $rows
     * @param  list<array{date: string, clicks: int, impressions: int}>  $days
     */
    public static function analyse(array $rows, array $days = []): array
    {
        usort($days, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $last = array_slice($days, -7);
        $before = array_slice($days, -14, max(0, count($days) - 7));
        $sum = fn ($list, $k) => array_sum(array_column($list, $k));

        // one line per search: its best page
        $byQuery = [];
        foreach ($rows as $r) {
            $q = $r['query'];
            if (! isset($byQuery[$q])) {
                $byQuery[$q] = $r;
            } else {
                $byQuery[$q]['clicks'] += $r['clicks'];
                $byQuery[$q]['impressions'] += $r['impressions'];
                if ($r['position'] < $byQuery[$q]['position']) {
                    [$byQuery[$q]['page'], $byQuery[$q]['position']] = [$r['page'], $r['position']];
                }
            }
        }
        $all = array_values($byQuery);
        $by = fn (string $k) => function ($a, $b) use ($k) { return $b[$k] <=> $a[$k]; };
        $pick = fn (callable $keep, string $sort, int $n) => array_slice((function () use ($all, $keep, $sort, $by) {
            $l = array_values(array_filter($all, $keep));
            usort($l, $by($sort));

            return $l;
        })(), 0, $n);
        $short = fn (array $l) => array_map(fn ($r) => ['query' => $r['query'], 'page' => $r['page'], 'clicks' => $r['clicks'],
            'impressions' => $r['impressions'], 'position' => $r['position']], $l);

        return [
            'week' => ['clicks' => $sum($last, 'clicks'), 'impressions' => $sum($last, 'impressions'),
                'clicks_before' => $sum($before, 'clicks'), 'impressions_before' => $sum($before, 'impressions')],
            'top' => $short($pick(fn ($r) => $r['clicks'] > 0, 'clicks', 10)),
            'near' => $short($pick(fn ($r) => $r['position'] >= 8 && $r['position'] <= 30 && $r['impressions'] >= 10, 'impressions', 12)),
            'unclicked' => $short($pick(fn ($r) => $r['position'] < 8 && $r['impressions'] >= 30 && ($r['clicks'] / max(1, $r['impressions'])) < 0.02, 'impressions', 8)),
            'missing' => $short($pick(fn ($r) => $r['position'] > 30 && $r['impressions'] >= 5, 'impressions', 12)),
        ];
    }

    /** The published piece at a page address, if the page is a piece. */
    public static function post(string $url): ?Post
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '' || str_contains($path, '/')) {
            return null;
        }

        return Post::published()->where('slug', Slug::normalize(rawurldecode($path)))->first();
    }
}
