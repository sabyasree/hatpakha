<?php

namespace App\Support;

/**
 * The hand-drawn coloring pictures (owner, 2026-12-22: "Instead of openai, do the illustration… here"): one SVG file a
 * picture in resources/coloring/art/{slug}.svg, line art only. A file is data, never code: it is parsed, checked against
 * a short list of allowed elements, attributes and values, and written out again from the parsed tree; only that clean
 * copy is ever put where a browser can fetch it. A file that fails the check is not served at all.
 */
final class ColoringArt
{
    public const VIEWBOX = '0 0 850 1100';

    public const WIDTH = 850;

    public const HEIGHT = 1100;

    public const MAX_BYTES = 20 * 1024;

    public const ELEMENTS = ['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'title'];

    public const ATTRIBUTES = ['xmlns', 'viewBox', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'transform',
        'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin'];

    private const NUMBER = '-?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?';

    /** A black fill is for a pupil or a nose: a shape no wider or taller than this, in the picture's units (under an inch on paper). */
    public const MAX_BLACK = 80;

    /**
     * @return array{ok: bool, errors: list<string>, clean: ?string, title: ?string}
     */
    public static function check(string $svg): array
    {
        $bad = fn (string ...$why) => ['ok' => false, 'errors' => array_values($why), 'clean' => null, 'title' => null];
        if (strlen($svg) > self::MAX_BYTES) {
            return $bad('larger than 20 KB');
        }
        if ($svg === '' || ! mb_check_encoding($svg, 'UTF-8')) {
            return $bad('empty or not UTF-8');
        }
        // nothing that could bring in other content or code, before any parser sees it
        if (preg_match('/<!DOCTYPE|<!ENTITY|<\?(?!xml\s)|<!\[CDATA\[/i', $svg)) {
            return $bad('a doctype, entity, processing instruction or CDATA section');
        }
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $ok || ! $dom->documentElement) {
            return $bad('not well-formed XML');
        }
        $root = $dom->documentElement;
        $errors = [];
        if ($root->localName !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg' || $root->prefix !== '') {
            $errors[] = 'the root is not <svg xmlns="http://www.w3.org/2000/svg">';
        }
        if (trim((string) $root->getAttribute('viewBox')) !== self::VIEWBOX) {
            $errors[] = 'viewBox is not "'.self::VIEWBOX.'"';
        }
        if ($root->hasAttribute('width') || $root->hasAttribute('height')) {
            $errors[] = 'the root has a width or height';
        }
        $titles = [];
        self::walk($root, $errors, $titles, true);
        if (count($titles) !== 1 || $titles[0] === '') {
            $errors[] = 'exactly one <title> with the picture\'s name is needed, as a child of <svg>';
        }
        if ($errors) {
            return $bad(...array_slice(array_values(array_unique($errors)), 0, 8));
        }

        return ['ok' => true, 'errors' => [], 'clean' => $dom->saveXML($root)."\n", 'title' => $titles[0]];
    }

