<?php

namespace App\Support;

/**
 * D359 "Your name in Bengali" (owner, 2026-12-01: engage readers from all over the world). An English-letter name →
 * Bengali script. Common names come from a hand-written list (the spelling Bengali papers use); any other name is
 * spelt by sound with simple rules and shown as "our best guess", with a few other spellings to pick from.
 * No AI, nothing stored: the name only lives in the page address.
 */
final class NameScript
{
    public const MAX = 40;

    /** Common names, spelt the way Bengali newspapers and books write them. Lower-case English => Bengali. */
    public const NAMES = [
        // English and European
        'emma' => 'এমা', 'olivia' => 'অলিভিয়া', 'ava' => 'এভা', 'sophia' => 'সোফিয়া', 'sofia' => 'সোফিয়া', 'isabella' => 'ইসাবেলা',
        'mia' => 'মিয়া', 'amelia' => 'অ্যামেলিয়া', 'harper' => 'হার্পার', 'evelyn' => 'এভলিন', 'abigail' => 'অ্যাবিগেল', 'emily' => 'এমিলি',
        'elizabeth' => 'এলিজাবেথ', 'ella' => 'এলা', 'grace' => 'গ্রেস', 'chloe' => 'ক্লোয়ি', 'lily' => 'লিলি', 'hannah' => 'হ্যানা',
        'sarah' => 'সারা', 'sara' => 'সারা', 'anna' => 'অ্যানা', 'alice' => 'অ্যালিস', 'charlotte' => 'শার্লট', 'lucy' => 'লুসি', 'zoe' => 'জোয়ি',
        'jessica' => 'জেসিকা', 'laura' => 'লরা', 'maria' => 'মারিয়া', 'rachel' => 'রেচেল', 'rebecca' => 'রেবেকা', 'natalie' => 'ন্যাটালি',
        'victoria' => 'ভিক্টোরিয়া', 'julia' => 'জুলিয়া', 'nina' => 'নিনা', 'rose' => 'রোজ', 'ruby' => 'রুবি', 'kate' => 'কেট', 'katie' => 'কেটি',
        'jennifer' => 'জেনিফার', 'linda' => 'লিন্ডা', 'susan' => 'সুজান', 'mary' => 'মেরি', 'patricia' => 'প্যাট্রিশিয়া', 'karen' => 'ক্যারেন',
        'nancy' => 'ন্যান্সি', 'lisa' => 'লিসা', 'amy' => 'এমি', 'megan' => 'মেগান', 'ashley' => 'অ্যাশলি', 'taylor' => 'টেলর',
        'madison' => 'ম্যাডিসন', 'layla' => 'লায়লা', 'nora' => 'নোরা', 'hazel' => 'হেজেল', 'luna' => 'লুনা', 'stella' => 'স্টেলা',
        'clara' => 'ক্লারা', 'daisy' => 'ডেইজি', 'ivy' => 'আইভি', 'jasmine' => 'জেসমিন', 'leah' => 'লিয়া', 'eva' => 'ইভা', 'helen' => 'হেলেন',
        'diana' => 'ডায়ানা', 'emilia' => 'এমিলিয়া', 'isla' => 'আইলা', 'freya' => 'ফ্রেয়া', 'poppy' => 'পপি', 'holly' => 'হলি',
        'liam' => 'লিয়াম', 'noah' => 'নোয়া', 'oliver' => 'অলিভার', 'james' => 'জেমস', 'william' => 'উইলিয়াম', 'benjamin' => 'বেঞ্জামিন',
        'lucas' => 'লুকাস', 'henry' => 'হেনরি', 'alexander' => 'আলেকজান্ডার', 'alex' => 'অ্যালেক্স', 'jack' => 'জ্যাক', 'daniel' => 'ড্যানিয়েল',
        'michael' => 'মাইকেল', 'david' => 'ডেভিড', 'john' => 'জন', 'joseph' => 'জোসেফ', 'thomas' => 'টমাস', 'george' => 'জর্জ',
        'harry' => 'হ্যারি', 'charlie' => 'চার্লি', 'ethan' => 'ইথান', 'mason' => 'মেসন', 'logan' => 'লোগান', 'jacob' => 'জেকব',
        'samuel' => 'স্যামুয়েল', 'sam' => 'স্যাম', 'adam' => 'অ্যাডাম', 'peter' => 'পিটার', 'paul' => 'পল', 'mark' => 'মার্ক',
        'matthew' => 'ম্যাথু', 'andrew' => 'অ্যান্ড্রু', 'robert' => 'রবার্ট', 'richard' => 'রিচার্ড', 'chris' => 'ক্রিস',
        'christopher' => 'ক্রিস্টোফার', 'tom' => 'টম', 'max' => 'ম্যাক্স', 'leo' => 'লিও', 'oscar' => 'অস্কার', 'arthur' => 'আর্থার',
        'edward' => 'এডওয়ার্ড', 'ryan' => 'রায়ান', 'kevin' => 'কেভিন', 'brian' => 'ব্রায়ান', 'steven' => 'স্টিভেন', 'anthony' => 'অ্যান্থনি',
        'luke' => 'লুক', 'nathan' => 'নাথান', 'aaron' => 'অ্যারন', 'isaac' => 'আইজ্যাক', 'owen' => 'ওয়েন', 'jordan' => 'জর্ডান',
        'tyler' => 'টাইলার', 'jason' => 'জেসন', 'eric' => 'এরিক', 'simon' => 'সাইমন', 'martin' => 'মার্টিন', 'frank' => 'ফ্র্যাঙ্ক',
        'carlos' => 'কার্লোস', 'jose' => 'হোসে', 'juan' => 'হুয়ান', 'luis' => 'লুইস', 'pablo' => 'পাবলো', 'marco' => 'মার্কো',
        // Arabic, Persian and Muslim names
        'ali' => 'আলি', 'omar' => 'ওমর', 'yusuf' => 'ইউসুফ', 'ibrahim' => 'ইব্রাহিম', 'ahmed' => 'আহমেদ', 'ahmad' => 'আহমদ',
        'mohammed' => 'মোহাম্মদ', 'muhammad' => 'মুহাম্মদ', 'mohammad' => 'মোহাম্মদ', 'fatima' => 'ফাতিমা', 'aisha' => 'আয়েশা',
        'ayesha' => 'আয়েশা', 'zara' => 'জারা', 'maryam' => 'মরিয়ম', 'hassan' => 'হাসান', 'hasan' => 'হাসান', 'hussain' => 'হুসেন',
        'noor' => 'নূর', 'nur' => 'নূর', 'amir' => 'আমির', 'imran' => 'ইমরান', 'karim' => 'করিম', 'rahim' => 'রহিম', 'salma' => 'সালমা',
        'nadia' => 'নাদিয়া', 'farhan' => 'ফারহান', 'tariq' => 'তারিক', 'zainab' => 'জয়নব', 'khadija' => 'খাদিজা', 'yasmin' => 'ইয়াসমিন',
        'rumi' => 'রুমি', 'nasreen' => 'নাসরিন', 'shahid' => 'শহিদ', 'rafiq' => 'রফিক', 'sadia' => 'সাদিয়া', 'tanvir' => 'তানভীর',
        // Indian and Bengali names
        'aarav' => 'আরভ', 'arjun' => 'অর্জুন', 'rohan' => 'রোহন', 'rahul' => 'রাহুল', 'aditya' => 'আদিত্য', 'vivaan' => 'বিভান',
        'krishna' => 'কৃষ্ণ', 'ravi' => 'রবি', 'vikram' => 'বিক্রম', 'ankit' => 'অঙ্কিত', 'amit' => 'অমিত', 'sanjay' => 'সঞ্জয়',
        'raj' => 'রাজ', 'karan' => 'করণ', 'ishaan' => 'ঈশান', 'ishan' => 'ঈশান', 'dev' => 'দেব', 'anika' => 'অনিকা', 'ananya' => 'অনন্যা',
        'priya' => 'প্রিয়া', 'diya' => 'দিয়া', 'isha' => 'ঈশা', 'kavya' => 'কাব্য', 'riya' => 'রিয়া', 'ria' => 'রিয়া', 'neha' => 'নেহা',
        'pooja' => 'পূজা', 'puja' => 'পূজা', 'shreya' => 'শ্রেয়া', 'sneha' => 'স্নেহা', 'anjali' => 'অঞ্জলি', 'divya' => 'দিব্যা',
        'meera' => 'মীরা', 'mira' => 'মীরা', 'sita' => 'সীতা', 'radha' => 'রাধা', 'lakshmi' => 'লক্ষ্মী', 'durga' => 'দুর্গা', 'rani' => 'রানি',
        'tara' => 'তারা', 'maya' => 'মায়া', 'nisha' => 'নিশা', 'asha' => 'আশা', 'aditi' => 'অদিতি', 'arnab' => 'অর্ণব', 'sourav' => 'সৌরভ',
        'saurav' => 'সৌরভ', 'soumya' => 'সৌম্য', 'rupa' => 'রূপা', 'tanmoy' => 'তন্ময়', 'subhash' => 'সুভাষ', 'abhishek' => 'অভিষেক',
        'aishwarya' => 'ঐশ্বর্য', 'deepika' => 'দীপিকা', 'ishita' => 'ঈশিতা', 'trisha' => 'তৃষা', 'sudipta' => 'সুদীপ্ত', 'sayan' => 'সায়ন',
        'ritwik' => 'ঋত্বিক', 'arijit' => 'অরিজিৎ', 'debashis' => 'দেবাশিস', 'partha' => 'পার্থ', 'subrata' => 'সুব্রত', 'suman' => 'সুমন',
        'moumita' => 'মৌমিতা', 'payel' => 'পায়েল', 'rina' => 'রিনা', 'mitali' => 'মিতালি', 'shilpa' => 'শিল্পা', 'swati' => 'স্বাতী',
        'ananda' => 'আনন্দ', 'anand' => 'আনন্দ', 'vijay' => 'বিজয়', 'suresh' => 'সুরেশ', 'ramesh' => 'রমেশ', 'ganesh' => 'গণেশ',
        'arya' => 'আর্য', 'aryan' => 'আরিয়ান', 'kabir' => 'কবীর', 'nikhil' => 'নিখিল', 'pranav' => 'প্রণব', 'siddharth' => 'সিদ্ধার্থ',
        'anushka' => 'অনুষ্কা', 'kiara' => 'কিয়ারা', 'sana' => 'সানা', 'tanvi' => 'তন্বী', 'avni' => 'অবনী', 'myra' => 'মাইরা',
    ];

