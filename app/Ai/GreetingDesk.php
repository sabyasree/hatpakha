<?php

namespace App\Ai;

use App\Models\AuditLog;
use App\Models\GreetingSet;
use App\Models\Setting;
use App\Support\GreetingPlan;
use App\Support\JanunPlan;
use Carbon\CarbonImmutable;

/**
 * D315 (owner: festival greetings, automatic once checked): one set a day at most. Claude writes our own short wishes
 * for four kinds of readers and, if it is sure of one, a poet's line (only poets out of copyright, JanunPlan::POETS).
 * The check, before anything is shown:
 *   - every line in Bengali script, a sensible length, no links, no repeats;
 *   - a second reading by the proofreader drops lines with a spelling mistake, a wrong custom, anything unkind or any
 *     well-known line copied from elsewhere;
 *   - the poet's line is kept only when the server opens two independent pages that give it letter for letter.
 * A set with fewer than GreetingPlan::MIN_LINES lines left is held for the desk, never shown.
 */
final class GreetingDesk
{
    /** New sets written a day (owner, D320: as many occasions as possible). */
    public const PER_DAY = 2;

    public static function run(CarbonImmutable $now): bool
    {
        foreach (array_keys(GreetingPlan::OCCASIONS) as $slug) {
            GreetingSet::firstOrCreate(['slug' => $slug]);
        }
        if ($s = GreetingSet::where('status', 'drafted')->orderBy('id')->first()) {
            self::check($s);

            return true;
        }
        $done = (int) Setting::get('greeting.count.'.$now->toDateString(), 0);
        if ($done >= self::PER_DAY) {
            return self::grow($now);
        }
        $order = array_flip(GreetingPlan::order($now));
        $next = GreetingSet::where('status', 'planned')->where('tries', '<', 3)->get()->sortBy(fn ($s) => $order[$s->slug] ?? 99)->first();
        if (! $next) {
            return self::grow($now);
        }
        Setting::put('greeting.count.'.$now->toDateString(), $done + 1);
        self::draft($next);

        return true;
    }

