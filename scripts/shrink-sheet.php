<?php

// D527: one screenshot of a sheet, made small for the web in place: 680 px wide (880 for a landscape sheet), 8 grays,
// pure white paper with a margin, as it comes out of the printer. Used by scripts/make-sheet-pictures.cjs only; prints
// the new size in bytes.
$file = $argv[1];
$from = imagecreatefrompng($file);
$sw = imagesx($from);
$sh = imagesy($from);
// the desk behind the sheet shows as a dark line along its top and right edge: painted white
$line = (int) ceil($sw * 0.005);
$white = imagecolorallocate($from, 255, 255, 255);
imagefilledrectangle($from, 0, 0, $sw, $line, $white);
imagefilledrectangle($from, $sw - $line, 0, $sw, $sh, $white);
$w = $sw > $sh ? 880 : 680;
$edge = (int) round($w * 0.045);
$iw = $w - 2 * $edge;
$ih = (int) round($sh * $iw / $sw);
$to = imagecreatetruecolor($w, $ih + 2 * $edge);
imagefill($to, 0, 0, imagecolorallocate($to, 255, 255, 255));
imagecopyresampled($to, $from, $edge, $edge, 0, 0, $iw, $ih, $sw, $sh);
imagetruecolortopalette($to, false, 8);
for ($i = 0; $i < imagecolorstotal($to); $i++) {
    $c = imagecolorsforindex($to, $i);
    if (min($c['red'], $c['green'], $c['blue']) > 240) {
        imagecolorset($to, $i, 255, 255, 255);
    }
}
imagepng($to, $file, 9);
clearstatcache();
echo filesize($file);
