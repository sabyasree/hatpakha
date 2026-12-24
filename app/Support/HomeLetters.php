<?php

namespace App\Support;

/**
 * "পাঠকের চিঠি" on the home page: which approved reader comments read like a letter about a piece.
 * Staging (2026-12-02) showed a festival greeting ("Happy Holi 2020 In Advance …") and a shop's advert as readers' letters.
 * This only chooses what the home page quotes; it never changes which comments are approved.
 */
final class HomeLetters
{
    public const MIN = 40;

    public const MAX = 260;

    /** Words that mark an advert, not a letter (Bengali and English). */
    private const AD_WORDS = '/শপিং|অনলাই\S*\s*শপ|অফার|সাইট|ডিসকাউন্ট|অর্ডার\s*কর|হোয়াটস|\b(shop\w*|offers?|discount|whatsapp|order now|buy now|promo)\b/iu';

    public static function ok(string $body): bool
    {
        $text = trim(preg_replace('/\s+/u', ' ', $body));
        $len = mb_strlen($text);
        if ($len < self::MIN || $len > self::MAX) {
            return false;
        }
        $bengali = preg_match_all('/[\x{0985}-\x{09B9}\x{09DC}-\x{09DF}]/u', $text);
        $latin = preg_match_all('/\p{Latin}/u', $text);
        if ($bengali === 0 || $latin > $bengali) {
            return false;   // no Bengali letter, or mostly Latin letters
        }
        if (preg_match('~https?://|www\.|\.(com|net|org|in|bd|info|xyz|shop|store)\b~iu', $text)) {
            return false;   // a web address
        }
        if (preg_match('/(?:[0-9০-৯][\s\-–.]?){8,}/u', $text)) {
            return false;   // a phone number
        }
        if (preg_match(self::AD_WORDS, $text)) {
            return false;
        }
        if (preg_match('/^\W*(happy|wish(ing)?|congrat\w*|শুভ\s*(নববর্ষ|দীপাবলি|বিজ\S*|জন্মদিন))/iu', $text)) {
            return false;   // a greeting, not a letter about the piece
        }

        return true;
    }

    /** Names the magazine itself signs with: a comment under one of them is our own answer, not a reader's letter. */
    private const OUR_NAMES = '/হাতপাখা|hatpakha|সম্পাদক|editor/iu';

    /**
     * D485: the comments the home page may quote, newest first, as ids. A reader's letter is a reader's own first word
     * on a piece: never a reply, never written by the desk (an account of editor rank or above, or one of our own names),
     * never by the piece's own writer; and one letter a reader (the check of the live site found one reader twice with
     * nearly the same sentence, and the magazine's own reply shown as a letter). feature_opt_out is respected as before.
     *
     * @return list<int>
     */
    public static function pick(int $pool = 12): array
    {
        $seen = [];

        return \App\Models\Comment::where('status', 'approved')->where('feature_opt_out', false)->whereNull('parent_id')
            ->with(['user', 'post.authors'])
            ->latest()->limit(200)->get(['id', 'body', 'user_id', 'post_id', 'author_name'])
            ->filter(fn ($c) => self::ok((string) $c->body))   // 2026-12-02: no greetings, adverts, links or numbers
            ->reject(fn ($c) => $c->user?->hasRole(\App\Enums\Role::Editor)
                || preg_match(self::OUR_NAMES, (string) $c->author_name)
                || ($c->user_id && $c->post?->authors->contains('user_id', $c->user_id)))
            ->unique(fn ($c) => \App\Models\Comment::sameText($c->body))   // 2026-12-02: one reader's comment sent twice showed twice
            ->filter(function ($c) use (&$seen) {
                $who = $c->user_id ? 'u'.$c->user_id : 'n'.mb_strtolower((string) preg_replace('/[\s\p{P}]+/u', '', (string) $c->author_name));
                if (isset($seen[$who])) {
                    return false;
                }

                return $seen[$who] = true;
            })
            ->take($pool)->pluck('id')->all();
    }
}
