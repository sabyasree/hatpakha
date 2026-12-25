<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Serial;
use App\Seo\Seo;

/**
 * D436 (owner: "make sure all serials, episodes have high SEO, so people can find those in search"): what a serial's
 * page and each of its episodes are called in search results, and how each is described. Every episode gets its own
 * title and its own description, taken from the episode itself (desk episodes used to repeat the serial's logline).
 */
final class SerialSeo
{
    /** Room for a title before " | হাতপাখা" is added (docs/SEO.md §2: 60 characters where possible). */
    private const TITLE = 51;

    /** "রহস্য ধারাবাহিক গল্প": the serial's genre with what it is; a genre that already says so is not doubled. */
    public static function kind(Serial $s): string
    {
        $genre = trim((string) $s->genre);
        if ($genre === '') {
            return 'ধারাবাহিক গল্প';
        }
        if (str_contains($genre, 'ধারাবাহিক')) {
            return $genre;
        }

        return (str_ends_with($genre, 'গল্প') ? trim(mb_substr($genre, 0, -4)) : $genre).' ধারাবাহিক গল্প';
    }

    /** The serial's page: "কুয়াশার শহর: রহস্য ধারাবাহিক গল্প, সব পর্ব", shorter when the name is long. */
    public static function serialTitle(Serial $s): string
    {
        foreach ([$s->title.': '.self::kind($s).', সব পর্ব', $s->title.': '.self::kind($s), $s->title.': ধারাবাহিক গল্প'] as $t) {
            if (mb_strlen($t) <= self::TITLE) {
                return $t;
            }
        }

        return $s->title.' — ধারাবাহিক';
    }

    /** An episode: "কুয়াশার শহর পর্ব ৪: রাতের ট্রেন | রহস্য ধারাবাহিক গল্প", the ending dropped step by step when it runs long. */
    public static function episodeTitle(Post $p): string
    {
        $s = $p->serial;
        $no = 'পর্ব '.Bn::num((string) $p->episode_no);
        $own = \App\Ai\SerialWriter::ownTitle((string) $p->title, (string) $s->title);
        // a writer's episode titled only with the serial's name (or "… পর্ব ৪") has no name of its own
        $own = $own === trim((string) $p->title) && (str_contains($own, (string) $s->title) || preg_match('/পর্ব\s*[০-৯0-9]+/u', $own)) ? '' : $own;
        $base = $s->title.' '.$no.($own !== '' ? ': '.$own : '');
        foreach ([$base.' | '.self::kind($s), $base.' | ধারাবাহিক গল্প', $base.' | ধারাবাহিক'] as $t) {
            if (mb_strlen($t) <= self::TITLE) {
                return $t;
            }
        }

        return $base;
    }

    /**
     * An episode's description: its own (the editor's, or an excerpt that is not just the serial's logline), else the
     * opening sentences of the episode, always starting with the serial's name and the episode number.
     */
    public static function episodeDescription(Post $p): string
    {
        $s = $p->serial;
        $flat = fn (?string $t) => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $t), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $own = $flat($p->seo_description ?: $p->excerpt);
        if ($own === '' || $own === $flat($s->logline) || $own === $flat($p->title)) {
            // from the fourth episode on, only from the opening every visitor gets (SerialGate)
            $body = SerialGate::inRange($p) ? SerialGate::split((string) $p->body_html)[0] : (string) $p->body_html;
            $own = $flat(preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h[1-6]|blockquote)>~i'], ' ', $body));
        }
        $lead = $s->title.', পর্ব '.Bn::num((string) $p->episode_no).': ';
        if (str_starts_with($own, $s->title)) {
            $lead = '';
        }
        $text = Seo::cut($lead.$own, 155);

        return $own === '' ? rtrim($lead, ': ').' · '.self::kind($s).', হাতপাখা' : $text;
    }

    /** The serial page's description: the logline, what it is and how many episodes are out. */
    public static function serialDescription(Serial $s, int $episodes): string
    {
        $logline = trim((string) $s->logline);
        $more = '«'.$s->title.'» '.self::kind($s).': '.Bn::num((string) $episodes).'টি পর্ব, প্রথম পর্ব থেকে পরপর পড়ুন।';
        if (mb_strlen($logline) >= 90) {
            return mb_strlen($logline.' '.$more) <= 155 ? $logline.' '.$more : $logline;
        }

        return trim(($logline !== '' ? Bn::rtrim($logline, ' ।.').'। ' : '').'হাতপাখার '.$more);
    }
}
