<?php

namespace App\Arcade;

/**
 * D496: বাক্য সাজাও must never mark a correct Bengali word order wrong, and Bengali word order is loose: "আমি রোজ
 * স্কুলে যাই" and "রোজ আমি স্কুলে যাই" are both right. So a sentence is not kept as one order but as its PARTS
 * (পদগুচ্ছ): words that must stay together, in their order ("লাল গোলাপ", "টেবিলের উপর", "ভিজে গেছে"). An order is
 * right when every part is whole and the last part (the verb, in plain written Bengali) closes the sentence; the parts
 * before it may stand in any order. A sentence this rule cannot serve (two clauses, a joining word, no closing verb,
 * a part that may follow the verb) is left out of the game: chunks() gives null.
 *
 * The parts are found by a few plain rules and then read by a person: OVERRIDES holds what the rules got wrong.
 */
final class SentenceOrder
{
    /** A word that leans on the word after it: a pointer, a count, a measure, a quality. */
    private const LEAN = ['একটা', 'একটি', 'এক', 'একজন', 'একটু', 'অনেক', 'খুব', 'এই', 'সেই', 'ওই', 'কোন', 'কোনো', 'কত', 'কিছু', 'প্রতি', 'বেশ', 'আরও', 'কয়েকটা', 'একদম',
        'দুটো', 'দুটি', 'দুই', 'দু\'জন', 'তিনটে', 'তিন', 'চারটে', 'চার', 'পাঁচটা', 'পাঁচ', 'ছ\'টা', 'সাত', 'সাতটা', 'দশ', 'দশটা', 'বারো', 'চল্লিশ', 'কী', 'কেমন', 'কোথায়', 'কখন', 'কেন', 'কে', 'কার', 'কাকে', 'কবে',
        'লাল', 'নীল', 'সাদা', 'কালো', 'সবুজ', 'হলুদ', 'সোনালি', 'নতুন', 'পুরোনো', 'গরম', 'ঠান্ডা', 'টাটকা', 'ছোট', 'বড়', 'ঠিক', 'সত্যি', 'বিখ্যাত', 'উঁচু', 'গোল', 'রঙিন', 'মস্ত', 'লম্বা'];

    /** A word that follows a noun in "-র": "টেবিলের উপর", "মায়ের সঙ্গে". */
    private const POST = ['উপর', 'উপরে', 'ওপর', 'ওপরে', 'নিচে', 'পাশে', 'কাছে', 'সঙ্গে', 'জন্য', 'দিকে', 'মধ্যে', 'ভিতরে', 'ভেতরে', 'ধারে', 'সামনে', 'পিছনে', 'পেছনে', 'মতো', 'বাইরে', 'তলায়', 'মাঝে', 'আগে', 'পরে', 'পর', 'শেষে', 'ফাঁকে', 'বেলা', 'পক্ষে'];

    /** A word that follows any noun: "ফুল থেকে", "জল ছাড়া", "পূর্ব দিকে". */
    private const POST_ANY = ['থেকে', 'দিয়ে', 'ছাড়া', 'পর্যন্ত', 'দিকে', 'মতো'];

