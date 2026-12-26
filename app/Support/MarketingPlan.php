<?php

namespace App\Support;

use App\Models\Post;
use App\Models\ReaderPrompt;
use App\Models\SocialPost;
use Illuminate\Support\Carbon;

/**
 * The marketing head (D182, docs/MARKETING.md): plans each day, gives every post a format and a time, and sends it
 * out by itself (owner, 2026-11-13: "I want fully automatic"). One switch stops all of it: the automatic-posting
 * switch on the marketing page.
 *
 * A day on the page:
 *   09:05  the day's ধাঁধা as a card ("answer in the comments"; Wednesday: a word from the word game). Facebook.
 *          Next morning we comment the answer under it, and the new card names yesterday's answer.
 *   13:30  a reel: yesterday's riddle with a five-second countdown and the answer, or a line from a new piece
 *          appearing phrase by phrase. Facebook and Instagram.
 *   19:35  the piece of the day as a line card, or a poem as slides (the marketing expert's text). Both.
 *   পাঠকের কলম posts (Monday's theme, Sunday's picks) go out late morning as cards.
 *
 * Fixed wording here uses only real data (the riddle, the word's clue, the piece's own line): nothing is invented.
 * A post waits up to WAIT_HOURS for its picture; after that it goes as plain text with its link (a reel is dropped).
 */
final class MarketingPlan
{
    public const FB_CAP = 4;      // a day, whatever is planned (announcements included)

    /**
     * D405 (owner, 2026-12-11, after the Page's numbers: automatic posts were seen by about two people each, six a day):
     * by itself the Page gets one piece post and one other post (riddle, word, পাঠকের কলম, leaderboard, case cards) a day,
     * and no reels (Facebook showed them to almost nobody; Instagram keeps them). News (an issue, a poster, a contest,
     * a spotlight, a collection, the owner's own post) always goes. The owner can still post anything by hand.
     */
    public const FB_DAILY = ['pieces' => ['piece', 'archive'], 'other' => ['riddle', 'word', 'board', 'serial', 'kolom']];

    public const IG_CAP = 4;

    public const WAIT_HOURS = 3;

    public const WINDOW_HOURS = 18;

    public const QUIET_FROM = 2230;   // Kolkata clock: nothing goes out by itself from 22:30…

    public const QUIET_TO = 700;      // …to 07:00

    private const TZ = 'Asia/Kolkata';

