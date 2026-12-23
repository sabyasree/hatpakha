<?php

namespace App\Support;

/**
 * Printable tracing and script practice sheets for children (USA and India): the English alphabet with a page for each
 * letter, numbers 1 to 20, pre-writing lines, the Hindi varnamala and the Bengali alphabet (one page in English for
 * parents abroad, one in Bengali). Every sheet is drawn in the reader's browser (resources/js/tools/trace-page.js; the
 * rules in trace.js, checked by tests/js/trace.check.mjs) and printed with the Print button; the options (which letters,
 * lines to a page, guide lines, paper) are on the page, never in the address.
 *
 * A page's own words (title, lead, steps, guide, questions) are in resources/trace/{slug}.php; the 26 letter pages share
 * one file, resources/trace/letters.php, with each letter's own text. No paragraph is used on two pages (D432).
 * The English letters and numerals are the site's own stroke letters; Devanagari is drawn in the reader's own system
 * font (the site ships no Devanagari font, and none is added); Bengali in the site's Anek Bangla.
 * No cursive: the site has no school-cursive font (D393).
 */
final class TracingSheets
{
    public const ALPHABET = 'alphabet-tracing-worksheets';

    public const NUMBERS = 'number-tracing-worksheets';

    public const PREWRITING = 'pre-writing-worksheets';

    public const CUTTING = 'cutting-practice-worksheets';

    public const HINDI = 'hindi-varnamala-worksheets';

    public const BENGALI_EN = 'bengali-alphabet-worksheets';

    public const BENGALI_BN = 'bangla-bornomala-worksheet';

    /** The set pages: slug => what kind of sheet the page script draws. */
    public const KIND = [
        self::ALPHABET => 'latin',
        self::NUMBERS => 'numbers',
        self::PREWRITING => 'pattern',
        self::CUTTING => 'pattern',
        self::HINDI => 'font',
        self::BENGALI_EN => 'font',
        self::BENGALI_BN => 'font',
    ];

    /** Devanagari is drawn in whatever the reader's device has; these are the usual ones, best first. */
    public const DEVANAGARI_FONT = "'Noto Sans Devanagari', 'Kohinoor Devanagari', 'Nirmala UI', 'Devanagari Sangam MN', 'Mangal', 'Lohit Devanagari', 'FreeSans', sans-serif";

    public const BENGALI_FONT = "'Anek Bangla', 'Noto Sans Bengali', 'Kohinoor Bangla', 'Nirmala UI', 'Vrinda', sans-serif";

    /** The conjuncts of the Bengali starter set, picked from the site's own list (database/content/learn-bengali.php). */
    public const JUKTA_START = ['ক্ষ', 'ঙ্গ', 'ঞ্চ', 'ন্দ', 'ন্ত', 'স্ত', 'ত্র', 'প্র', 'ক্ত', 'ল্প', 'ন্ন', 'জ্ঞ', 'ষ্ট', 'ম্ব', 'শ্চ', 'স্ব', 'দ্ধ', 'চ্ছ', 'ত্ত', 'ন্ধ', 'গ্র', 'স্থ', 'ঙ্ক', 'ল্ল'];

    public const BN_DIGITS = ['০' => 'শূন্য', '১' => 'এক', '২' => 'দুই', '৩' => 'তিন', '৪' => 'চার', '৫' => 'পাঁচ', '৬' => 'ছয়', '৭' => 'সাত', '৮' => 'আট', '৯' => 'নয়'];

    private const BN_DIGIT_SAY = ['shunno', 'ek', 'dui', 'tin', 'char', 'panch', 'chhoy', 'sat', 'at', 'noy'];

    public static function letters(): array
    {
        return range('a', 'z');
    }

    public static function letterSlug(string $letter): string
    {
        return 'letter-'.strtolower($letter).'-tracing-worksheet';
    }

    /** /number-1-worksheet/ … /number-10-worksheet/ */
    public static function numberSlug(int $n): string
    {
        return 'number-'.$n.'-worksheet';
    }

