<?php

namespace App\Support;

use App\Ai\SerialWriter;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Post;
use App\Models\Section;
use App\Models\Serial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D437 (owner, 2026-12-16: "give me 50 episodes serials, fully properly written… do that data migration and add into
 * live site", and asked how they should appear: "One episode a day"). Loads the ready-written serials kept in
 * database/serials/{key}/ (serial.json + episodes/01.md … 50.md) as desk serials under "হাতপাখা ডেস্ক": the serial is
 * running, daily, and its episodes are scheduled one a morning from the day after the load (India time), each serial
 * half an hour after the one before so five things do not go out in the same minute.
 *
 * Safe to run again (php artisan hatpakha:serials-load, and the migration that calls it):
 *   - a serial is known by its folder key (serials.shelf_key): never made twice;
 *   - an episode that exists (even one in the trash) is never written over, so what a person changed in /desk stays;
 *     only episodes that are missing are added; the serial's own name, plan and state are not touched again;
 *   - a folder that is incomplete or fails a check is skipped whole, with the reasons: never half-loaded.
 */
final class SerialShelf
{
    /** folder key => [genre, writer]. "serial_goyenda" is a marker only: it is not an AI writer, so no AI job picks the serial up. */
    public const KEYS = [
        'romance' => ['প্রেম', 'serial_romance'],
        'family' => ['সম্পর্ক', 'serial_family'],
        'horror' => ['অলৌকিক', 'serial_ghost'],
        'thriller' => ['রহস্য', 'serial_mystery'],
        'detective' => ['গোয়েন্দা', 'serial_goyenda'],
    ];

    public const EPISODES = 50;

    public const STAGGER_MINUTES = 30;

    /** The checks of a folder; a test may ask for a smaller serial. */
    public const RULES = ['episodes' => self::EPISODES, 'words' => [950, 1450], 'paragraphs' => 10];

    /**
     * @param  array{episodes?: int, words?: array{0: int, 1: int}, paragraphs?: int}  $rules
     * @return list<string> one line for each folder: what was done, or why it was skipped
     */
    public static function load(?string $base = null, bool $dry = false, array $rules = []): array
    {
        $base = rtrim($base ?? database_path('serials'), '/');
        $rules += self::RULES;
        $lines = [];
        $desk = Author::where('slug', 'hatpakha-desk')->first();
        $section = Section::where('slug', 'dharabahik')->first();
        if (! $desk || ! $section) {
            return ['Nothing loaded: the "hatpakha-desk" author or the "dharabahik" section is missing (run the seeders).'];
        }
        // Episode 1 tomorrow morning; today only when the load runs before 8am India time.
        $first = now('Asia/Kolkata')->hour < 8 ? now('Asia/Kolkata')->setTime(9, 0) : now('Asia/Kolkata')->addDay()->setTime(9, 0);
        $i = -1;
        foreach (self::KEYS as $key => [$genre, $writer]) {
            $i++;
            if (! is_dir($base.'/'.$key)) {
                $lines[] = "{$key}: no folder, skipped";

                continue;
            }
            [$data, $bad] = self::read($base.'/'.$key, $key, $rules);
            if ($bad) {
                $lines[] = "{$key}: SKIPPED, not loaded (".count($bad).' problem'.(count($bad) > 1 ? 's' : '').'): '.implode('; ', array_slice($bad, 0, 6)).(count($bad) > 6 ? '; …' : '');

                continue;
            }
            $serial = Serial::where('shelf_key', $key)->first();
            $have = $serial ? Post::withTrashed()->where('serial_id', $serial->id)->pluck('episode_no')->map(fn ($n) => (int) $n)->all() : [];
            $missing = array_values(array_diff(range(1, $rules['episodes']), $have));
            if ($serial && ! $missing) {
                $lines[] = "{$key}: already loaded (\"{$serial->title}\"), nothing changed";

                continue;
            }
            $start = $first->copy()->addMinutes($i * self::STAGGER_MINUTES);
            if ($dry) {
                $lines[] = "{$key}: would ".($serial ? 'add '.count($missing).' missing episode(s) to' : 'load').' "'.$data['title'].'", '.$rules['episodes'].' episodes'
                    .($serial ? '' : ', one a day from '.$start->format('Y-m-d H:i').' India time');

                continue;
            }
            $made = DB::transaction(function () use ($serial, $data, $key, $genre, $writer, $start, $missing, $desk, $section) {
                $serial ??= Serial::create([
                    'title' => mb_substr($data['title'], 0, 200), 'logline' => mb_substr($data['logline'], 0, 400), 'genre' => $genre, 'writer' => $writer,
                    'status' => 'active', 'day' => 6, 'cadence' => 'daily', 'shelf_key' => $key, 'slug' => Serial::uniqueSlug($data['title']), 'started_at' => $start->copy()->utc(),
                    'bible' => ['setting' => $data['setting'], 'characters' => $data['characters'], 'episodes' => $data['plan'], 'cover_prompt' => mb_substr($data['cover_prompt'], 0, 700)],
                ]);
                $owner = Handover::owner();
                // A serial loaded earlier keeps its own mornings: episode n is n-1 days after its first.
                $begin = ($serial->started_at ?? $start)->copy()->timezone('Asia/Kolkata');
                foreach ($missing as $n) {
                    $e = $data['episodes'][$n];
                    $at = $begin->copy()->addDays($n - 1);
                    $title = SerialWriter::fullTitle($serial, $n, $e['title']);
                    $post = new Post;
                    $post->forceFill([
                        'title' => $title, 'excerpt' => mb_substr($e['excerpt'], 0, 300), 'seo_description' => mb_substr($e['excerpt'], 0, 320), 'seo_done_at' => now(),
                        'body_html' => collect($e['paragraphs'])->map(fn ($p) => '<p>'.e($p).'</p>')->implode(''),   // the Post model sanitises on save
                        'section_id' => $section->id, 'serial_id' => $serial->id, 'episode_no' => $n,
                        'episode_summary' => mb_substr($e['summary'], 0, 2000), 'episode_teaser' => $e['teaser'] !== '' ? mb_substr($e['teaser'], 0, 300) : null,
                        'image_prompt' => $serial->paintsEpisode($n) && $e['image'] !== '' ? mb_substr($e['image'], 0, 700) : null,
                        'format' => 'prose', 'language' => 'bn', 'status' => 'scheduled', 'published_at' => $at->copy()->utc(),
                        'slug' => Review::uniqueSlug(Transliterate::slug($title) ?: 'dharabahik-'.$key.'-'.$n, 0),
                        'ai_drafted_at' => now(), 'reviewed_by' => $owner?->id, 'reviewed_at' => now(),
                    ])->save();
                    $post->authors()->sync([$desk->id => ['position' => 0]]);
                }
                AuditLog::record('serial.shelf_loaded', $serial, ['key' => $key, 'episodes' => count($missing), 'auto' => true]);

                return $serial;
            });
            $lines[] = "{$key}: ".($serial ? 'added '.count($missing).' missing episode(s) to' : 'loaded').' "'.$made->title.'" ('.count($missing).' episodes; episode 1 on '
                .$made->started_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d H:i').' India time, then one a day)';
        }

        return $lines;
    }

    /**
     * One folder, read and checked (the checks the writers' own validator makes).
     *
     * @return array{0: ?array, 1: list<string>} the serial, and what is wrong with it (empty: it may be loaded)
     */
    public static function read(string $dir, string $key, array $rules = []): array
    {
        $rules += self::RULES;
        $count = (int) $rules['episodes'];
        $bad = [];
        $s = is_file($dir.'/serial.json') ? json_decode((string) file_get_contents($dir.'/serial.json'), true) : null;
        if (! is_array($s)) {
            return [null, ['serial.json is missing or is not valid JSON']];
        }
        foreach (['key', 'title', 'logline', 'setting', 'characters', 'cover_prompt', 'episodes'] as $k) {
            if (empty($s[$k])) {
                $bad[] = "serial.json: missing {$k}";
            }
        }
        if (($s['key'] ?? $key) !== $key) {
            $bad[] = 'serial.json: key "'.$s['key'].'" is not the folder\'s name';
        }
        $plan = array_values(array_filter((array) ($s['episodes'] ?? []), 'is_array'));
        if (count($plan) !== $count) {
            $bad[] = 'serial.json: '.count($plan)." episodes in the plan, need {$count}";
        }
        $logline = self::line($s['logline'] ?? '');
        if (mb_strlen($logline) < 90 || mb_strlen($logline) > 160) {
            $bad[] = 'serial.json: logline length '.mb_strlen($logline);
        }
        $title = self::line($s['title'] ?? '');
        if (preg_match('/[<>]/u', $title.$logline)) {
            $bad[] = 'serial.json: markup in the title or logline';
        }
        $episodes = [];
        $seen = [];
        for ($i = 1; $i <= $count; $i++) {
            $no = sprintf('%02d', $i);
            $file = $dir.'/episodes/'.$no.'.md';
            if (! is_file($file)) {
                $bad[] = "{$no}: file missing";

                continue;
            }
            $t = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($file));
            if (! mb_check_encoding($t, 'UTF-8') || ! str_contains($t, "\n---\n")) {
                $bad[] = "{$no}: ".(mb_check_encoding($t, 'UTF-8') ? 'no --- line' : 'not UTF-8');

                continue;
            }
            [$head, $body] = explode("\n---\n", $t, 2);
            $h = [];
            foreach (explode("\n", trim($head)) as $line) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $h[trim($k, " \t\u{FEFF}")] = self::line($v);
                }
            }
            foreach (['title', 'excerpt', 'summary'] as $k) {
                if (($h[$k] ?? '') === '') {
                    $bad[] = "{$no}: missing {$k}";
                }
            }
            if ($i < $count && ($h['teaser'] ?? '') === '') {
                $bad[] = "{$no}: missing teaser";
            }
            if ($i % 5 === 1 && ($h['image'] ?? '') === '') {
                $bad[] = "{$no}: missing image prompt";
            }
            $excerpt = $h['excerpt'] ?? '';
            if (mb_strlen($excerpt) < 100 || mb_strlen($excerpt) > 160) {
                $bad[] = "{$no}: excerpt length ".mb_strlen($excerpt);
            }
            if ($excerpt !== '' && isset($seen[$excerpt])) {
                $bad[] = "{$no}: duplicate excerpt";
            }
            $seen[$excerpt] = true;
            if (preg_match('/পর্ব|[0-9০-৯]/u', $h['title'] ?? '')) {
                $bad[] = "{$no}: title has পর্ব or a number";
            }
            if (preg_match('/[<>]/u', ($h['title'] ?? '').($h['excerpt'] ?? '').($h['teaser'] ?? ''))) {
                $bad[] = "{$no}: markup in the header";
            }
            $paras = array_values(array_filter(array_map(fn ($p) => trim((string) preg_replace('/\s*\n\s*/u', ' ', $p)), preg_split('/\n\s*\n/u', trim($body)) ?: []), fn ($p) => $p !== ''));
            $words = count(preg_split('/\s+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY));
            if ($words < $rules['words'][0] || $words > $rules['words'][1]) {
                $bad[] = "{$no}: {$words} words";
            }
            if (count($paras) < $rules['paragraphs']) {
                $bad[] = "{$no}: only ".count($paras).' paragraphs';
            }
            if (preg_match('/[<>*#_]|ক্রমশ/u', $body)) {
                $bad[] = "{$no}: markup or ক্রমশ in the body";
            }
            $episodes[$i] = ['title' => $h['title'] ?? '', 'excerpt' => $excerpt, 'teaser' => $h['teaser'] ?? '', 'summary' => $h['summary'] ?? '', 'image' => $h['image'] ?? '', 'paragraphs' => $paras];
        }
        if ($bad) {
            return [null, $bad];
        }

        return [[
            'title' => $title, 'logline' => $logline, 'setting' => is_string($s['setting']) ? trim($s['setting']) : json_encode($s['setting'], JSON_UNESCAPED_UNICODE),
            'characters' => array_values(array_map(fn ($c) => ['name' => self::line($c['name'] ?? ''), 'role' => self::line($c['role'] ?? '')], array_filter((array) $s['characters'], 'is_array'))),
            'plan' => array_map(fn ($e) => ['title' => self::line($e['title'] ?? ''), 'beat' => self::line($e['beat'] ?? '')], $plan),
            'cover_prompt' => self::line($s['cover_prompt']), 'episodes' => $episodes,
        ], []];
    }

    private static function line(mixed $v): string
    {
        return is_string($v) ? trim((string) preg_replace('/\s+/u', ' ', $v)) : '';
    }
}