    /** The evening before (and again in the morning, harmlessly): the fixed posts of one day. Returns how many were made. */
    public static function plan(?Carbon $day = null): int
    {
        $day = ($day ?? now(self::TZ)->addDay())->copy()->timezone(self::TZ)->startOfDay();
        $date = $day->toDateString();
        $at = fn (int $h, int $m) => $day->copy()->setTime($h, $m)->utc();
        $tune = MarketingAnalyst::tuning();   // D183: times and the reel mix follow the numbers
        [$mh, $mm] = array_map('intval', explode(':', $tune['morning']));
        $before = $day->copy()->subDay();
        $old = WordGame::number($before) >= 1 ? WordGame::riddle($before)['words'][0] : null;   // yesterday's riddle, once the games have begun
        $made = 0;

        // Morning: the riddle (Wednesday: a word).
        if ($day->dayOfWeekIso === 3 && ($w = collect(WordGame::day($day)['words'])->last())) {
            $made += self::quiz($date.':word', 'word', 'শব্দ ধরুন', 'আজকের শব্দ', $w['clue'], $w['answer'], Url::to('/khela'), $at($mh, $mm), $day, 'কোন শব্দ? কমেন্টে লিখুন। ঠিক উত্তর কাল সকালে।', null);
        } else {
            $r = WordGame::riddle($day)['words'][0];
            $made += self::quiz($date.':riddle', 'riddle', 'আজকের ধাঁধা', 'আজকের ধাঁধা', $r['clue'], $r['answer'], Url::to('/khela/dhadha'), $at($mh, $mm), $day, 'উত্তর কমেন্টে লিখুন। ঠিক উত্তর কাল সকালে।', $old['answer'] ?? null);
        }

        // Midday: a reel. A line from a new piece on Tuesday, Thursday and Saturday; else yesterday's riddle with its answer.
        $lineDays = ['mix' => [2, 4, 6], 'riddle' => [2, 6], 'line' => [1, 2, 4, 5, 6]][$tune['midday']];
        $line = in_array($day->dayOfWeekIso, $lineDays, true) || ! $old ? self::lineReel($date.':reel', $at(13, 30)) : 0;
        if ($line) {
            $made += $line;
        } elseif ($old) {
            $made += self::riddleReel($date.':reel', $at(13, 30), $day, $old);
        }

        // D221 (owner: "reels have more views than posts. Can we make more reels than posts"): a second reel in the
        // evening, when most readers are about; the other kind from the midday one, so the day has both.
        $second = $line ? ($old ? self::riddleReel($date.':reel2', $at(19, 10), $day, $old) : 0) : self::lineReel($date.':reel2', $at(19, 10));
        $made += $second ?: ($line ? self::lineReel($date.':reel2', $at(19, 10)) : 0);

        // Friday, late afternoon: the week's top three in the games (only people who show their name on the leaderboard; D184).
        if ($day->dayOfWeekIso === 5 && count($rows = GameScores::board('week', null, 3)['rows']) === 3) {
            $url = Url::to('/khela/board');
            $list = collect($rows)->map(fn ($r, $i) => Bn::num((string) ($i + 1)).'. '.$r['name'].' — '.Bn::num((string) $r['points']))->implode("\n");
            $made += self::make($date.':board', [
                'kind' => 'board', 'format' => 'card', 'title' => 'এ সপ্তাহের সেরা তিন ('.Bn::date($day).')', 'slot_at' => $at(17, 0),
                'design' => ['slides' => [['t' => 'board', 'chip' => 'খেলার সেরা', 'title' => 'এ সপ্তাহে এগিয়ে', 'rows' => array_map(fn ($r) => [$r['name'], $r['points']], $rows), 'note' => 'আপনিও খেলুন: hatpakha.com/khela']]],
                'texts' => [
                    'facebook' => "এ সপ্তাহে হাতপাখার শব্দের খেলায় এগিয়ে:\n\n{$list}\n\nঅভিনন্দন! রবিবার রাত পর্যন্ত সময় আছে, আপনিও নাম তুলুন:\n\n".$url,
                    'instagram' => "এ সপ্তাহে হাতপাখার শব্দের খেলায় এগিয়ে:\n\n{$list}\n\nআপনিও খেলুন: hatpakha.com/khela (লিংক বায়োতে)\n\n#হাতপাখা #শব্দেরখেলা #ধাঁধা #বাংলা",
                    'whatsapp' => '', 'link' => $url,
                ],
            ]);
        }

        $made += rescue(fn () => self::series($day, $date, $at), 0, true);

        return $made;
    }

