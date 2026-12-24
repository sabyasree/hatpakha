<?php

namespace App\Ai;

use App\Models\Post;

/**
 * D442 (owner: "The editor's note under every piece"; "it should not look AI written, make it very human writing").
 * A line or two under a writer's piece saying why it was taken. The desk drafts it, the owner reads, changes and
 * approves it in /desk → সম্পাদকের টীকা (D42): nothing is shown to readers before that click.
 *
 * So that a note reads like a person's:
 *   - it must point at one thing that is really in the piece; words put in quotation marks must be found in the piece,
 *     letter for letter (docs: real content only, no invented quotes);
 *   - praise words, stock phrases, the usual openings, lists of three, dashes, digits and English are refused by the
 *     server (machineLike), and the draft is asked for once more; a second refusal means no draft at all;
 *   - the notes the owner has approved, above all those the owner rewrote, are the examples for the next ones, so the
 *     drafts move toward the owner's own way of writing.
 * Never for the desk's own pieces, editorials or English pieces: "why we chose it" is said only of a writer's work.
 */
final class WhyNote
{
    public const MAX = 240;

    /** Words and turns of phrase that give a machine away (or say nothing). A note with one of them is not kept. */
    public const STOCK = ['অসাধারণ', 'অনবদ্য', 'অপূর্ব', 'অনন্য', 'চমৎকার', 'মর্মস্পর্শী', 'হৃদয়স্পর্শী', 'হৃদয়গ্রাহী', 'মনোমুগ্ধকর', 'অনুপম', 'নিঃসন্দেহে', 'নিপুণ', 'মুনশিয়ানা',
        'দক্ষতার', 'সুনিপুণ', 'সূক্ষ্ম', 'গভীরভাবে', 'গভীর অনুভূতি', 'জীবন্ত হয়ে', 'ফুটিয়ে তুলে', 'ফুটে উঠেছে', 'তুলে ধরে', 'মন ছুঁয়ে', 'হৃদয় ছুঁয়ে', 'পাঠককে ভাবায়', 'ভাবিয়ে তোলে',
        'এক অন্য মাত্রা', 'নতুন মাত্রা', 'মেলবন্ধন', 'যাত্রা', 'প্রতিচ্ছবি', 'প্রতিফলন', 'বুনন', 'ক্যানভাস', 'শুধু তাই নয়', 'বরং', 'একদিকে', 'অন্যদিকে', 'সব মিলিয়ে', 'এককথায়', 'বলা যায়',
        'পাঠকের মনে', 'পাঠককে', 'আমাদের মনে করিয়ে দেয়', 'মনে করিয়ে দেয়', 'সার্থক', 'প্রশংসনীয়', 'উল্লেখযোগ্য', 'তাৎপর্যপূর্ণ'];

    /** Openings every machine reaches for. */
    public const OPENINGS = ['এই লেখা', 'এই কবিতা', 'এই গল্প', 'এই প্রবন্ধ', 'লেখাটি', 'কবিতাটি', 'গল্পটি', 'লেখক এখানে', 'কবি এখানে', 'লেখিকা', 'এখানে লেখক', 'এখানে কবি'];

    public static function eligible(Post $post): bool
    {
        return $post->isLive() && ($post->language ?? 'bn') === 'bn' && ! $post->serial_id
            && $post->authors->isNotEmpty() && $post->authors->every(fn ($a) => ! $a->is_desk)
            && ! in_array((string) $post->section?->slug, ['editorial', ...\App\Support\EnglishMenu::ENGLISH_SECTIONS], true)
            && mb_strlen(self::plain($post)) >= 120;
    }