    /** A verb form that waits for the verb after it: "ভিজে গেছে", "কিনে দিলেন", "খেতে চায়". */
    private const HALF = ['ভিজে', 'ঘুমিয়ে', 'বসে', 'খুলে', 'বেয়ে', 'নিয়ে', 'নিভিয়ে', 'লিখে', 'মেনে', 'বেঁধে', 'চলে', 'করে', 'ছেড়ে', 'হারিয়ে', 'জিতে', 'নেমে', 'চিবিয়ে', 'কিনে', 'বুঝিয়ে', 'ভরে', 'ফিরে', 'খেয়ে',
        'শিখিয়ে', 'আঁচড়ে', 'পৌঁছে', 'কমে', 'ফেলে', 'তুলে', 'রেখে', 'ঢেকে', 'ভেঙে', 'জমে', 'টেনে', 'বেড়ে', 'ঘুরে', 'ভেসে', 'হেঁটে', 'হয়ে', 'উঠে', 'ধুয়ে', 'উড়ে', 'দেখে', 'কেটে', 'ঘুরিয়ে', 'পেকে', 'বাজিয়ে', 'নেড়ে',
        'সাজিয়ে', 'এসে', 'জ্বেলে', 'ডেকে', 'মিলে', 'খুঁজে', 'এঁকেবেঁকে', 'গিয়ে', 'এনে', 'চালিয়ে', 'ঝুলে', 'চড়ে', 'গুছিয়ে', 'পড়ে', 'কুড়িয়ে', 'শুনে', 'ধরে',
        'খেতে', 'আঁকতে', 'বানাতে', 'নাচতে', 'দেখতে', 'পড়তে', 'বেড়াতে', 'শুকোতে', 'লাগাতে', 'রাখতে', 'করতে', 'দাঁড়াতে', 'দিতে', 'খেলতে', 'হাঁটতে', 'চালাতে', 'কাটতে', 'বলতে', 'চড়তে'];

    /** "If" and "when" forms: a sentence with one has two clauses. */
    private const WHEN = ['করলে', 'লাগলে', 'নামলে', 'দেখলে', 'হলে', 'এলে', 'গেলে', 'পেলে', 'থামলে', 'উঠলে', 'পড়লে', 'খেলে', 'দিলে', 'বললে', 'থাকলে', 'চাইলে', 'ডাকলে', 'ফুরোলে', 'পারলে', 'কাটলে', 'শুনলে', 'হারলেও', 'লাগালে', 'হলেই', 'হওয়ায়'];

    /** "He said", "is": in the middle of a sentence they open a second clause. */
    private const SAYS = ['বললেন', 'বলেন', 'বলল', 'বললাম', 'হল'];

    /** The verb "to do": the word before it is part of the verb ("বাস করে", "বন্ধ করো"). */
    private const DO = ['করে', 'করো', 'করি', 'করেন', 'করছে', 'করছি', 'করল', 'করলেন', 'করলাম', 'করেছি', 'করব', 'করবে', 'করছেন'];

    /**
     * "আমার", "আমাদের", "তার" are never tied to the next word: as often as not they are the one who has or feels or is
     * given something ("কাল আমাদের পরীক্ষা আছে", "শিক্ষক আমাদের অঙ্ক শেখান", "আমার খুব ভালো লাগে"), and may stand elsewhere.
     */
    private const MINE = ['আমার', 'আমাদের', 'তোমার', 'তোমাদের', 'তার', 'তাদের', 'সবার', 'ওর', 'ওদের'];

    /** A closing word that is not what the sentence says: a call, a place or a time put after the verb. */
    private const LOOSE_END = ['এখন', 'দেখো', 'ভাই', 'আমরা', 'মাঠে', 'বসে', 'ঘরে', 'সকালে', 'বলো'];

    /** A word that joins two clauses or two names: such a sentence has more right orders than parts can describe. */
    private const JOIN = ['আর', 'ও', 'এবং', 'কিন্তু', 'তাই', 'যে', 'যদি', 'তবে', 'তাহলে', 'কারণ', 'অথবা', 'বা', 'নইলে', 'তবু', 'যখন', 'তখন', 'যেখানে', 'সেখানে', 'যেমন', 'তেমন', 'কি', 'তো', 'নাকি'];

    /** Words ending in র that are not "somebody's" or "something's". */
    private const NOT_OF = ['সাঁতার', 'উপর', 'সুন্দর', 'রবিবার', 'এবার', 'পরিষ্কার', 'আদর', 'ময়ূর', 'দোকানদার', 'আচার', 'কুমোর', 'বাজার', 'খাবার', 'নমস্কার', 'ঠাকুর', 'খবর', 'পার', 'উপহার', 'ডাক্তার', 'পাঠাগার', 'আর',
        'ব্যবহার', 'বছর', 'আবির', 'আবার', 'দূর', 'শিশির', 'পুকুর', 'সোয়েটার', 'ঘর', 'কার'];