    /**
     * D215 (owner: "the marketing team needs to promote this series properly"): the detective series gets its own
     * posts, made from the case itself with no AI call and nothing invented. Wednesday: "who did it?" with the people of
     * the case, asking for guesses. Friday: tomorrow's episode, with the line the last episode left behind. The day
     * after a case ends: how the readers' guesses went. (Each new episode already gets its own post like any piece.)
     */
    private static function series(Carbon $day, string $date, \Closure $at): int
    {
        $made = 0;
        $tags = '#হাতপাখা #পাকড়াশীরপ্রুফ #গোয়েন্দাগল্প #বাংলাগল্প #ধারাবাহিক';
        foreach (\App\Models\Serial::where('writer', 'serial_detective')->whereIn('status', ['active', 'finished'])->whereNotNull('slug')->get() as $case) {
            $url = $case->url();
            $short = trim(\Illuminate\Support\Str::after($case->title, \App\Ai\Casebook::SERIES.':')) ?: $case->title;
            if ($case->status === 'active' && $day->dayOfWeekIso === 3 && CaseGuesses::open($case)) {
                $names = CaseGuesses::suspects($case);
                $made += self::make($date.':case-who-'.$case->id, [
                    'kind' => 'serial', 'format' => 'card', 'title' => 'কে করেছে? '.$short.' ('.Bn::date($day).')', 'slot_at' => $at(17, 5),
                    'design' => ['slides' => [['t' => 'board', 'chip' => \App\Ai\Casebook::SERIES, 'title' => 'কে করেছে?', 'rows' => array_map(fn ($n) => [$n, ''], array_slice($names, 0, 5)), 'note' => 'শেষ পর্বের আগে অনুমান পাঠান: hatpakha.com']]],
                    'texts' => [
                        'facebook' => "\"{$short}\": কে করেছে বলে মনে হয়?\n\n".implode("\n", array_map(fn ($n) => '• '.$n, $names))."\n\nকমেন্টে নাম লিখুন, আর সাইটে অনুমান পাঠিয়ে রাখুন। শেষ পর্বের পরে জানাব কারা ঠিক ধরেছিলেন। এখনও পড়া না হলে প্রথম পর্ব থেকে:\n\n".$url,
                        'instagram' => "\"{$short}\": কে করেছে বলে মনে হয়? কমেন্টে নাম লিখুন।\n\nশেষ পর্বের আগে অনুমান পাঠান: hatpakha.com (লিংক বায়োতে)\n\n".$tags,
                        'whatsapp' => '', 'link' => $url,
                    ],
                ]);
            }
            $last = $case->liveEpisodes()->get()->last();
            if ($case->status === 'active' && $day->copy()->addDay()->dayOfWeek === (int) $case->day && $last && filled($last->episode_teaser) && ! CaseGuesses::solved($case)) {
                $made += self::make($date.':case-next-'.$case->id, [
                    'kind' => 'serial', 'format' => 'reel', 'title' => 'রিল: কাল নতুন পর্ব, '.$short.' ('.Bn::date($day).')', 'slot_at' => $at(20, 15),
                    'design' => ['reel' => ['t' => 'line', 'chip' => 'কাল নতুন পর্ব', 'quote' => (string) $last->episode_teaser, 'by' => \App\Ai\Casebook::SERIES.': '.$short]],
                    'texts' => [
                        'facebook' => "কাল সকালে \"{$short}\"-এর নতুন পর্ব।\n\n".$last->episode_teaser."\n\nআগের পর্বগুলো পড়া না থাকলে আজই পড়ে নিন:\n\n".$url,
                        'instagram' => "কাল সকালে \"{$short}\"-এর নতুন পর্ব।\n\n".$last->episode_teaser."\n\nআগের পর্ব: hatpakha.com (লিংক বায়োতে)\n\n".$tags,
                        'whatsapp' => '', 'link' => $url,
                    ],
                ]);
            }
            $r = CaseGuesses::result($case);
            if ($r && $r['total'] >= 3 && $last && $last->published_at->copy()->timezone(self::TZ)->addDay()->isSameDay($day)) {
                $line = Bn::num((string) $r['total']).' জন অনুমান পাঠিয়েছিলেন। ঠিক ধরেছিলেন '.Bn::num((string) $r['right']).' জন।';
                $made += self::make($date.':case-result-'.$case->id, [
                    'kind' => 'serial', 'format' => 'card', 'title' => 'পাঠকদের অনুমান: '.$short.' ('.Bn::date($day).')', 'slot_at' => $at(17, 5),
                    'design' => ['slides' => [['t' => 'board', 'chip' => \App\Ai\Casebook::SERIES, 'title' => 'কারা ঠিক ধরেছিলেন', 'rows' => array_map(fn ($n) => [$n, ''], array_slice($r['names'], 0, 5)), 'note' => $line]]],
                    'texts' => [
                        'facebook' => "\"{$short}\" শেষ হল। ".$line.($r['names'] ? "\n\nঠিক ধরেছিলেন: ".implode(', ', array_slice($r['names'], 0, 20)).'। অভিনন্দন!' : '')."\n\nপুরো কেস এক জায়গায়:\n\n".$url,
                        'instagram' => "\"{$short}\" শেষ হল। ".$line."\n\nপুরো কেস: hatpakha.com (লিংক বায়োতে)\n\n".$tags,
                        'whatsapp' => '', 'link' => $url,
                    ],
                ]);
            }
        }

        return $made;
    }

    /** Yesterday's riddle as a reel: five seconds to think, the answer at the end. */
    private static function riddleReel(string $key, Carbon $slot, Carbon $day, array $old): int
    {
        $url = Url::to('/khela/dhadha');
        return self::make($key, [
            'kind' => 'riddle', 'format' => 'reel', 'title' => 'রিল: ধাঁধা ('.Bn::date($day).')', 'slot_at' => $slot,
            'design' => ['reel' => ['t' => 'riddle', 'chip' => 'ধাঁধা', 'clue' => $old['clue'], 'letters' => WordGame::letters($old['answer'])]],
            'texts' => [
                'facebook' => "পাঁচ সেকেন্ডে পারবেন?\n\nগতকালের ধাঁধা, উত্তর রিলের শেষে। আজকের নতুন ধাঁধা এখানে:\n\n".$url,
                'instagram' => "পাঁচ সেকেন্ডে পারবেন? উত্তর রিলের শেষে।\n\nরোজ একটি নতুন ধাঁধা: hatpakha.com/khela (লিংক বায়োতে)\n\n#হাতপাখা #ধাঁধা #বাংলাধাঁধা #বাংলা #বাংলাসাহিত্য",
                'whatsapp' => '', 'link' => $url,
            ],
        ]);
    }