    public static function plain(Post $post): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $post->body_html)), ENT_QUOTES | ENT_HTML5)));
    }

    /** Why this text cannot stand under the piece as a person's note, or null when it can. */
    public static function machineLike(string $note, string $piece): ?string
    {
        $note = trim($note);
        if ($note === '' || mb_strlen($note) > self::MAX) {
            return 'empty or too long';
        }
        foreach (self::STOCK as $w) {
            if (str_contains($note, $w)) {
                return 'stock word: '.$w;
            }
        }
        foreach (self::OPENINGS as $o) {
            if (str_starts_with($note, $o)) {
                return 'stock opening: '.$o;
            }
        }
        if (preg_match('/[—–;:!]|[A-Za-z]|[0-9০-৯]/u', $note)) {
            return 'a dash, colon, exclamation mark, English or a number';
        }
        if (preg_match_all('/[।?]/u', $note) > 3) {
            return 'more than three sentences';
        }
        if (preg_match('/\S+, \S+(, \S+)* (ও|এবং) \S+/u', $note)) {
            return 'a list of three';
        }
        // Words in quotation marks must be the piece's own, letter for letter.
        $squash = fn (string $t) => (string) preg_replace('/[\s,।?!\'"‘’“”\-]+/u', '', $t);
        if (preg_match_all('/[“"‘\']([^“”"‘’\']{2,})[”"’\']/u', $note, $m)) {
            foreach ($m[1] as $quoted) {
                if (! str_contains($squash($piece), $squash($quoted))) {
                    return 'quoted words that are not in the piece';
                }
            }
        }

        return null;
    }

    /**
     * The moves a run of notes falls into (owner, 2026-12-23: "All places have থেমে গেলাম. All notes look AI written":
     * every note was “a quoted line” পড়ে থেমে গেলাম). One note may make such a move; the next ones may not.
     */
    public const MOVES = [
        'stopped' => '/থেমে|থামল|থামি|থামত|থামছ|থামা |থমকে|থমকা|আটকে গে|আটকে যা|আটকে রই|আটকে থা/u',
        'read-then' => '/[”"’\']\s*(লাইনটা |কথাটা |শব্দটা |বাক্যটা )?(পড়ে|শুনে|পড়তে গিয়ে|পড়ার পর)/u',
        'stays' => '/মনে থাক|মনে রই|মনে রয়ে|মাথায় ঘুর|মাথা থেকে|ভুলতে পার|রয়ে গেল|রয়ে যায়|থেকে গেল|থেকে যায়/u',
        'again' => '/আবার পড়|ফিরে পড়|দু.?বার পড়|আরেকবার পড়|বারবার পড়/u',
        'eyes' => '/চোখ আটক|চোখে পড়|চোখ সর|চোখে লেগে|চোখ ভিজ|গলা ধরে|বুকে লাগ|বুকের ভেতর|গায়ে কাঁটা/u',
        'kept' => '/তাই রাখ|তাই নিলাম|তাই নেওয়া|জন্যই নিলাম|জন্যই রাখ|জন্যই নেওয়া|বলেই নিলাম|বলেই রাখ/u',
    ];

    /** How many of the last notes are looked at, and how many of them may open with a quoted line. */
    public const LOOK_BACK = 8;

    public const QUOTE_OPENINGS = 2;

    /**
     * Ways into a note. Each draft is handed one, a different one from the last drafts, so that a page of notes does
     * not read as one sentence written many times.
     */
    public const ANGLES = [
        'Name one small thing in the piece (an object, a gesture, a place) in your own words, WITHOUT quoting, and say what it is doing there.',
        'Say what you expected the piece to do at some point, and what it did instead.',
        'Say something dry and factual about how the piece is built (where it begins, what it leaves out, where it ends), and why that was reason enough.',
        'Ask one short question that the piece left you with. A question only, or a question and a few words.',
        'Quote a few words from the MIDDLE of your sentence, not the start, and say what that choice of word does. Do not say that you stopped, paused or read it again.',
        'Say what the piece does NOT do (it does not explain, does not weep, does not hurry) and that this is why it was kept.',
        'Say which moment of an ordinary day this piece came back to you in. One plain sentence. No quotation.',
        'Speak of one character or the speaker of the poem as of a person you met: one thing they do. No quotation, no feeling words.',
        'Say plainly what you are unsure about in the piece, and that you took it anyway.',
        'Write a single short sentence of under twelve words about the one line you would keep if the rest were lost. You may quote it or only point at it.',
    ];

    /** The moves a note makes (keys of MOVES). */
    public static function moves(string $note): array
    {
        return array_values(array_filter(array_keys(self::MOVES), fn (string $k) => (bool) preg_match(self::MOVES[$k], $note)));
    }

    public static function opensWithQuote(string $note): bool
    {
        return (bool) preg_match('/^\s*[“"‘\']/u', $note);
    }

    /** The last notes readers or the owner have in front of them: approved ones and drafts still waiting, newest first. */
    public static function recent(?int $except = null, int $n = self::LOOK_BACK): array
    {
        return Post::query()->when($except, fn ($query) => $query->whereKeyNot($except))
            ->where(fn ($query) => $query->whereNotNull('why_note')->orWhere(fn ($query) => $query->whereNotNull('why_draft')->where('why_draft', '!=', '')))
            ->orderByRaw('coalesce(why_note_at, published_at) desc')->limit($n)->get(['id', 'why_note', 'why_draft'])
            ->map(fn (Post $p) => (string) ($p->why_note ?: $p->why_draft))->filter()->values()->all();
    }

    /** Why this note would make the page read like one sentence repeated, or null. */
    public static function repeats(string $note, array $recent): ?string
    {
        $used = array_unique(array_merge(...array_map(fn (string $r) => self::moves($r), $recent), ...[[]]));
        foreach (self::moves($note) as $move) {
            if (in_array($move, $used, true)) {
                return 'the same move as a recent note ('.$move.'): say it another way, without that verb or turn';
            }
        }
        if (self::opensWithQuote($note) && count(array_filter($recent, fn (string $r) => self::opensWithQuote($r))) >= self::QUOTE_OPENINGS) {
            return 'too many recent notes open with a quoted line: do not begin with a quotation';
        }

        return null;
    }

    /** The way in for this piece: the first angle the last drafts did not use (kept in the cache as a number). */
    public static function angle(int $postId): string
    {
        $last = (array) \Illuminate\Support\Facades\Cache::get('why.angles', []);
        $free = array_values(array_diff(array_keys(self::ANGLES), array_slice($last, 0, count(self::ANGLES) - 3)));
        $pick = $free[$postId % max(1, count($free))] ?? 0;
        \Illuminate\Support\Facades\Cache::put('why.angles', array_slice([$pick, ...$last], 0, count(self::ANGLES)), now()->addDays(60));

        return self::ANGLES[$pick];
    }

    /** The owner's own approved notes, newest first: those the owner changed come before those taken as drafted. */
    public static function examples(int $n = 8): array
    {
        return Post::whereNotNull('why_note')->latest('why_note_at')->limit(40)->get(['id', 'title', 'why_note', 'why_draft'])
            ->sortBy(fn (Post $p) => $p->why_note === $p->why_draft ? 1 : 0)->take($n)
            ->map(fn (Post $p) => (string) $p->why_note)->values()->all();
    }

    /** Only the notes the owner rewrote: a draft taken as it came is the desk's voice, not the owner's. */
    public static function ownWords(int $n = 6): array
    {
        return Post::whereNotNull('why_note')->whereColumn('why_note', '!=', 'why_draft')->latest('why_note_at')->limit($n)->pluck('why_note')->map(fn ($t) => (string) $t)->all();
    }

    /**
     * The owner's click in /desk: notes that make a worn move (MOVES) are taken down and drafted again, at most $limit a
     * click; waiting drafts of that kind are drafted again too. A piece whose new draft does not come keeps no note.
     */
    public static function redoWorn(int $limit = 12): int
    {
        if (Claude::blocked()) {
            return 0;
        }
        $made = 0;
        $posts = Post::published()->with(['authors', 'section'])
            ->where(fn ($query) => $query->whereNotNull('why_note')->orWhere(fn ($query) => $query->whereNotNull('why_draft')->where('why_draft', '!=', '')))
            ->orderByRaw('coalesce(why_note_at, published_at) desc')->limit(200)->get()
            ->filter(fn (Post $p) => self::worn((string) ($p->why_note ?: $p->why_draft)))->take($limit);
        foreach ($posts as $post) {
            if ($post->why_note !== null) {
                self::approve($post, null);
            }
            $post->forceFill(['why_draft' => null])->saveQuietly();
            $made += self::draft($post) !== null ? 1 : 0;
        }

        return $made;
    }

    /** A note built on the worn pattern the owner named: it stops, or it is a quotation followed by পড়ে / শুনে. */
    public static function worn(string $note): bool
    {
        return (bool) array_intersect(self::moves($note), ['stopped', 'read-then']);
    }

    public const SYSTEM = <<<'TXT'
