<?php

namespace App\Ai;

use App\Models\ColoringPage;
use App\Support\ColoringPages;
use App\Support\CoverImage;
use Illuminate\Support\Str;

/**
 * Draws the illustrated coloring pages (App\Support\ColoringPages). The plan row already says what to draw, so there is
 * no scene-writing call: one paid picture a row, from the same image model, switches and spend log as the covers
 * (Illustrator::paint, purpose "image", the designer's pause button). The picture that comes back is made into a clean
 * sheet here (pure black and white, trimmed, centred on US Letter with margins), checked, and stored as "drawn". It is
 * a PROPOSAL: readers see it only after a person approves it in /desk (D42). Nothing here approves.
 */
final class ColoringArtist
{
    /** What every picture is, and must never be. The subject and the age rule are added per row. */
    public const STYLE = 'Black-and-white line art for a page of a children\'s coloring book. Draw only clean black outlines on a pure white background: '
        .'smooth, closed outlines, so that every area can be colored in. No shading, no gray, no hatching, no cross-hatching, no gradients, no textures, '
        .'no areas filled with solid black, no color at all. One clear subject, large and centered, filling most of the page, with only a few simple '
        .'background elements. Portrait orientation. No border and no frame around the picture. No signature, logo or watermark. '
        .'An original, generic drawing: nothing that resembles a character, mascot, vehicle or design of any company, film, show, game, book or toy line, and no real person.';

    private const NO_TEXT = ' Absolutely no text, letters, numbers, labels or captions anywhere in the picture.';

    /** How simple the drawing is for each age band. */
    public const FOR_AGE = [
        '2-4' => 'For ages 2 to 4: very thick outlines, very simple big rounded shapes, very few details, large open areas.',
        '4-6' => 'For ages 4 to 6: thick outlines, simple shapes, few details, large areas to color.',
        '6-8' => 'For ages 6 to 8: medium-thick outlines, a moderate amount of detail, medium-sized areas to color.',
        '8-10' => 'For ages 8 to 10: medium outlines, more detail and pattern, smaller areas to color, still clear and uncluttered.',
        '10+' => 'For teenagers and adults: fine, even outlines, rich detail and many small areas to color, the whole page used, every area still closed and clear.',
    ];

    /** The automatic check's limits, as shares of the picture (sampled). */
    public const MAX_BLACK = 0.40;

    public const MIN_BLACK = 0.012;

    public const MAX_GRAY = 0.22;

    public const MAX_COLOR = 0.06;

    /** A row is not drawn by itself after this many tries (D273). */
    public const MAX_TRIES = 3;

    /** The owner chose our own line art (2026-12-22); this paid path works only when COLORING_AI_DRAW is switched on. */
    public static function enabled(): bool
    {
        return (bool) config('ai.coloring_draw');
    }

    public static function blocked(): ?string
    {
        return self::enabled() ? Illustrator::blocked() : 'Drawing coloring pages with the image model is switched off (COLORING_AI_DRAW)';
    }

    /** The portrait size asked of the image model (OPENAI_COLORING_SIZE; 1024x1536 unless set). */
    public static function size(): string
    {
        $s = (string) config('ai.openai.coloring_size');

        return preg_match('/^\d{3,4}x\d{3,4}$/', $s) ? $s : '1024x1536';
    }

    public static function price(): float
    {
        return (float) config('ai.openai.image_price_usd');
    }

    /** The painter's instructions for one row. Not the covers' prompt: this one is for outlines only. */
    public static function prompt(ColoringPage $p): string
    {
        $subject = mb_substr(trim($p->subject), 0, 400);
        // the alphabet and number sheets are the only ones with a character in the picture, and only that one
        $glyph = in_array($p->category, ['alphabet', 'numbers'], true) && preg_match('/^the (capital and small letter [A-Z]|capital letter [A-Z]|numeral \d{1,2})\b/', $subject, $m) ? $m[1] : null;
        $text = $glyph
            ? ' The only writing in the picture is the '.$glyph.', drawn once, very large, as a thick hollow outline to color in. No other text, letters, numbers, labels or captions anywhere.'
            : self::NO_TEXT;

        return self::STYLE.$text.' '.(self::FOR_AGE[$p->age_band] ?? self::FOR_AGE['4-6']).' The picture shows: '.$subject.'.';
    }