    /**
     * Sentences the rules read wrongly, as read by a person: the sentence's words joined by a space => its parts
     * joined by "|" (words of a part by a space), or null to leave the sentence out.
     *
     * @var array<string, ?string>
     */
    public const OVERRIDES = [];

    /**
     * The parts of a sentence, or null when it is left out of the game.
     *
     * @param  list<string>  $words
     * @return ?list<list<string>>
     */
    public static function chunks(array $words): ?array
    {
        $key = implode(' ', $words);
        if (array_key_exists($key, self::OVERRIDES)) {
            return self::OVERRIDES[$key] === null ? null : array_map(fn ($c) => explode(' ', $c), explode('|', self::OVERRIDES[$key]));
        }
        $n = count($words);
        if ($n < 3 || array_intersect($words, self::JOIN) || array_intersect($words, self::WHEN) || preg_match('/[,;:—?!]/u', $key) || in_array($words[$n - 1], self::LOOSE_END, true)) {
            return null;
        }
        // a half verb anywhere but just before the closing verb: a second clause ("হাত ধুয়ে খেতে বসো")
        for ($i = 0; $i < $n - 2; $i++) {
            if (in_array($words[$i], self::HALF, true) || in_array($words[$i], self::SAYS, true)) {
                return null;
            }
        }
        $last = $words[$n - 1];
        $of = fn (string $w): bool => (bool) preg_match('/র$/u', $w) && ! in_array($w, self::NOT_OF, true) && ! in_array($w, self::MINE, true);
        // $glue[$i]: word $i stays with word $i + 1
        $glue = array_fill(0, $n - 1, false);
        for ($i = 0; $i < $n - 1; $i++) {
            $w = $words[$i];
            $next = $words[$i + 1];
            $glue[$i] = in_array($w, self::LEAN, true)
                || $w === $next
                || $of($w)
                || in_array($next, self::POST_ANY, true)
                || (in_array($next, self::POST, true) && (in_array($w, self::MINE, true) || $w === 'কারও'))
                || ($i > 0 && in_array($next, self::POST, true) && $glue[$i - 1] === false && $of($w))
                || ($i === $n - 2 && (in_array($next, ['না', 'নি', 'নেই', 'নয়'], true) || in_array($next, self::DO, true) || in_array($w, self::HALF, true)));
        }
        // "ফেলো না", "খুঁজে পাচ্ছেন না": the word before the verb that "না" closes
        if ($n >= 4 && in_array($last, ['না', 'নি'], true) && in_array($words[$n - 3], self::HALF, true)) {
            $glue[$n - 3] = true;
        }
        $out = [[$words[0]]];
        for ($i = 1; $i < $n; $i++) {
            if ($glue[$i - 1]) {
                $out[count($out) - 1][] = $words[$i];
            } else {
                $out[] = [$words[$i]];
            }
        }

        return count($out) >= 2 ? $out : null;   // one part: nothing to check
    }

    /** As the game gets it: "আমি|রোজ|স্কুলে|যাই". */
    public static function pack(array $chunks): string
    {
        return implode('|', array_map(fn ($c) => implode(' ', $c), $chunks));
    }

    /**
     * Is this order of the words right? Every part whole and in its own order, the last part last.
     *
     * @param  list<list<string>>  $chunks
     * @param  list<string>  $line
     */
    public static function accepts(array $chunks, array $line): bool
    {
        $last = array_pop($chunks);
        $tail = array_slice($line, -count($last));
        if ($tail !== $last) {
            return false;
        }

        return self::tiles($chunks, array_slice($line, 0, count($line) - count($last)));
    }

    private static function tiles(array $chunks, array $line): bool
    {
        if (! $chunks) {
            return ! $line;
        }
        foreach ($chunks as $i => $c) {
            if (array_slice($line, 0, count($c)) === $c) {
                $rest = $chunks;
                unset($rest[$i]);
                if (self::tiles(array_values($rest), array_slice($line, count($c)))) {
                    return true;
                }
            }
        }

        return false;
    }
}