You are the editor of Hatpakha, a small Bengali literary magazine. You have just accepted a piece and you jot down, for readers, why you took it. It will be printed under the piece as "সম্পাদকের টীকা".

Write it the way an editor scribbles a note in the margin, in everyday চলিত Bengali:
- One or two short sentences. At most about 25 words. One sentence is often best.
- Point at ONE thing that is really in the piece: a line, an image, a turn in the story, a word the writer chose. If you quote, quote the piece's own words exactly, a few words only, inside “ ”.
- Say plainly what that thing did to you as you read, or why it made you keep the piece. First person is fine ("আমার", "আমি"), and so is no person at all.
- Plain words. No praise adjectives, no summary of the piece, no moral, no advice to the reader, nothing about the writer's life or career, no numbers, no English, no dash, no colon, no exclamation mark, no list of three things.
- Do not begin with "এই লেখা", "এই কবিতা", "লেখক", "কবি" or the piece's title. Begin with the thing itself.
- It may be dry, or a little unsure ("কেন জানি না"), or stop short. A real note is uneven; do not polish it into a slogan.
- Do not give away an ending.

You will be given ONE way in for this note. Use it. It is there because a page of notes that all make the same move (a quoted line, then "পড়ে থেমে গেলাম") reads like a machine wrote them.
- Never write that you stopped, paused, froze, were held, read it twice, or that something stayed with you, unless the way in asks for it. Those are the moves every note makes.
- Do not begin with a quotation unless the way in says so. Most notes should have no quotation at all.
- Vary the grammar: a note can be a question, a fragment with no verb, a remark with no "আমি" in it.