    /** A question card: the clue, empty boxes for the letters, the answer as our comment the next morning. */
    private static function quiz(string $key, string $kind, string $chip, string $name, string $clue, string $answer, string $url, Carbon $slot, Carbon $day, string $note, ?string $yesterday): int
    {
        $then = $yesterday ? "\n\nগতকালের উত্তর: {$yesterday}" : '';

        return self::make($key, [
            'kind' => $kind, 'format' => 'card', 'title' => $name.' ('.Bn::date($day).')', 'slot_at' => $slot,
            'design' => ['slides' => [['t' => $kind, 'chip' => $chip, 'clue' => $clue, 'n' => count(WordGame::letters($answer)), 'note' => $note]]],
            'comment' => "উত্তর: {$answer}। ঠিক বলেছিলেন?\nআজকের নতুন খেলা: ".$url,
            'comment_at' => $day->copy()->addDay()->setTime(8, 30)->utc(),
            'texts' => [
                'facebook' => "{$name}\n\n{$clue}\n\n{$note}{$then}\n\nঅক্ষর সাজিয়ে খেলুন:\n\n".$url,
                'whatsapp' => "{$name}: {$clue} পারবেন? খেলুন: ".$url,
                'instagram' => '', 'link' => $url,
            ],
        ]);
    }

    /** A reel from the newest piece post that has a line and has not been a reel yet. */
    private static function lineReel(string $key, Carbon $slot): int
    {
        if (SocialPost::where('plan_key', $key)->exists()) {
            return 0;
        }
        $from = SocialPost::with('subject')->whereIn('kind', ['piece', 'archive'])->where('created_at', '>=', now()->subDays(10))->latest()->limit(30)->get()
            ->first(fn (SocialPost $s) => filled($s->texts['quote'] ?? null) && empty($s->texts['reeled']) && $s->subject instanceof Post && $s->subject->isLive() && ! \App\Ai\Marketer::kids($s->subject));
        if (! $from) {
            return 0;
        }
        $post = $from->subject;
        $card = Studio::line($post, (string) $from->texts['quote']);
        $by = $card['by'] !== '' ? "— {$card['by']}, “{$post->title}”" : "“{$post->title}”";
        $from->forceFill(['texts' => ['reeled' => 1] + (array) $from->texts])->save();

        return self::make($key, [
            'kind' => 'piece', 'format' => 'reel', 'title' => 'রিল: '.$post->title, 'slot_at' => $slot,
            'subject_type' => $post->getMorphClass(), 'subject_id' => $post->getKey(),
            'design' => ['reel' => ['t' => 'line'] + $card],
            'texts' => [
                'facebook' => "“{$card['quote']}”\n\n{$by}\n\nপুরো লেখা:\n\n".$post->url(),
                'instagram' => "“{$card['quote']}”\n{$by}\n\nপুরো লেখা: hatpakha.com (লিংক বায়োতে)\n\n#হাতপাখা #বাংলাসাহিত্য #বাংলা #বাংলাকবিতা #বাংলাগল্প",
                'whatsapp' => '',
            ],
        ]);
    }

    private static function make(string $key, array $attrs): int
    {
        if (SocialPost::where('plan_key', $key)->exists()) {
            return 0;
        }
        (new SocialPost)->forceFill(['plan_key' => $key] + $attrs)->save();   // forceFill: these columns are newer than the model's cached list in some processes

        return 1;
    }