    /** Every address these pages own (the set pages, the 26 letter pages, the 10 number pages), so a piece can never take one (Post::saving). */
    public static function reservedSlugs(): array
    {
        return [...array_keys(self::KIND), ...array_map(fn ($l) => self::letterSlug($l), self::letters()), ...array_map(fn ($n) => self::numberSlug($n), range(1, 10))];
    }

    public static function url(string $slug): string
    {
        return Url::to('/'.$slug);
    }

    public static function sitemapUrls(): array
    {
        return array_map(fn ($s) => self::url($s), self::reservedSlugs());
    }

    /** A set page's own words. */
    public static function load(string $slug): array
    {
        return ['slug' => $slug] + require resource_path('trace/'.$slug.'.php');
    }

    /** Every letter's own text: 'A' => ['cap', 'small', 'sound', 'words', 'ends', 'tip' => [question, answer]]. */
    public static function letterData(): array
    {
        static $data = null;

        return $data ??= require resource_path('trace/letters.php');
    }

    /** One letter page's words, built from that letter's own text, in the shape of a set page's file. */
    public static function letterPage(string $letter): array
    {
        $U = strtoupper($letter);
        $l = strtolower($letter);
        $d = self::letterData()[$U];
        $words = implode(', ', $d['words']);

        return [
            'slug' => self::letterSlug($letter),
            'letter' => $U,
            'title' => "Letter $U Tracing Worksheet for Preschool: Free Printable",
            'description' => "Free printable letter $U worksheets for preschool: trace capital $U and small $l, find and circle the letter, then write it alone. With ".implode(', ', array_slice($d['trace'], 0, 3)).'.',
            'h1' => "Letter $U Tracing Worksheet",
            'h1More' => "Letter $U Worksheets for Preschool: Trace, Find and Write",
            'lead' => "Three letter $U worksheets to print: dotted $U and $l to trace on handwriting lines, a sheet to find and circle every $U, and a sheet to write it alone. ".$d['lead'],
            'sheets' => [
                'trace' => ["Trace $U", "A large $U$l, dotted letters to trace, empty lines"],
                'find' => ["Find $U", "Circle every $U and $l among other letters"],
                'write' => ["Write $U", 'One model on each line, the rest for the child'],
            ],
            'steps' => [[null, [
                "Tick the letter $U sheets you want: trace, find and circle, write alone. Choose capital $U, small $l, or both.",
                "Set the lines to a page for $U: fewer lines give bigger letters for a first try.",
                "Leave the word line on to add {$d['trace'][0]}, {$d['trace'][1]} and {$d['trace'][2]} in dotted letters, then press Print for the $U pages.",
            ]]],
            'guideTitle' => "How to write the letter $U",
            'guide' => [
                ["Capital $U", $d['cap']],
                ["Small $l", $d['small']],
                ["The sound of $U", $d['sound']],
            ],
            'faq' => [
                ["How do you write a capital $U?", $d['cap']],
                ["How do you write a small $l?", $d['small']],
                ["What words start with $U for a child to trace?", $d['ends'] ?? "Short words a child already says are best: $words. The word line on the sheet prints the first few of them in dotted letters after the rows of $U and $l."],
                ["What sound does the letter $U make?", $d['sound']],
                $d['tip'],
            ],
        ];
    }