    private const CONS = [
        'tch' => 'চ', 'chh' => 'ছ', 'sch' => 'শ', 'ch' => 'চ', 'sh' => 'শ', 'th' => 'থ', 'ph' => 'ফ', 'kh' => 'খ', 'gh' => 'ঘ', 'bh' => 'ভ',
        'dh' => 'ধ', 'jh' => 'ঝ', 'ck' => 'ক', 'b' => 'ব', 'c' => 'ক', 'd' => 'ড', 'f' => 'ফ', 'g' => 'গ', 'j' => 'জ', 'k' => 'ক', 'l' => 'ল',
        'm' => 'ম', 'n' => 'ন', 'p' => 'প', 'q' => 'ক', 'r' => 'র', 's' => 'স', 't' => 'ট', 'v' => 'ভ', 'x' => 'ক্স', 'z' => 'জ', 'h' => 'হ',
    ];

    /** a vowel sound => [standing alone, after a consonant] */
    private const VOW = [
        'a' => ['আ', 'া'], 'e' => ['এ', 'ে'], 'i' => ['ই', 'ি'], 'o' => ['ও', 'ো'], 'u' => ['উ', 'ু'], 'ai' => ['আই', 'াই'], 'ou' => ['ঔ', 'ৌ'],
        'oi' => ['অই', 'ই'], 'short' => ['অ', ''],
    ];