    /**
     * A post made elsewhere (the marketing expert's piece post, পাঠকের কলম) gets its format, its card and its time:
     * a poem with stanzas becomes slides, a piece with a line becomes a line card, পাঠকের কলম a text card.
     */
    public static function dress(SocialPost $s): SocialPost
    {
        $texts = (array) $s->texts;
        $subject = $s->subject;
        $set = [];
        if (in_array($s->kind, ['piece', 'archive'], true) && $subject instanceof Post) {
            $stanzas = array_values(array_filter((array) ($texts['slides'] ?? []), fn ($x) => is_string($x) && trim($x) !== ''));
            if (count($stanzas) >= 2) {
                $set = ['format' => 'carousel', 'design' => ['slides' => Studio::poem($subject, $stanzas)]];
            } elseif (filled($texts['quote'] ?? null)) {
                $set = ['format' => 'card', 'design' => ['slides' => [Studio::line($subject, (string) $texts['quote'])]]];
            }
        } elseif ($s->kind === 'kolom') {
            $set = ['format' => 'card', 'design' => ['slides' => [['t' => 'text', 'chip' => 'পাঠকের কলম', 'title' => trim(\Illuminate\Support\Str::after((string) $s->title, ':')), 'text' => (string) ($texts['quote'] ?? ''), 'cta' => 'hatpakha.com/kolom']]]];
            $set['slot_at'] = max(now()->addMinutes(5), now(self::TZ)->setTime(11, 30)->utc());
        }
        if (! isset($set['slot_at']) && $s->kind !== 'weekly' && ! ($subject instanceof Post && ! $subject->isLive())) {
            if ($slot = self::evening()) {
                $set['slot_at'] = $slot;
            }
        }
        if ($set) {
            $s->forceFill($set)->save();
        }

        return $s;
    }

    /**
     * The next free evening time, at most three days ahead: the evening time (19:35 unless the numbers moved it) for
     * a post made today, and 100 minutes later for that or for an older post waiting its turn. Null when the next
     * three evenings are full: the post then waits (owner, 2026-11-14: old posts must not pile up on one evening).
     */
    public static function evening(bool $fresh = true): ?Carbon
    {
        $day = now(self::TZ)->startOfDay();
        [$eh, $em] = array_map('intval', explode(':', MarketingAnalyst::tuning()['evening']));
        for ($i = 0; $i < 3; $i++) {
            foreach ($fresh ? [0, 100] : [100] as $later) {
                $slot = $day->copy()->addDays($i)->setTime($eh, $em)->addMinutes($later)->utc();
                if ($slot->gt(now()->addMinutes(20)) && ! SocialPost::where('slot_at', $slot)->exists()) {
                    return $slot;
                }
            }
        }

        return null;
    }

    /** Every five minutes: what is due goes out. Returns how many posts went somewhere. */
    public static function run(): int
    {
        rescue(fn () => InstagramPage::finishReels(), null, false);
        rescue(fn () => FacebookPage::checkReels(), null, false);
        rescue(fn () => self::comments(), null, false);
        if (! FacebookPage::auto() || ! (FacebookPage::ready() || InstagramPage::ready())) {
            return 0;
        }
        // D187 (owner: "posting should follow IST… post in their daytime, when they use social media most"): every time
        // in the plan is Kolkata time, and nothing goes out by itself at night there. A post whose picture arrives
        // late in the evening waits for the morning.
        $clock = (int) now(self::TZ)->format('Hi');
        if ($clock >= self::QUIET_FROM || $clock < self::QUIET_TO) {
            return 0;
        }
        // Posts nobody gave a time (older ones, or a piece that has only now gone live) join the evening queue.
        foreach (SocialPost::with('subject')->where('status', 'ready')->whereNull('slot_at')->whereNull('fb_scheduled_at')->whereNull('fb_post_id')->where('kind', '!=', 'weekly')
            ->where('created_at', '>=', now()->subDays(14))->oldest()->limit(5)->get() as $loose) {
            if (FacebookPage::postable($loose) === null && ! ($loose->subject instanceof Post && \App\Ai\Marketer::kids($loose->subject))) {
                if (! ($slot = self::evening(fresh: $loose->created_at->gt(now()->subDay())))) {
                    break;   // the next evenings are full: the rest wait
                }
                $loose->forceFill(['slot_at' => $slot])->save();
            }
        }
        $sent = 0;
        foreach (SocialPost::with('subject')->where('status', 'ready')->whereNotNull('slot_at')->where('slot_at', '<=', now())->orderBy('slot_at')->limit(12)->get() as $s) {
            if ($s->subject instanceof Post && \App\Ai\Marketer::kids($s->subject)) {   // D185: never by itself; the owner can still post it by hand
                $s->forceFill(['slot_at' => null])->save();

                continue;
            }
            $drawn = ! in_array($s->format, ['card', 'carousel', 'reel'], true) || $s->media;
            if ($s->slot_at->lt(now()->subHours(self::WINDOW_HOURS)) || (! $drawn && $s->format === 'reel' && $s->slot_at->lt(now()->subHours(self::WAIT_HOURS)))) {
                $went = $s->fb_post_id || $s->ig_media_id || $s->ig_container;   // its time has passed
                $s->forceFill(['status' => $went ? 'posted' : 'dismissed', 'posted_at' => $went ? now() : null])->save();

                continue;
            }
            if ((! $drawn && $s->slot_at->gt(now()->subHours(self::WAIT_HOURS))) || $sent >= 2) {
                continue;   // its picture is still being drawn, or enough for this run
            }
            $did = false;
            if (FacebookPage::ready() && ! $s->fb_post_id && ! $s->fb_error && empty($s->texts['fb_skip']) && filled($s->texts['facebook'] ?? null) && self::today('fb_post_id') < self::FB_CAP) {
                if ($skip = self::facebookSkip($s)) {
                    $s->forceFill(['texts' => ['fb_skip' => $skip] + (array) $s->texts])->save();
                    $s->settle();
                } else {
                    $did = (bool) rescue(fn () => FacebookPage::send($s)[0], false, false);
                }
            }
            $s = $s->fresh();
            if ($s && InstagramPage::ready() && ! $s->ig_media_id && ! $s->ig_container && ! $s->ig_error && filled($s->texts['instagram'] ?? null) && $drawn && self::today('ig_media_id') < self::IG_CAP) {
                $did = (bool) rescue(fn () => InstagramPage::send($s)[0], false, false) || $did;
            }
            $sent += $did ? 1 : 0;
        }

        return $sent;
    }

