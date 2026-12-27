<?php

namespace App\Support;

/**
 * Drawing lessons, six steps each, on /republic-day-drawing/ (D525): people who search for a "Republic Day drawing" want
 * to see one and learn to draw it, and a search engine cannot see what the page script draws. The lines are data
 * (resources/dots/lessons.php); the steps are printed into the page as line art in the logo palette (the new lines of a
 * step in red, the earlier ones in navy), the print sheet is drawn from the same data (dots-sheets.js), and the finished
 * picture is a file made by scripts/make-lesson-pictures.cjs, shown on the page and named in the image sitemap.
 */
final class DrawingLessons
{
    public const DIR = 'images/kids/draw';

    /** @return array<string, array{title:string,h:string,text:string,colour:string,steps:list<array{0:string,1:list<array{0:int,1:string}>}>}> */
    public static function all(): array
    {
        static $all = null;

        return $all ??= require resource_path('dots/lessons.php');
    }

    /** A lesson's drawing up to a step (1 to 6); the step's own new lines are red. Without a step: the finished picture, all navy. */
    public static function svg(array $lesson, ?int $upTo = null): string
    {
        $pieces = [];
        foreach ($lesson['steps'] as $i => [, $parts]) {
            if ($upTo !== null && $i >= $upTo) {
                break;
            }
            foreach ($parts as [$layer, $markup]) {
                $pieces[] = [$layer, $upTo !== null && $i === $upTo - 1 && $i > 0 ? '<g color="#CB1B32">'.$markup.'</g>' : $markup];
            }
        }
        usort($pieces, fn ($a, $b) => $a[0] <=> $b[0]);   // a stable sort: the order inside a layer is the file's

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 100" color="#13212C" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">'
            .implode('', array_map(fn ($p) => str_replace('<g color', '<g stroke="currentColor" color', $p[1]), $pieces)).'</svg>';
    }

    /** The finished picture as a file, [address, width, height], or null when it has not been made. */
    public static function picture(string $page, string $id): ?array
    {
        $file = self::DIR.'/'.$page.'-'.$id.'.png';
        $at = is_file(public_path($file)) ? @getimagesize(public_path($file)) : false;

        return $at ? [asset($file), $at[0], $at[1]] : null;
    }

    /** For the image sitemap: the finished pictures of a page. @return list<string> */
    public static function pictures(string $page): array
    {
        return array_values(array_filter(array_map(fn ($id) => self::picture($page, $id)[0] ?? null, array_keys(self::all()))));
    }

    /** What the page script needs to draw the printed sheets. */
    public static function forScript(): array
    {
        return array_map(fn ($l) => ['title' => $l['title'], 'colour' => $l['colour'], 'steps' => $l['steps']], self::all());
    }
}