    /**
     * The catalogue, for the children's landing page and the hubs: one entry per set page and one for the letter pages
     * (the 26 addresses are in 'pages'). thumb is a small code-drawn SVG (see thumb()).
     *
     * @return list<array{slug: string, title: string, blurb: string, group: string, ages: string, country: string, thumb: string}>
     */
    public static function pages(): array
    {
        $out = [
            ['slug' => self::ALPHABET, 'title' => 'Alphabet tracing A to Z', 'blurb' => 'Capital and small letters in dots on three handwriting lines, a letter to a page or the whole alphabet.', 'group' => 'Tracing and handwriting', 'ages' => '3-6', 'country' => 'both', 'thumb' => self::thumb('Aa')],
            ['slug' => self::NUMBERS, 'title' => 'Number tracing 1 to 20', 'blurb' => 'Each numeral with its counting dots and its number word to trace.', 'group' => 'Tracing and handwriting', 'ages' => '3-6', 'country' => 'both', 'thumb' => self::thumb('12')],
            ['slug' => self::PREWRITING, 'title' => 'Pre-writing lines and patterns', 'blurb' => 'Standing, sleeping and slanting lines, curves, zigzags, waves, loops and circles to trace.', 'group' => 'Tracing and handwriting', 'ages' => '2-4', 'country' => 'both', 'thumb' => self::thumb(null)],
            ['slug' => self::CUTTING, 'title' => 'Cutting practice', 'blurb' => 'Dashed straight, zigzag, wavy and curved lines to cut along with child scissors.', 'group' => 'Tracing and handwriting', 'ages' => '3-5', 'country' => 'both', 'thumb' => self::thumb(null)],
            ['slug' => self::HINDI, 'title' => 'Hindi varnamala: swar, vyanjan, matra', 'blurb' => 'अ to अः and क to ज्ञ in dotted letters, with matra and barakhadi rows.', 'group' => 'Hindi and Bengali', 'ages' => '4-8', 'country' => 'in', 'thumb' => self::thumb('अ', self::DEVANAGARI_FONT)],
            ['slug' => self::BENGALI_EN, 'title' => 'Bengali alphabet tracing', 'blurb' => 'Vowels, consonants, numbers ০ to ৯ and first conjuncts, with the English reading of each letter.', 'group' => 'Hindi and Bengali', 'ages' => '4-8', 'country' => 'both', 'thumb' => self::thumb('অ', self::BENGALI_FONT)],
            ['slug' => self::BENGALI_BN, 'title' => 'বাংলা বর্ণমালা লেখার পাতা', 'blurb' => 'স্বরবর্ণ, ব্যঞ্জনবর্ণ, সংখ্যা আর যুক্তাক্ষর বোলানোর পাতা।', 'group' => 'Hindi and Bengali', 'ages' => '4-8', 'country' => 'in', 'thumb' => self::thumb('ক', self::BENGALI_FONT)],
        ];
        foreach (self::letters() as $l) {
            $U = strtoupper($l);
            $out[] = ['slug' => self::letterSlug($l), 'title' => "Letter $U worksheets", 'blurb' => "Trace capital $U and small $l, find and circle the letter, write it alone.", 'group' => 'Letter pages', 'ages' => '3-6', 'country' => 'both', 'thumb' => self::thumb($U.$l)];
        }
        foreach (range(1, 10) as $n) {
            $out[] = ['slug' => self::numberSlug($n), 'title' => "Number $n worksheets", 'blurb' => "Trace $n and its name, find the numeral, circle $n shapes, fill a ten frame.", 'group' => 'Number pages', 'ages' => '3-6', 'country' => 'both', 'thumb' => self::thumb((string) $n)];
        }

        return $out;
    }

    /**
     * A small line drawing of a sheet (84 x 63, navy on white by currentColor): three handwriting lines with the text in
     * dotted outline, or, with no text, a dotted zigzag and wave. Static markup, safe to print with {!! !!}.
     */
    public static function thumb(?string $text, string $font = "'Anek Bangla', system-ui, sans-serif"): string
    {
        $lines = '<path d="M8 17H76M8 47H76" stroke="currentColor" stroke-width="1" opacity=".55"/><path d="M8 32H76" stroke="currentColor" stroke-width="1" stroke-dasharray="3 3" opacity=".55"/>';
        $body = $text === null
            ? '<path d="M10 28L20 14L30 28L40 14L50 28L60 14L70 28" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="1 3.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M10 44C16 34 24 34 30 44S44 54 50 44S64 34 70 44" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="1 3.4" stroke-linecap="round"/>'
            : '<text x="42" y="47" text-anchor="middle" font-family="'.e($font).'" font-size="36" font-weight="600" fill="none" stroke="currentColor" stroke-width="1.3" stroke-dasharray="1.6 1.8" stroke-linecap="round">'.e($text).'</text>';

        return '<svg viewBox="0 0 84 63" width="84" height="63" aria-hidden="true">'.($text === null ? '' : $lines).$body.'</svg>';
    }