    /**
     * Draws one row. Returns null when a picture was stored (as "drawn", or "rejected" by the check), or why not.
     * A failed try is counted, so a row that keeps failing is left alone after MAX_TRIES.
     */
    public static function draw(ColoringPage $p): ?string
    {
        if ($why = self::blocked()) {
            return $why;
        }
        [$bytes, $err] = Illustrator::paint(self::prompt($p), null, self::size());
        $paid = $bytes || ! str_starts_with((string) $err, 'image API');   // the same rule as the spend log in Illustrator::paint
        $p->forceFill(['attempts' => $p->attempts + 1, 'queued_at' => null, 'cost_usd' => $p->cost_usd + ($paid ? self::price() : 0)]);
        if (! $bytes) {
            $p->forceFill(['note' => mb_substr((string) $err, 0, 200)])->save();

            return $err;
        }
        try {
            $made = self::sheet($bytes, $p->slug);
        } catch (\Throwable $e) {
            $p->forceFill(['note' => mb_substr('picture: '.$e->getMessage(), 0, 200)])->save();

            return 'picture: '.$e->getMessage();
        }
        $old = $p->image_path;
        $p->forceFill([
            'status' => $made['reject'] ? 'rejected' : 'drawn', 'note' => $made['reject'] ? 'check: '.$made['reject'] : null,
            'source' => 'ai', 'version' => null, 'image_path' => $made['path'], 'width' => $made['width'], 'height' => $made['height'], 'drawn_at' => now(),
            'approved_at' => null, 'approved_by' => null,
        ])->save();
        self::deleteFiles($old);

        return null;
    }

    /** Asked for from /desk: the scheduler draws them, a couple a minute (no web request waits on the image model). */
    public static function drawQueued(int $max = 2): int
    {
        if (self::blocked()) {
            return 0;
        }
        $done = 0;
        foreach (ColoringPage::whereNotNull('queued_at')->orderBy('queued_at')->orderBy('id')->limit($max)->get() as $p) {
            self::draw($p);
            $p->queued_at ? $p->forceFill(['queued_at' => null])->save() : null;   // blocked in between: never loops on one row
            $done++;
        }

        return $done;
    }

    /**
     * The picture from the model → a print sheet. Pure black and white (a threshold, so a faint gray wash disappears and
     * the lines stay), trimmed to the drawing, fitted on US Letter portrait inside a margin, with a small hatpakha.com
     * line at the foot. Saves the PNG and WebP copies for the screen under public/media/coloring (not in git).
     *
     * @return array{path:string,width:int,height:int,reject:?string}
     */
    public static function sheet(string $bytes, string $slug): array
    {
        if (strlen($bytes) > 20 * 1024 * 1024 || ! ($info = @getimagesizefromstring($bytes)) || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || $info[0] < 256 || $info[1] < 256 || $info[0] * $info[1] > 40_000_000 || ! ($src = @imagecreatefromstring($bytes))) {
            throw new \RuntimeException('not a usable image');
        }
        // flatten onto white (a transparent background would read as black)
        $w = imagesx($src);
        $h = imagesy($src);
        $flat = imagecreatetruecolor($w, $h);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);
        unset($src);

        $seen = self::look($flat);
        [$x0, $y0, $x1, $y1] = $seen['box'] ?? [0, 0, $w - 1, $h - 1];

        [$sw, $sh] = ColoringPages::SHEET;
        $margin = (int) round($sw * 0.5 / 8.5);          // half an inch
        $foot = (int) round($margin * 0.45);             // room for the foot line, inside the bottom margin
        $boxW = $sw - 2 * $margin;
        $boxH = $sh - 2 * $margin - $foot;
        $cw = $x1 - $x0 + 1;
        $ch = $y1 - $y0 + 1;
        $k = min($boxW / $cw, $boxH / $ch);
        $dw = max(1, (int) round($cw * $k));
        $dh = max(1, (int) round($ch * $k));
        $sheet = imagecreatetruecolor($sw, $sh);
        imagefill($sheet, 0, 0, imagecolorallocate($sheet, 255, 255, 255));
        imagecopyresampled($sheet, $flat, intdiv($sw - $dw, 2), $margin + intdiv($boxH - $dh, 2), $x0, $y0, $dw, $dh, $cw, $ch);
        unset($flat);
        // threshold: gray, then contrast pushed to the ends (three passes leave nothing between), then two colours
        imagefilter($sheet, IMG_FILTER_GRAYSCALE);
        imagefilter($sheet, IMG_FILTER_BRIGHTNESS, -20);   // the cut sits a little above mid-gray: lines keep their weight, a pale wash still goes white
        for ($i = 0; $i < 3; $i++) {
            imagefilter($sheet, IMG_FILTER_CONTRAST, -100);
        }
        self::footLine($sheet, $sw, $sh, $margin);
        imagetruecolortopalette($sheet, false, 2);
        for ($i = 0, $n = imagecolorstotal($sheet); $i < $n; $i++) {
            $c = imagecolorsforindex($sheet, $i);
            $v = ($c['red'] + $c['green'] + $c['blue']) / 3 < 128 ? 0 : 255;
            imagecolorset($sheet, $i, $v, $v, $v);
        }