    public static function draft(GreetingSet $s): bool
    {
        [$bn, $en, , , $brief] = GreetingPlan::OCCASIONS[$s->slug];
        $str = ['type' => 'string'];
        $line = ['type' => 'object', 'additionalProperties' => false, 'required' => ['bn', 'en'], 'properties' => ['bn' => $str, 'en' => $str]];
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['intro', 'description', 'groups', 'poet', 'faq'], 'properties' => [
            'intro' => $str, 'description' => $str,
            'groups' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['key', 'lines'],
                'properties' => ['key' => ['type' => 'string', 'enum' => array_keys(GreetingPlan::GROUPS)], 'lines' => ['type' => 'array', 'items' => $line]]]],
            'poet' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['text', 'poet', 'work'], 'properties' => ['text' => $str, 'poet' => $str, 'work' => $str]],
            'faq' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['q', 'a'], 'properties' => ['q' => $str, 'a' => $str]]],
        ]];
        $system = 'You write festival and occasion greetings for the "জেনে রাখুন" section of হাতপাখা (Hatpakha), a Bengali literary web magazine read in West Bengal, Bangladesh and by Bengalis abroad, mostly on phones. '
            .'Every greeting is our own, newly written, in warm, simple প্রমিত বাংলা (Bangla Academy spelling); never copy a greeting, quotation or verse from a website, card or book. '
            .'groups: for each key (chhoto = one short line for a picture or a status, up to 90 characters; poribar = family and elders; bondhu = friends, light and playful allowed; office = colleagues, clients, polite) write 6 to 8 greetings of one to three sentences. '
            .'For the key boro write 4 or 5 longer messages of three to five sentences each ('.GreetingPlan::LONG_MIN.' to 500 characters), like a short letter to someone dear: one small, true-to-life picture of the occasion, then the wish; no filler, no line that could fit any occasion. '
            .'en = a plain English rendering of the same greeting, for families abroad. No emoji, no hashtags, no links, no names of real people, no claims about dates. Respect every faith: nothing a believer would find careless. '
            .'poet = one to four lines from a poem or song by ONLY one of these poets ('.implode(', ', array_keys(JanunPlan::POETS)).'; never Kazi Nazrul Islam, Jibanananda Das or any later poet: their work is in copyright), from a work published in the poet\'s lifetime, that suit the occasion, exactly as in the standard edition; work = the poem or song\'s name. If you are not certain of every letter, give empty strings. '
            .'intro = two short paragraphs: what the occasion means and how Bengalis greet each other on it. description = 120-155 characters for Google, with the Bengali name and the word শুভেচ্ছা (or বার্তা / শ্রদ্ধা for a sad or solemn day). '
            .match (GreetingPlan::tone($s->slug)) {
                'condolence' => 'THIS IS NOT A HAPPY OCCASION: messages of condolence. Quiet, sincere and short; no word of celebration, no শুভেচ্ছা, no jokes even for friends; poet = empty. ',
                'tribute' => 'THIS IS A DAY OF REMEMBRANCE: শ্রদ্ধা, never শুভ or festive words; no jokes even for friends. ',
                'care' => 'Someone is unwell: gentle, hopeful and caring; no jokes about illness. ',
                default => '',
            }
            .'faq = 3 short questions people really ask about greeting on this occasion (e.g. what to write to an elder), with short answers.';
        [$d, $err] = Claude::json('janun', $system, '<occasion bn="'.e($bn).'" en="'.e($en).'">'.e($brief).'</occasion>', $schema, (string) config('ai.anthropic.review_model'), 16000);
        $s->tries++;
        if (! is_array($d)) {
            $s->save();
            AuditLog::record('greeting.draft_failed', null, ['slug' => $s->slug, 'error' => mb_substr((string) $err, 0, 200)]);

            return false;
        }
        $s->forceFill(['body' => $d, 'seo_description' => JanunPlan::clip((string) ($d['description'] ?? '')) ?: null, 'status' => 'drafted'])->save();

        return true;
    }

    /** D445: live sets that get new lines a day. */
    public const GROW_PER_DAY = 2;

    /** A set is not added to again for this many days. */
    public const GROW_REST_DAYS = 6;

    /**
     * D445 (owner, 2026-12-19: "is it increasing? … we need to increase continuously. Also we need some content a little
     * more. Not only one line"). A set was written once and stayed at about 25 lines. Now, each day, two live sets get
     * new lines: two for each group and three longer messages, written knowing what the page already has, and put
     * through the same check as the first ones (form, no repeat, the proofreader). The occasions coming in the next 45
     * days come first, then the set that has waited longest. A set stops at GreetingPlan::MAX_LINES.
     */
    public static function grow(CarbonImmutable $now): bool
    {
        $key = 'greeting.grow.'.$now->toDateString();
        $done = (int) Setting::get($key, 0);
        if ($done >= self::GROW_PER_DAY) {
            return false;
        }
        $soon = $now->addDays(45)->timestamp;
        $s = GreetingSet::where('status', 'live')->get()->filter->isLive()
            ->filter(fn (GreetingSet $s) => count($s->lines()) < GreetingPlan::MAX_LINES
                && self::lastTouched($s)->lte($now->subDays(self::GROW_REST_DAYS)))   // a set just written or just added to rests
            ->sortBy(fn (GreetingSet $s) => [GreetingPlan::next($s->slug, $now)->timestamp <= $soon ? 0 : 1, self::lastTouched($s)->timestamp, $s->id])->first();
        if (! $s) {
            return false;
        }
        Setting::put($key, $done + 1);
        $added = self::addTo($s);
        $check = (array) $s->check;
        $check['grown_at'] = $now->toIso8601String();   // also when nothing was kept: the set waits its turn again
        $check['lines'] = count($s->lines());
        $s->forceFill(['check' => $check] + ($added ? ['checked_at' => now()] : []))->save();
        AuditLog::record('greeting.grown', null, ['slug' => $s->slug, 'added' => $added, 'lines' => $check['lines']]);
        if ($added) {
            \App\Support\IndexNow::ping([$s->url()]);
        }

        return true;
    }

    private static function lastTouched(GreetingSet $s): CarbonImmutable
    {
        return filled($s->check['grown_at'] ?? null) ? CarbonImmutable::parse($s->check['grown_at']) : CarbonImmutable::parse($s->published_at ?? '2026-01-01');
    }

    /** New lines for a live set; returns how many were kept. Nothing already on the page is changed or removed. */
    public static function addTo(GreetingSet $s): int
    {
        [$bn, $en, , , $brief] = GreetingPlan::OCCASIONS[$s->slug];
        $body = (array) $s->body;
        $have = collect((array) ($body['groups'] ?? []))->keyBy('key')->map(fn ($g) => array_values((array) ($g['lines'] ?? [])))->all();
        $str = ['type' => 'string'];
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['groups'], 'properties' => ['groups' => ['type' => 'array', 'items' => ['type' => 'object',
            'additionalProperties' => false, 'required' => ['key', 'lines'], 'properties' => ['key' => ['type' => 'string', 'enum' => array_keys(GreetingPlan::GROUPS)],
                'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['bn', 'en'], 'properties' => ['bn' => $str, 'en' => $str]]]]]]]];
        $system = 'You add new greetings to a page of the "জেনে রাখুন" section of হাতপাখা (Hatpakha), a Bengali literary web magazine read in West Bengal, Bangladesh and by Bengalis abroad. '
            .'Every greeting is our own, newly written, in warm, simple প্রমিত বাংলা (Bangla Academy spelling); never copy a greeting, quotation or verse from anywhere. '
            .'You are given the greetings the page already has. Write NEW ones that say something different: another picture, another relation (a grandparent, a teacher, a neighbour, someone far away, a child), another mood. Do not reword an old one. '
            .'For each of the keys chhoto (one short line for a picture or a status, up to 90 characters), poribar (family and elders), bondhu (friends; light and playful allowed), office (colleagues, clients; polite) write 2 greetings of one to three sentences. '
            .'For the key boro write 3 longer messages of three to five sentences each ('.GreetingPlan::LONG_MIN.' to 500 characters), like a short letter to someone dear: one small, true-to-life picture of the occasion, then the wish; no filler, no line that could fit any occasion. '
            .'en = a plain English rendering of the same greeting. No emoji, no hashtags, no links, no names of real people, no claims about dates. Respect every faith: nothing a believer would find careless. '
            .match (GreetingPlan::tone($s->slug)) {
                'condolence' => 'THIS IS NOT A HAPPY OCCASION: messages of condolence. Quiet, sincere; no word of celebration, no শুভেচ্ছা, no jokes even for friends.',
                'tribute' => 'THIS IS A DAY OF REMEMBRANCE: শ্রদ্ধা, never শুভ or festive words; no jokes even for friends.',
                'care' => 'Someone is unwell: gentle, hopeful and caring; no jokes about illness.',
                default => '',
            };
        $old = collect($have)->map(fn ($ls, $k) => '<have key="'.e($k).'">'."\n".collect($ls)->map(fn ($l) => '- '.e((string) ($l['bn'] ?? '')))->implode("\n")."\n</have>")->implode("\n");
        [$d] = Claude::json('janun', $system, '<occasion bn="'.e($bn).'" en="'.e($en).'">'.e($brief).'</occasion>'."\n".$old, $schema, (string) config('ai.anthropic.review_model'), 8000);
        if (! is_array($d)) {
            return 0;
        }
        $seen = collect($s->lines())->mapWithKeys(fn ($l) => [JanunDesk::letters((string) ($l['bn'] ?? '')) => true])->all();
        $new = [];
        foreach ((array) ($d['groups'] ?? []) as $g) {
            $k = (string) ($g['key'] ?? '');
            if (! isset(GreetingPlan::GROUPS[$k])) {
                continue;
            }
            foreach ((array) ($g['lines'] ?? []) as $l) {
                $line = trim((string) ($l['bn'] ?? ''));
                $sig = JanunDesk::letters($line);
                if (self::fine($line, $k) && ! isset($seen[$sig])) {
                    $seen[$sig] = true;
                    $new[] = [$k, ['bn' => $line, 'en' => trim((string) ($l['en'] ?? ''))]];
                }
            }
        }
        $bad = self::proofread($s, array_map(fn ($r) => $r[1]['bn'], $new));
        if ($bad === null) {
            return 0;   // the proofreader did not answer: nothing unread goes on the page
        }
        $room = GreetingPlan::MAX_LINES - count($s->lines());
        $added = 0;
        foreach ($new as $i => [$k, $l]) {
            if (! isset($bad[$i]) && $added < $room) {
                $have[$k][] = $l;
                $added++;
            }
        }
        if ($added) {
            $body['groups'] = collect(GreetingPlan::GROUPS)->keys()->filter(fn ($k) => ! empty($have[$k]))->map(fn ($k) => ['key' => $k, 'lines' => array_values($have[$k])])->values()->all();
            $s->forceFill(['body' => $body])->save();
        }

        return $added;
    }

    /** The rules a line must pass before the proofreader even sees it. */
    public static function fine(string $bn, string $group): bool
    {
        $bn = trim($bn);
        $len = mb_strlen($bn);
        $letters = mb_strlen(JanunDesk::letters($bn));
        $visible = mb_strlen(preg_replace('/[\s\p{P}।]+/u', '', $bn));

        [$min, $max] = match ($group) {
            'chhoto' => [8, GreetingPlan::CARD_MAX],
            'boro' => [GreetingPlan::LONG_MIN, GreetingPlan::LONG_MAX],
            default => [20, 420],
        };

        return $len >= $min && $len <= $max
            && $visible > 0 && $letters / $visible >= 0.9
            && ! preg_match('~https?://|www\.|#|@|[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}]~u', $bn);
    }

    public static function check(GreetingSet $s): void
    {
        $body = (array) $s->body;
        $removed = [];
        $seen = [];
        $groups = [];
        foreach ((array) ($body['groups'] ?? []) as $g) {
            $key = (string) ($g['key'] ?? '');
            if (! isset(GreetingPlan::GROUPS[$key])) {
                continue;
            }
            foreach ((array) ($g['lines'] ?? []) as $l) {
                $bn = trim((string) ($l['bn'] ?? ''));
                $sig = JanunDesk::letters($bn);
                if (! self::fine($bn, $key) || isset($seen[$sig])) {
                    $removed[] = ['bn' => mb_substr($bn, 0, 120), 'why' => isset($seen[$sig]) ? 'repeat' : 'form'];

                    continue;
                }
                $seen[$sig] = true;
                $groups[$key][] = ['bn' => $bn, 'en' => trim((string) ($l['en'] ?? ''))];
            }
        }
        $flat = collect($groups)->flatMap(fn ($ls, $k) => collect($ls)->map(fn ($l, $i) => [$k, $i, $l['bn']]))->values();
        $bad = self::proofread($s, $flat->map(fn ($r) => $r[2])->all());
        if ($bad === null) {
            return;   // the proofreader did not answer: next run
        }
        foreach ($bad as $i => $why) {
            if ($r = $flat[$i] ?? null) {
                $removed[] = ['bn' => mb_substr($r[2], 0, 120), 'why' => mb_substr($why, 0, 160)];
                unset($groups[$r[0]][$r[1]]);
            }
        }
        $groups = collect(GreetingPlan::GROUPS)->keys()->filter(fn ($k) => ! empty($groups[$k]))
            ->map(fn ($k) => ['key' => $k, 'lines' => array_values($groups[$k])])->values()->all();
        $body['groups'] = $groups;
        $poet = self::checkPoet((array) ($body['poet'] ?? []));
        if ($poet === false) {
            return;   // the search did not work: next run
        }
        $body['poet'] = $poet;
        $count = collect($groups)->sum(fn ($g) => count($g['lines']));
        $live = $count >= GreetingPlan::MIN_LINES && count($groups) >= 3 && filled($body['intro'] ?? '');
        $s->forceFill(['body' => $body, 'check' => ['removed' => array_slice($removed, 0, 40), 'lines' => $count, 'poet' => $poet ? 'matched' : 'none', 'at' => now()->toIso8601String()],
            'status' => $live ? 'live' : 'held', 'checked_at' => now(), 'published_at' => $live ? now() : null])->save();
        AuditLog::record($live ? 'greeting.live' : 'greeting.held', null, ['slug' => $s->slug, 'lines' => $count]);
        if ($live) {
            \App\Support\IndexNow::ping([$s->url(), \App\Support\Url::to('/janun/greetings')]);
        }
    }

    /** @return array<int, string>|null line number => why it was dropped; null when the proofreader could not be asked */
    private static function proofread(GreetingSet $s, array $lines): ?array
    {
        if ($lines === []) {
            return [];
        }
        $str = ['type' => 'string'];
        [$d] = Claude::json('janun',
            'You are the proofreader of হাতপাখা, a Bengali literary magazine. You get greetings written for '.GreetingPlan::OCCASIONS[$s->slug][1].'. '
            .'List ONLY the numbers of greetings that must not be published: a spelling or grammar mistake by Bangla Academy rules, a wrong or doubtful custom, anything careless about any faith, unkind, crude or sad on a happy day, '.(GreetingPlan::tone($s->slug) === 'happy' ? '' : 'or (THIS IS A '.strtoupper(GreetingPlan::tone($s->slug)).' OCCASION, NOT A HAPPY ONE) anything cheerful, festive or joking, ')
            .'a claim about a date, or a well-known greeting, quotation or verse copied from elsewhere (we print only our own). Keep good ones; do not rewrite anything.',
            collect($lines)->map(fn ($l, $i) => '<g n="'.$i.'">'.e($l).'</g>')->implode("\n"),
            ['type' => 'object', 'additionalProperties' => false, 'required' => ['drop'], 'properties' => ['drop' => ['type' => 'array', 'items' => ['type' => 'object',
                'additionalProperties' => false, 'required' => ['n', 'why'], 'properties' => ['n' => ['type' => 'integer'], 'why' => $str]]]]],
            (string) config('ai.anthropic.review_model'), 6000);
        if (! is_array($d)) {
            return null;
        }

        return collect((array) ($d['drop'] ?? []))->mapWithKeys(fn ($x) => [(int) ($x['n'] ?? -1) => (string) ($x['why'] ?? '')])->all();
    }

    /** @return array|null|false the poet's line with the two pages that give it; null = none; false = ask again later */
    private static function checkPoet(array $p): array|null|false
    {
        $text = trim((string) ($p['text'] ?? ''));
        $poet = trim((string) ($p['poet'] ?? ''));
        if ($text === '' || ! isset(JanunPlan::POETS[$poet]) || mb_strlen(JanunDesk::letters($text)) < 12 || substr_count($text, "\n") > 4) {
            return null;
        }
        [$d] = Claude::search('factcheck',
            'Find these lines by this Bengali poet on independent, reliable web pages (e.g. Wikisource, Rabindra Rachanabali, publishers, well-known literature sites; not hatpakha.com; not forums, quote-card or video pages). '
            .'Answer ONLY with JSON: {"pages":[{"url":"https://..."}]}',
            '<lines poet="'.e($poet).'" work="'.e((string) ($p['work'] ?? '')).'">'.e($text).'</lines>', 4, lookup: true);
        if (! Claude::$fake && (Claude::$lastSearch['ok'] ?? 0) === 0) {
            return false;
        }
        $want = JanunDesk::letters($text);
        $found = [];
        foreach (collect((array) ($d['pages'] ?? []))->pluck('url')->filter()->unique()->take(6) as $url) {
            $host = preg_replace('/^www\./', '', strtolower((string) parse_url((string) $url, PHP_URL_HOST)));
            if ($host === '' || str_contains($host, 'hatpakha') || isset($found[$host])) {
                continue;
            }
            $page = JanunDesk::fetchText((string) $url);
            // the lines AND the poet's name on the same page: a line in copyright passed off as Tagore's must not pass
            if ($page !== null && str_contains(JanunDesk::letters($page), $want) && str_contains(JanunDesk::letters($page), JanunDesk::letters($poet))) {
                $found[$host] = (string) $url;
            }
            if (count($found) >= 2) {
                break;
            }
        }

        return count($found) >= 2 ? ['text' => $text, 'poet' => $poet, 'work' => mb_substr(trim((string) ($p['work'] ?? '')), 0, 120), 'urls' => array_values($found)] : null;
    }
}