If the editor's own notes are given, take their plainness and length from them. Do not copy their words, their opening, their closing verb or the shape of their sentence.
If recent notes are given, they are what the page already says: yours must not share an opening, a closing verb or a sentence shape with any of them.

If nothing in the piece gives you an honest note, answer with an empty note. An empty note is better than a made-up one.
TXT;

    /** Ask for a draft and keep it on the piece. Returns the draft, or null (not eligible, AI off, or nothing human enough came back). */
    public static function draft(Post $post, ?string $avoid = null): ?string
    {
        $post->loadMissing(['authors', 'section']);
        if (! self::eligible($post)) {
            return null;
        }
        $piece = self::plain($post);
        $examples = self::ownWords();
        $recent = self::recent($post->id);
        if ($avoid !== null && trim($avoid) !== '') {
            array_unshift($recent, trim($avoid));   // the note being written again: the new one must not be its twin
        }
        $user = ($examples ? "The editor's own notes (plainness and length only):\n- ".implode("\n- ", $examples)."\n\n" : '')
            .($recent ? "Recent notes already on the page (do NOT repeat their opening, closing verb or shape):\n- ".implode("\n- ", $recent)."\n\n" : '')
            .'The way in for this note: '.self::angle($post->id)."\n\n"
            .'<piece><title>'.e($post->title).'</title><kind>'.e($post->format === 'poem' ? 'poem' : 'prose').'</kind><text>'.e(mb_substr($piece, 0, 6000)).'</text></piece>';
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['note'], 'properties' => ['note' => ['type' => 'string']]];
        $refused = null;
        foreach ([1, 2] as $try) {
            [$d, $err] = Claude::json('editor', self::SYSTEM, $user.($refused ? "\n\nYour last note was not usable (".$refused.'). Write another, plainer one, built differently.' : ''), $schema, null, 2000, $post->id);
            $note = trim((string) ($d['note'] ?? ''));
            if ($err || $note === '') {
                return null;
            }
            $refused = self::machineLike($note, $piece) ?? self::repeats($note, $recent);
            if ($refused === null) {
                $post->forceFill(['why_draft' => $note])->saveQuietly();

                return $note;
            }
        }

        return null;
    }

    /** The owner's "write this one again": a new draft that is not the old one's twin. The old words stay if no new draft comes. */
    public static function again(Post $post): ?string
    {
        if (Claude::blocked()) {
            return null;
        }
        $old = (string) ($post->why_note ?: $post->why_draft);
        $new = self::draft($post, $old);
        if ($new !== null && $post->why_note !== null) {
            self::approve($post, null);   // the shown note comes down; the new draft waits for the owner like any other
            $post->forceFill(['why_draft' => $new])->saveQuietly();
        }

        return $new;
    }

    /** Every morning: drafts for a few of the newest writers' pieces that have neither a note nor a draft. */
    public static function daily(int $limit = 4): int
    {
        if (Claude::blocked()) {
            return 0;
        }
        $made = 0;
        $posts = Post::published()->with(['authors', 'section'])->whereNull('why_note')->whereNull('why_draft')->whereNull('serial_id')   // a piece the owner skipped keeps an empty draft
           
            ->where('published_at', '>=', now()->subDays(10))->latest('published_at')->limit(30)->get();
        foreach ($posts as $post) {
            if ($made >= $limit) {
                break;
            }
            $made += self::draft($post) !== null ? 1 : 0;
        }

        return $made;
    }

    /** The owner's click: these words go under the piece. An empty text takes the note away. */
    public static function approve(Post $post, ?string $text): void
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        $post->forceFill(['why_note' => $text !== '' ? mb_substr($text, 0, 500) : null, 'why_note_at' => $text !== '' ? now() : null])->saveQuietly();
        \App\Models\AuditLog::record($text !== '' ? 'why_note.approved' : 'why_note.removed', $post);
    }
}