    /** Each number's own text, 1 to 10 (resources/trace/numbers.php): n => ['lead', 'how', 'count', 'tip' => [question, answer]]. */
    public static function numberData(): array
    {
        static $data = null;

        return $data ??= require resource_path('trace/numbers.php');
    }

    /** One number page's words, built from that number's own text, in the shape of a set page's file. */
    public static function numberPage(int $n): array
    {
        $d = self::numberData()[$n];
        $w = self::NUMBER_WORDS[$n];
        $W = ucfirst($w);
        $left = 10 - $n;
        $before = $n === 1 ? 'Nothing you can count comes before 1: zero means none.' : self::NUMBER_WORDS[$n - 1].' ('.($n - 1).') comes just before '.$w.'.';

        return [
            'slug' => self::numberSlug($n),
            'number' => $n,
            'title' => "Number $n Worksheet for Preschool: Trace and Count",
            'description' => "Free printable number $n worksheets for preschool: trace $n and the word $w, find and circle the numeral, circle $n shapes and fill a ten frame.",
            'h1' => "Number $n Worksheet",
            'h1More' => "Number $n Worksheets for Preschool: Trace, Count and Ten Frame",
            'lead' => "Two number $n worksheets to print: one to trace the numeral $n and the word $w, one to find $n, circle $n shapes and fill a ten frame. ".$d['lead'],
            'teaches' => "Writing the numeral $n and counting to $w",
            'sheets' => [
                'trace' => ["Trace $n", "A large $n with $n ".($n === 1 ? 'dot' : 'dots').", dotted numerals and the word $w"],
                'count' => ["Count to $n", "Find the numeral, circle $n shapes, a ten frame"],
            ],
            'steps' => [[null, [
                "Tick the number $n sheets you want: the tracing sheet, the counting sheet, or both.",
                "For the $n tracing sheet, set the lines to a page and how many stay empty; the word $w gets a dotted line of its own.",
                "Choose Letter or A4 and press Print to get the $w pages.",
            ]]],
            'guideTitle' => "Teaching the number $n",
            'guide' => [
                ["How to write $n", $d['how']],
                ["Where children see $w", $d['count']],
                ["$W in the ten frame", $n === 10
                    ? 'Ten dots fill the ten frame completely: both rows of five, with no box left empty. A full frame is what "ten" looks like, and it is the picture children later use for 20, 30 and every other ten.'
                    : "A ten frame is two rows of five boxes. The counting sheet shows one frame with $n ".($n === 1 ? 'dot' : 'dots')." and one empty frame for the child to fill. With $n in, $left ".($left === 1 ? 'box stays' : 'boxes stay')." empty, which shows that $n and $left make ten."],
            ],
            'faq' => [
                ["How do you write the number $n?", $d['how']],
                ["What is on the number $n worksheets?", "The tracing sheet has a large $n to look at, $n counting ".($n === 1 ? 'dot' : 'dots').", rows of dotted $n to trace, a dotted line of the word $w and empty lines. The counting sheet asks the child to circle every $n in rows of numerals, to circle $n shapes in each row of twelve, and to draw $n ".($n === 1 ? 'dot' : 'dots').' in an empty ten frame.'],
                ["What comes before and after $n?", ucfirst($before).' '.ucfirst(self::NUMBER_WORDS[$n + 1]).' ('.($n + 1).") comes just after it. Counting on from $n, and back from it, is worth a minute before the pencil comes out."],
                ["What can a child count to learn $w?", $d['count']],
                $d['tip'],
            ],
        ];
    }