        $dir = ColoringPages::$dir;
        $abs = public_path($dir);
        if (! is_dir($abs)) {
            mkdir($abs, 0755, true);
        }
        CoverImage::guardFolder();
        $path = $dir.'/'.Str::slug($slug).'-'.Str::lower(Str::random(8)).'.png';
        if (! imagepng($sheet, public_path($path), 9)) {
            throw new \RuntimeException('could not save the picture');
        }
        imagepalettetotruecolor($sheet);
        foreach (ColoringPages::WIDTHS as $width) {
            $small = imagecreatetruecolor($width, (int) round($sh * $width / $sw));
            imagecopyresampled($small, $sheet, 0, 0, 0, 0, $width, imagesy($small), $sw, $sh);   // averaged, so the lines stay smooth on screen
            @imagewebp($small, public_path(ColoringPages::variant($path, $width)), 82);
        }

        return ['path' => $path, 'width' => $sw, 'height' => $sh, 'reject' => $seen['reject']];
    }

    /**
     * Looks at the model's picture before it is cleaned: how much is black, gray or colored, and where the drawing is.
     * Every 4th pixel each way is enough to judge. Returns the reason the check turns it down (or null) and the box
     * around the dark pixels, with a little room.
     *
     * @return array{reject:?string,box:?array{0:int,1:int,2:int,3:int},black:float,gray:float,color:float}
     */
    public static function look(\GdImage $img): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $step = 4;
        $n = $black = $gray = $color = 0;
        $x0 = $w;
        $y0 = $h;
        $x1 = $y1 = -1;
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 255;
                $g = ($rgb >> 8) & 255;
                $b = $rgb & 255;
                $l = ($r * 299 + $g * 587 + $b * 114) / 1000;
                $n++;
                if (max($r, $g, $b) - min($r, $g, $b) > 48 && $l > 40 && $l < 235) {
                    $color++;
                } elseif ($l >= 110 && $l <= 200) {
                    $gray++;
                }
                if ($l < 110) {
                    $black++;
                }
                if ($l < 150) {
                    $x0 = min($x0, $x);
                    $y0 = min($y0, $y);
                    $x1 = max($x1, $x);
                    $y1 = max($y1, $y);
                }
            }
        }
        $share = fn (int $v) => $n ? $v / $n : 0.0;
        $box = $x1 < 0 ? null : [max(0, $x0 - 2 * $step), max(0, $y0 - 2 * $step), min($w - 1, $x1 + 2 * $step), min($h - 1, $y1 + 2 * $step)];
        $reject = match (true) {
            $share($color) > self::MAX_COLOR => 'large colored areas',
            $share($gray) > self::MAX_GRAY => 'large gray areas (shading)',
            $share($black) > self::MAX_BLACK => 'mostly black',
            $share($black) < self::MIN_BLACK, $box === null,
            ($box[2] - $box[0]) < $w * 0.3 && ($box[3] - $box[1]) < $h * 0.3 => 'mostly empty',
            default => null,
        };

        return ['reject' => $reject, 'box' => $box, 'black' => $share($black), 'gray' => $share($gray), 'color' => $share($color)];
    }

    /**
     * "hatpakha.com" small at the foot of the sheet. GD's own built-in letters, enlarged without smoothing: the site's
     * font files have no Latin letters GD can read, and a sheet must look the same on every server.
     */
    private static function footLine(\GdImage $sheet, int $sw, int $sh, int $margin): void
    {
        $text = 'hatpakha.com';
        $tw = imagefontwidth(5) * strlen($text);
        $th = imagefontheight(5);
        $small = imagecreatetruecolor($tw, $th);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagestring($small, 5, 0, 0, $text, imagecolorallocate($small, 0, 0, 0));
        $k = max(1, (int) round($sw / 1100));   // about 7pt on the printed page
        imagecopyresized($sheet, $small, intdiv($sw - $tw * $k, 2), $sh - (int) round($margin * 0.62) - $th * $k, 0, 0, $tw * $k, $th * $k, $tw, $th);
    }

    /** Removes a picture this class made (PNG and its WebP copies); nothing outside the coloring folder. */
    public static function deleteFiles(?string $path): void
    {
        $path = (string) $path;
        if ($path === '' || ! str_starts_with($path, ColoringPages::$dir.'/') || str_contains($path, '..') || ColoringPage::where('image_path', $path)->exists()) {
            return;
        }
        foreach ([$path, ...array_map(fn ($w) => ColoringPages::variant($path, $w), ColoringPages::WIDTHS)] as $f) {
            @unlink(public_path($f));
        }
    }
}