    /** What each Bengali letter sounds like, for the letter tiles. */
    private const SOUND = [
        'অ' => 'o', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'ee', 'উ' => 'u', 'ঊ' => 'oo', 'ঋ' => 'ri', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou',
        'া' => 'a', 'ি' => 'i', 'ী' => 'ee', 'ু' => 'u', 'ূ' => 'oo', 'ৃ' => 'ri', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou',
        'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng', 'চ' => 'ch', 'ছ' => 'chh', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n',
        'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n', 'ত' => 't (soft)', 'থ' => 'th', 'দ' => 'd (soft)', 'ধ' => 'dh', 'ন' => 'n',
        'প' => 'p', 'ফ' => 'f/ph', 'ব' => 'b', 'ভ' => 'bh (v)', 'ম' => 'm', 'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 'sh', 'ষ' => 'sh',
        'স' => 's', 'হ' => 'h', 'ড়' => 'r', 'ঢ়' => 'rh', 'য়' => 'y', 'ৎ' => 't', 'ং' => 'ng', 'ঃ' => 'h', 'ঁ' => 'nasal', '্' => 'joins', 'ঽ' => '',
    ];

    /** The cleaned-up name (letters, spaces, hyphens, apostrophes), or '' when nothing usable is left. */
    public static function clean(?string $name): string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', preg_replace("/[^A-Za-z '\\-]/", '', (string) $name)));

        return mb_substr($name, 0, self::MAX);
    }

    /**
     * @return array{bn: string, known: bool, tiles: list<array{0: string, 1: string, 2: bool}>, others: list<string>, notes: list<string>}|null
     */
    public static function write(?string $name): ?array
    {
        $name = self::clean($name);
        if ($name === '') {
            return null;
        }
        $words = preg_split('/[ \-]+/', strtolower(str_replace("'", '', $name)), -1, PREG_SPLIT_NO_EMPTY);
        $known = true;
        $bn = [];
        $guess = [];
        foreach ($words as $w) {
            $g = self::spell($w);
            $guess[] = $g;
            if (isset(self::NAMES[$w])) {
                $bn[] = self::NAMES[$w];
            } else {
                $bn[] = $g;
                $known = false;
            }
        }
        $main = implode(' ', $bn);
        $others = collect([implode(' ', $guess)])->merge($known ? [] : self::variants($main))->unique()->reject(fn ($v) => $v === $main || $v === '')->take(3)->values()->all();
        $notes = [];
        if (str_contains(strtolower($name), 'v')) {
            $notes[] = 'Bengali has no "v" of its own: it is written ভ (bh).';
        }
        if (str_contains(strtolower($name), 'z')) {
            $notes[] = 'Bengali has no "z" of its own: it is written জ (j).';
        }
        if (preg_match('/th/i', $name)) {
            $notes[] = 'English "th" is written থ (a breathy t).';
        }

        return ['bn' => $main, 'known' => $known, 'tiles' => self::tiles($main), 'others' => $others, 'notes' => $notes];
    }

    /** Spell one lower-case English word by sound. */
    public static function spell(string $w): string
    {
        $w = (string) preg_replace('/[^a-z]/', '', $w);
        if ($w === '') {
            return '';
        }
        // spelling that English readers do not hear
        $w = (string) preg_replace('/([bcdfgjklmnprstvz])\1/', '$1', $w);   // doubled consonants: emma → ema
        $w = (string) preg_replace('/(?<=[aeiou])h$/', '', $w);              // sarah, noah
        $w = (string) preg_replace('/(?<=[aeiou])h(?=[bcdfgjklmnpqrstvwxz])/', '', $w);   // ahmed keeps h before a vowel only
        $w = (string) preg_replace('/c(?=[eiy])/', 's', $w);                  // grace, lucy: a soft c is an s
        $magic = (bool) preg_match('/[aeiou][bcdfgklmnprstvz]e$/', $w) && strlen($w) > 3;
        if ($magic) {
            $w = substr($w, 0, -1);   // kate, mike: the e is silent and lengthens the vowel before
        }
        $w = (string) preg_replace('/y$/', 'i', $w);       // lily
        $w = (string) preg_replace('/ey$/', 'i', $w);      // casey (after the y rule, "ei")
        $w = (string) preg_replace('/ie$/', 'i', $w);      // annie
        $w = (string) preg_replace('/^y(?=[aeiou])/', 'Y', $w);   // a y that starts a word before a vowel is a consonant
        $w = (string) preg_replace('/(?<=[aeiou])y(?=[aeiou])/', 'Y', $w);   // maya
        $w = (string) preg_replace('/(?<=[bcdfgjklmnprstvwz])y/', 'i', $w);   // tyler → tiler (later read as "ai" only in a dictionary name)

        // read into sounds: consonants (with the next vowel) and vowels
        $units = [];
        $n = strlen($w);
        for ($i = 0; $i < $n;) {
            foreach (['aa' => 'a', 'ee' => 'i', 'oo' => 'u', 'ou' => 'ou', 'au' => 'short', 'ai' => 'ai', 'ay' => 'e', 'ei' => 'e', 'ea' => 'i', 'oa' => 'o', 'ue' => 'u', 'oi' => 'oi'] as $pat => $snd) {
                if (substr($w, $i, strlen($pat)) === $pat && ! ($pat === 'oa' && $i + 2 === $n)) {   // noa(h): o-a, not "oa" as in joan
                    $units[] = ['v', $snd];
                    $i += strlen($pat);

                    continue 2;
                }
            }
            $ch = $w[$i];
            if (str_contains('aeiou', $ch)) {
                $units[] = ['v', $ch];
                $i++;

                continue;
            }
            if ($ch === 'Y') {
                $units[] = ['y', 'য়'];
                $i++;

                continue;
            }
            if ($ch === 'w') {
                $units[] = ['w', ''];
                $i++;

                continue;
            }
            if (substr($w, $i, 2) === 'ng' && ($i + 2 === $n || ! str_contains('aeiou', $w[$i + 2]))) {
                $units[] = ['c', 'ং'];
                $i += 2;

                continue;
            }
            if ($ch === 'c' && isset($w[$i + 1]) && str_contains('eiy', $w[$i + 1])) {
                $units[] = ['c', 'স'];   // grace, lucy
                $i++;

                continue;
            }
            foreach (self::CONS as $pat => $b) {
                if (substr($w, $i, strlen($pat)) === $pat) {
                    $units[] = ['c', $b];
                    $i += strlen($pat);

                    continue 2;
                }
            }
            $i++;
        }

        // write the sounds out in Bengali
        $out = '';
        $prev = null;   // 'c' consonant waiting for its vowel, 'v' vowel, null start
        $skipY = false;
        $lastSound = null;
        $count = count($units);
        foreach ($units as $k => [$type, $val]) {
            $next = $units[$k + 1] ?? null;
            if ($type === 'w') {
                // w before a vowel: ওয়-; otherwise it sounds like u
                if ($next && $next[0] === 'v' && $prev === 'c') {
                    $out .= 'ো';   // kwame: কোয়া
                    $prev = 'w';

                    continue;
                }
                if ($next && $next[0] === 'v') {
                    $out .= $next[1] === 'i' ? 'উ' : 'ও';
                    $prev = $next[1] === 'i' ? 'v' : 'w';

                    continue;
                }
                $out .= $prev === 'c' ? 'ু' : 'উ';
                $prev = 'v';

                continue;
            }
            if ($type === 'y') {
                if ($prev === null && $next && $next[0] === 'v') {
                    // a word that starts with y: ইউ-, ইয়া-, ইয়ে-, ইয়ো-
                    $out .= 'ই';
                    $prev = 'v';
                    $skipY = true;

                    continue;
                }
                $out .= 'য়';
                $prev = 'c';

                continue;
            }
            if ($type === 'c') {
                if ($prev === 'c' && $val !== 'ং') {
                    $out .= '্';   // two consonants together are joined: st → স্ট, kr → ক্র
                }
                $out .= $val;
                $prev = $val === 'ং' ? 'v' : 'c';

                continue;
            }
            // a vowel
            $snd = $val;
            $last = $k === $count - 1;
            if ($snd === 'o' && $prev === 'c' && ! $last && $next && $next[0] === 'c' && (($units[$k + 2] ?? null) === null || ($units[$k + 2][0] ?? '') === 'c')) {
                $snd = 'short';   // tom, scott: a closed "o" is the letter's own sound
            }
            if ($magic && $k === $count - 2 && $snd === 'i') {
                $snd = 'ai';   // mike
            }
            if ($magic && $k === $count - 2 && $snd === 'a') {
                $snd = 'e';    // kate
            }
            if ($prev === 'w') {
                // after ওয়: a vowel sign on য়
                $out .= 'য়'.self::VOW[$snd][1];
                $prev = 'v';

                continue;
            }
            if ($prev === 'c') {
                $out .= self::VOW[$snd][1];
            } elseif ($prev === 'v' && ! empty($skipY) && $snd === 'u') {
                $out .= 'উ';   // yuki: ইউ
            } elseif ($prev === 'v' && (in_array($snd, ['a', 'e', 'o'], true) && (! empty($skipY) || in_array($lastSound, ['i', 'e'], true)) || $snd === 'a')) {
                $out .= 'য়'.self::VOW[$snd][1];   // mia, noah, diego, gabriel: a vowel after i/e (or any a) rides on য়
            } else {
                $out .= self::VOW[$snd][0];
            }
            $prev = 'v';
            $skipY = false;
            $lastSound = $snd;
        }

        return \Normalizer::normalize($out, \Normalizer::FORM_C) ?: $out;
    }

    /** Other common ways to write the same name: soft t/d, the English "a" of "Sam", a long ই. */
    private static function variants(string $bn): array
    {
        $v = [];
        if (preg_match('/[টড]/u', $bn)) {
            $v[] = strtr($bn, ['ট' => 'ত', 'ড' => 'দ']);
        }
        if (preg_match('/^([কখগঘচছজঝটঠডঢতথদধনপফবভমযরলশষসহ])া(?!ই)/u', $bn)) {
            $v[] = (string) preg_replace('/^([কখগঘচছজঝটঠডঢতথদধনপফবভমযরলশষসহ])া/u', '$1্যা', $bn);
        }
        if (str_starts_with($bn, 'আ')) {
            $v[] = 'অ্যা'.mb_substr($bn, 1);
        }

        return $v;
    }

    /** The letters one by one, each with its sound; vowel signs are marked (they never stand alone). @return list<array{0: string, 1: string, 2: bool}> */
    public static function tiles(string $bn): array
    {
        $bn = str_replace(["\u{09A1}\u{09BC}", "\u{09A2}\u{09BC}", "\u{09AF}\u{09BC}"], ["\u{09DC}", "\u{09DD}", "\u{09DF}"], \Normalizer::normalize($bn, \Normalizer::FORM_D) ?: $bn);
        $signs = ['া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', 'ো', 'ৌ', '্', 'ং', 'ঁ'];
        $tiles = [];
        foreach (mb_str_split($bn) as $ch) {
            if ($ch === ' ') {
                $tiles[] = [' ', '', false];

                continue;
            }
            if ($ch === "\u{09BC}") {
                continue;
            }
            $ch = strtr($ch, ["\u{09DC}" => 'ড়', "\u{09DD}" => 'ঢ়', "\u{09DF}" => 'য়']);
            $tiles[] = [$ch, self::SOUND[$ch] ?? '', in_array($ch, $signs, true)];
        }

        return $tiles;
    }

    /** "olibhiya": how the Bengali reads, in plain letters. */
    public static function sound(string $bn): string
    {
        return implode(' ', array_map(fn ($w) => str_replace('-', '', Transliterate::slug($w)), explode(' ', $bn)));
    }

    /** Names shown as examples on the page (all from the list). */
    public const POPULAR = ['Emma', 'Liam', 'Olivia', 'Noah', 'Sophia', 'James', 'Mia', 'Lucas', 'Aisha', 'Omar', 'Aarav', 'Priya', 'Ananya', 'Arjun', 'Fatima', 'Yusuf'];
}