    public const NUMBER_WORDS = [1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven'];

    /** The Hindi letters, signs and words (resources/trace/hindi.php). */
    public static function hindi(): array
    {
        static $data = null;

        return $data ??= require resource_path('trace/hindi.php');
    }

    /** The Bengali sets, from the site's own alphabet (database/content/bornomala.php) and conjunct list. */
    public static function bengali(): array
    {
        static $sets = null;
        if ($sets !== null) {
            return $sets;
        }
        $sounds = \App\Support\LearnCourse::data()['sounds_en'];
        $say = $sounds['vowels'] + $sounds['consonants'];
        $letters = array_values(array_filter(require database_path('content/bornomala.php'), fn ($r) => $r[0] !== 'ঁ'));   // the chandrabindu sits on another letter; it is practised in a word
        $item = fn ($r) => ['t' => $r[0], 'word' => $r[1], 'roman' => $say[$r[0]][0] ?? null];
        $rows = array_column((require database_path('content/learn-bengali.php'))['juktakkhor']['rows'], null, 0);

        return $sets = [
            'swar' => array_map($item, array_slice($letters, 0, 11)),
            'byanjan' => array_map($item, array_slice($letters, 11)),
            'number' => array_map(fn ($d, $w, $i) => ['t' => (string) $d, 'word' => $w, 'roman' => self::BN_DIGIT_SAY[$i]], array_keys(self::BN_DIGITS), array_values(self::BN_DIGITS), range(0, 9)),
            'jukta' => array_map(fn ($j) => ['t' => $j, 'word' => $rows[$j][2][0], 'made' => $rows[$j][1]], self::JUKTA_START),
        ];
    }

    /**
     * What the page script needs (the JSON block on the page): the kind of sheet, the sets with their items, and the
     * words printed on the sheet. Nothing here comes from a reader.
     */
    public static function forScript(string $slug, ?string $letter = null, ?int $number = null): array
    {
        if ($letter !== null) {
            $U = strtoupper($letter);
            $d = self::letterData()[$U];

            return ['kind' => 'latin', 'lang' => 'en', 'key' => 'letter', 'only' => $U, 'kick' => 'Letter '.$U,
                'sets' => [['key' => 'az', 'label' => 'A to Z', 'items' => [['t' => $U, 'word' => $d['trace']]]]]];
        }
        if ($number !== null) {
            return ['kind' => 'numbers', 'lang' => 'en', 'key' => 'number', 'only' => (string) $number, 'kick' => 'Number '.$number,
                'sets' => [['key' => 'n', 'label' => (string) $number, 'items' => [['t' => (string) $number]]]]];
        }
        if ($slug === self::CUTTING) {
            return ['kind' => 'pattern', 'cut' => true, 'lang' => 'en', 'key' => 'cutting', 'kick' => 'Cutting practice', 'patterns' => self::CUTS];
        }
        $kind = self::KIND[$slug];
        if ($kind === 'latin') {
            $data = self::letterData();

            return ['kind' => 'latin', 'lang' => 'en', 'key' => 'alphabet', 'kick' => 'Alphabet tracing',
                'sets' => [['key' => 'az', 'label' => 'A to Z', 'title' => 'Alphabet A to Z', 'items' => array_map(fn ($U) => ['t' => $U, 'word' => $data[$U]['trace']], array_keys($data))]]];
        }
        if ($kind === 'numbers') {
            return ['kind' => 'numbers', 'lang' => 'en', 'key' => 'numbers', 'kick' => 'Number tracing',
                'sets' => array_map(fn ($r) => ['key' => $r[0].'-'.$r[1], 'label' => $r[0].' to '.$r[1], 'title' => 'Numbers '.$r[0].' to '.$r[1], 'items' => array_map(fn ($n) => ['t' => (string) $n], range($r[0], $r[1]))], [[1, 10], [11, 20], [1, 20]])];
        }
        if ($kind === 'pattern') {
            return ['kind' => 'pattern', 'lang' => 'en', 'key' => 'prewriting', 'kick' => 'Pre-writing', 'patterns' => self::PATTERNS];
        }
        if ($slug === self::HINDI) {
            $h = self::hindi();
            $letter = fn ($r) => ['t' => $r[0], 'roman' => $r[1], 'word' => $r[2]];
            $bar = array_map(fn ($r) => ['t' => $r[0], 'roman' => $r[1], 'cells' => array_map(fn ($m) => $r[0].$m, $h['barakhadi'])], array_slice($h['vyanjan'], 0, 33));

            return ['kind' => 'font', 'lang' => 'en', 'key' => 'hindi', 'kick' => 'Hindi varnamala', 'font' => self::DEVANAGARI_FONT, 'weight' => 500, 'sample' => 'क', 'script' => 'hi',
                'sets' => [
                    ['key' => 'swar', 'label' => 'Swar', 'title' => 'Swar', 'items' => array_map($letter, $h['swar'])],
                    ['key' => 'vyanjan', 'label' => 'Vyanjan', 'title' => 'Vyanjan', 'items' => array_map($letter, $h['vyanjan'])],
                    ['key' => 'matra', 'label' => 'Matra', 'title' => 'Matra', 'items' => array_map(fn ($r) => ['t' => 'क'.$r[0], 'roman' => $r[1], 'word' => $r[3], 'name' => $r[2]], $h['matra'])],
                    ['key' => 'barakhadi', 'label' => 'Barakhadi', 'title' => 'Barakhadi', 'table' => true, 'items' => $bar],
                ]];
        }
        $b = self::bengali();
        $bn = $slug === self::BENGALI_BN;
        $set = fn ($key, $en, $name) => ['key' => $key, 'label' => $bn ? $name : $en, 'title' => $bn ? $name : $en, 'items' => array_map(fn ($it) => $bn ? array_diff_key($it, ['roman' => 1]) : $it, $b[$key])];

        return ['kind' => 'font', 'lang' => $bn ? 'bn' : 'en', 'key' => $bn ? 'bangla' : 'bengali', 'kick' => $bn ? 'বাংলা বর্ণমালা' : 'Bengali alphabet', 'font' => self::BENGALI_FONT, 'weight' => 500, 'sample' => 'ক', 'script' => 'bn',
            'sets' => [$set('swar', 'Vowels', 'স্বরবর্ণ'), $set('byanjan', 'Consonants', 'ব্যঞ্জনবর্ণ'), $set('number', 'Numbers', 'সংখ্যা'), $set('jukta', 'Conjuncts', 'যুক্তাক্ষর')]];
    }

    /** D471: the lines to a page in a full pack (the page's own starting value). */
    public const PACK_LINES = 6;

    /** D471: the set page whose full pack a tracing page offers: its own, or the alphabet's or the numbers' for a letter or number page. */
    public static function packFor(string $slug): ?string
    {
        if (isset(self::KIND[$slug])) {
            return $slug;
        }
        if (preg_match('/^letter-[a-z]-tracing-worksheet$/', $slug)) {
            return self::ALPHABET;
        }

        return preg_match('/^number-(?:[1-9]|10)-worksheet$/', $slug) ? self::NUMBERS : null;
    }

    /**
     * D471: the full pack of a set page (for a subscriber of the printables list): everything the page's own chooser
     * offers, one sheet each, in one print job. Nothing is added to what the page can draw: the script gets the same
     * letters (forScript) with 'pack' set, and draws each once with the page's starting options.
     *
     * @return array{name: string, title: string, what: string, count: int, lang: string}|null
     */
    public static function pack(string $slug): ?array
    {
        if (! isset(self::KIND[$slug])) {
            return null;
        }
        $n = self::packCount($slug);
        $b = self::bengali();
        [$name, $what] = match ($slug) {
            self::ALPHABET => ['Alphabet tracing', 'Every letter from A to Z, capital and small, each on a tracing sheet of its own.'],
            self::NUMBERS => ['Number tracing', 'Every number from 1 to 20, each on a tracing sheet of its own with its counting dots and its name.'],
            self::PREWRITING => ['Pre-writing lines', 'All '.count(self::PATTERNS).' patterns, from standing lines to circles, each on a sheet of its own.'],
            self::CUTTING => ['Cutting practice', 'All '.count(self::CUTS).' kinds of line to cut along, each on a sheet of its own.'],
            self::HINDI => ['Hindi varnamala', 'Every swar, vyanjan and matra on a tracing sheet of its own, then the barakhadi rows.'],
            self::BENGALI_EN => ['Bengali alphabet', 'All '.count($b['swar']).' vowels, '.count($b['byanjan']).' consonants, the numbers ০ to ৯ and '.count($b['jukta']).' first conjuncts, each on a tracing sheet of its own.'],
            self::BENGALI_BN => ['বাংলা বর্ণমালা', 'সব স্বরবর্ণ, ব্যঞ্জনবর্ণ, সংখ্যা আর যুক্তাক্ষর: প্রতিটির জন্য আলাদা একটি বোলানোর পাতা।'],
        };

        return ['name' => $name, 'title' => self::load($slug)['h1'], 'what' => $what, 'count' => $n, 'lang' => $slug === self::BENGALI_BN ? 'bn' : 'en'];
    }

    /** D471: how many sheets the pack holds: one for each different item of the page's sets, and a table set (barakhadi) as rows, PACK_LINES to a page. */
    public static function packCount(string $slug): int
    {
        $d = self::forScript($slug);
        if ($d['kind'] === 'pattern') {
            return count($d['patterns']);
        }
        $seen = [];
        $n = 0;
        foreach ($d['sets'] as $set) {
            if (! empty($set['table'])) {
                $n += (int) ceil(count($set['items']) / self::PACK_LINES);

                continue;
            }
            foreach ($set['items'] as $it) {
                $seen[$it['t']] = true;
            }
        }

        return $n + count($seen);
    }

    /** The cutting lines, easiest first: key => [name on the sheet, null, what the child does]. Keys are patterns of trace.js. */
    public const CUTS = [
        'snips' => ['Snips', null, 'Snip each short line: one squeeze of the scissors for each.'],
        'cutstraight' => ['Straight lines', null, 'Cut along the dashed line, from the scissors to the dot.'],
        'cutzigzag' => ['Zigzag lines', null, 'Cut along the zigzag. Stop at each corner and turn the paper.'],
        'cutwaves' => ['Wavy lines', null, 'Cut along the wave. Turn the paper slowly as you go.'],
        'cutcurves' => ['Curved lines', null, 'Cut over each hill. The hand that holds the paper does the turning.'],
    ];

    /** The pre-writing patterns, in teaching order: key => [name on the sheet, the Indian classroom name or null, what the hand does]. */
    public const PATTERNS = [
        'standing' => ['Standing lines', 'Standing line', 'Start at the dot and pull straight down.'],
        'sleeping' => ['Sleeping lines', 'Sleeping line', 'Start at the dot and go across, left to right.'],
        'slanting' => ['Slanting lines', 'Slanting line', 'Start at the dot at the top and slide down.'],
        'curves' => ['Curves', null, 'Start at the dot and follow the curve round.'],
        'zigzag' => ['Zigzags', null, 'Down and up, down and up, without lifting the pencil.'],
        'waves' => ['Waves', null, 'Ride the wave up and down, all the way across.'],
        'loops' => ['Loops', null, 'Loop round and round, all the way across.'],
        'circles' => ['Circles', null, 'Start at the dot on top and go round to the left.'],
    ];
}
