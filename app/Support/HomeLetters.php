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
}