    /** D405: why a planned post does not go to Facebook by itself: 'reel', or 'day' (today's share of its kind is used). */
    public static function facebookSkip(SocialPost $s): ?string
    {
        if ($s->format === 'reel') {
            return 'reel';
        }
        foreach (self::FB_DAILY as $kinds) {
            if (in_array($s->kind, $kinds, true)) {
                return self::today('fb_post_id', $kinds) >= 1 ? 'day' : null;
            }
        }

        return null;
    }

    /** How many planned posts have gone to a network today (Kolkata time), optionally of some kinds only. */
    private static function today(string $column, ?array $kinds = null): int
    {
        $from = now(self::TZ)->startOfDay()->utc();

        return SocialPost::whereBetween('slot_at', [$from, $from->copy()->addDay()])->when($kinds, fn ($q) => $q->whereIn('kind', $kinds))->where(fn ($q) => $column === 'ig_media_id' ? $q->whereNotNull('ig_media_id')->orWhereNotNull('ig_container') : $q->whereNotNull($column))->count();
    }

    /** The answers we promised "tomorrow morning", as our comment under yesterday's card. */
    public static function comments(): int
    {
        $n = 0;
        foreach (SocialPost::whereNotNull('comment_at')->where('comment_at', '<=', now())->whereNotNull('fb_post_id')->whereNull('fb_comment_id')->limit(3)->get() as $s) {
            $n += FacebookPage::comment($s) ? 1 : 0;
        }

        return $n;
    }

    /**
     * Today's message for the WhatsApp Channel (WhatsApp gives no way to post to a Channel by program, so the owner
     * pastes this one message; shown on the marketing page). Real items only.
     */
    /** The day's message for a channel nobody can post to from outside (WhatsApp D236, Facebook's broadcast channel D431). */
    public static function whatsapp(string $source = 'whatsapp'): string
    {
        $parts = ['আজ হাতপাখায়'];
        if ($p = Post::published()->with('authors')->where('published_at', '>=', now()->subDays(2))->latest('published_at')->first()) {
            $parts[] = 'নতুন লেখা: '.$p->title.(($by = $p->authors->first()?->publicName()) ? ' — '.$by : '')."\n".$p->url().'?utm_source='.$source.'&utm_medium=social&utm_campaign=daily';
        }
        if (WordGame::number() >= 1) {
            $parts[] = 'আজকের ধাঁধা: '.WordGame::riddle()['words'][0]['clue']."\nউত্তর মিলিয়ে নিন: ".Url::to('/khela/dhadha');
        }
        if ($k = ReaderPrompt::where('status', 'open')->latest('id')->first()) {
            $parts[] = 'এ সপ্তাহের পাঠকের কলম: “'.$k->title."”। আপনিও লিখুন:\n".$k->url();
        }

        return ShareTags::ensure(implode("\n\n", $parts));   // D520
    }
}
