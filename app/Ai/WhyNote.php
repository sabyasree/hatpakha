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

    /** The owner's own approved notes, newest first: those the owner changed come before those taken as drafted. */
    public static function examples(int $n = 8): array
    {
        return Post::whereNotNull('why_note')->latest('why_note_at')->limit(40)->get(['id', 'title', 'why_note', 'why_draft'])
            ->sortBy(fn (Post $p) => $p->why_note === $p->why_draft ? 1 : 0)->take($n)
            ->map(fn (Post $p) => (string) $p->why_note)->values()->all();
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

If earlier notes by this editor are given, write in that voice: the same length, the same plainness, the same kind of sentence. Do not copy their words.

If nothing in the piece gives you an honest note, answer with an empty note. An empty note is better than a made-up one.
TXT;

    /** Ask for a draft and keep it on the piece. Returns the draft, or null (not eligible, AI off, or nothing human enough came back). */
    public static function draft(Post $post): ?string
    {
        $post->loadMissing(['authors', 'section']);
        if (! self::eligible($post)) {
            return null;
        }
        $piece = self::plain($post);
        $examples = self::examples();
        $user = ($examples ? "Earlier notes by this editor (the voice to keep):\n- ".implode("\n- ", $examples)."\n\n" : '')
            .'<piece><title>'.e($post->title).'</title><kind>'.e($post->format === 'poem' ? 'poem' : 'prose').'</kind><text>'.e(mb_substr($piece, 0, 6000)).'</text></piece>';
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['note'], 'properties' => ['note' => ['type' => 'string']]];
        $refused = null;
        foreach ([1, 2] as $try) {
            [$d, $err] = Claude::json('editor', self::SYSTEM, $user.($refused ? "\n\nYour last note was not usable (".$refused.'). Write another, plainer one.' : ''), $schema, null, 2000, $post->id);
            $note = trim((string) ($d['note'] ?? ''));
            if ($err || $note === '') {
                return null;
            }
            $refused = self::machineLike($note, $piece);
            if ($refused === null) {
                $post->forceFill(['why_draft' => $note])->saveQuietly();

                return $note;
            }
        }

        return null;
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