    private static function walk(\DOMElement $el, array &$errors, array &$titles, bool $isRoot = false): void
    {
        $name = $el->localName;
        if (! in_array($name, self::ELEMENTS, true) || $el->prefix !== '' || $el->namespaceURI !== 'http://www.w3.org/2000/svg' || ($name === 'svg' && ! $isRoot)) {
            $errors[] = 'element not allowed: '.$el->nodeName;

            return;
        }
        foreach (iterator_to_array($el->attributes) as $a) {
            if ($a->prefix !== '' || $a->namespaceURI !== null || ! in_array($a->nodeName, self::ATTRIBUTES, true) || (in_array($a->nodeName, ['xmlns', 'viewBox'], true) && ! $isRoot)) {
                $errors[] = 'attribute not allowed: '.$a->nodeName.' on <'.$name.'>';
            } elseif (! self::value($a->nodeName, trim($a->value))) {
                $errors[] = 'value not allowed: '.$a->nodeName.'="'.mb_substr($a->value, 0, 40).'"';
            }
        }
        if (strtolower(trim($el->getAttribute('fill'))) === '#000' && ! self::small($el)) {
            $errors[] = 'a black fill on something larger than a pupil: <'.$name.'>';
        }
        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                if ($name === 'title') {
                    $errors[] = 'markup inside <title>';
                } elseif ($child->localName === 'title') {
                    if ($isRoot) {
                        $titles[] = trim($child->textContent);
                    } else {
                        $errors[] = 'a <title> that is not a child of <svg>';
                    }
                    self::walk($child, $errors, $titles);
                } else {
                    self::walk($child, $errors, $titles);
                }
            } elseif ($child instanceof \DOMComment) {
                $el->removeChild($child);   // a comment is not served
            } elseif ($child instanceof \DOMText) {
                if ($name !== 'title' && trim($child->nodeValue) !== '') {
                    $errors[] = 'text outside <title>';
                }
            } else {
                $errors[] = 'something that is not an element or text';
            }
        }
    }

    private static function value(string $attr, string $v): bool
    {
        $n = self::NUMBER;

        return match ($attr) {
            'xmlns' => $v === 'http://www.w3.org/2000/svg',
            'viewBox' => $v === self::VIEWBOX,
            'fill' => in_array(strtolower($v), ['none', '#fff', '#ffffff', '#000'], true),
            'stroke' => in_array(strtolower($v), ['#000', 'none'], true),   // none: a filled pupil without an outline
            'stroke-linecap', 'stroke-linejoin' => $v === 'round',
            'stroke-width' => (bool) preg_match('/^'.$n.'$/', $v) && (float) $v > 0 && (float) $v <= 14,
            'd' => $v !== '' && (bool) preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9eE\s,.+-]+$/', $v),
            'points' => (bool) preg_match('/^(?:'.$n.'[\s,]*)+$/', $v),
            'transform' => (bool) preg_match('/^(?:(?:translate|rotate|scale|matrix|skewX|skewY)\(\s*'.$n.'(?:[\s,]+'.$n.')*\s*\)\s*)+$/', $v),
            default => (bool) preg_match('/^'.$n.'$/', $v),
        };
    }

    /** Is this black-filled shape small (a pupil, a nose, a seed)? Judged from its own numbers. */
    private static function small(\DOMElement $el): bool
    {
        $f = fn (string $a) => (float) $el->getAttribute($a);
        $max = self::MAX_BLACK;

        return match ($el->localName) {
            'circle' => 2 * $f('r') <= $max,
            'ellipse' => 2 * $f('rx') <= $max && 2 * $f('ry') <= $max,
            'rect' => $f('width') <= $max && $f('height') <= $max,
            'polygon', 'polyline' => self::span(preg_split('/[\s,]+/', trim($el->getAttribute('points')))) <= $max,
            // a path: only when every number in it is absolute can its size be read; a short one with relative steps is
            // measured by the sum of its steps (never smaller than the shape)
            'path' => self::pathSpan($el->getAttribute('d')) <= $max,
            default => false,   // a group or the root may not carry a black fill for everything inside
        };
    }

    /** @param list<string> $pairs x y x y … */
    private static function span(array $pairs): float
    {
        $xs = $ys = [];
        foreach (array_values(array_filter($pairs, fn ($p) => $p !== '')) as $i => $v) {
            $i % 2 === 0 ? $xs[] = (float) $v : $ys[] = (float) $v;
        }

        return $xs && $ys ? max(max($xs) - min($xs), max($ys) - min($ys)) : INF;
    }

    private static function pathSpan(string $d): float
    {
        preg_match_all('/'.self::NUMBER.'/', $d, $m);
        $nums = array_map('floatval', $m[0]);
        if (! $nums) {
            return INF;
        }
        if (! preg_match('/[a-y]/', $d) && ! preg_match('/[HVAhva]/', $d)) {   // absolute M L C S Q T Z only: pairs of coordinates
            return self::span(array_map('strval', $nums));
        }
        // relative or mixed: the first pair is the start; every later number is at most a step from the last point
        return array_sum(array_map('abs', array_slice($nums, 2))) / 2;
    }

    /** Every art file: slug => full path. */
    public static function files(): array
    {
        $out = [];
        foreach (glob(ColoringPages::artDir().'/*.svg') ?: [] as $f) {
            $out[basename($f, '.svg')] = $f;
        }
        ksort($out);

        return $out;
    }

    /** What changes when a file is added, changed or removed, or a line of the plan changes (scalars only: this may be cached, D18). */
    public static function signature(): string
    {
        $parts = [];
        foreach (self::files() as $slug => $f) {
            $parts[] = $slug.':'.md5_file($f);
        }

        return md5(implode('|', $parts).'|'.md5((string) json_encode(ColoringPages::plan())));
    }
}
