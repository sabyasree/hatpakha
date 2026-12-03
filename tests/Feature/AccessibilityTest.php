<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * D372: the whole site targets WCAG 2.2 Level AA. The browser audit (axe-core, every page type at 1280px and 390px,
 * open menus and sheets, signed in and out, /desk) is the main proof; these checks keep the fixes from coming back.
 * D373: the phone's reading toolbar and the computer's small top bar come back when scrolling stops.
 */
class AccessibilityTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    private static function lum(string $hex): float
    {
        $c = array_map(fn ($i) => hexdec(substr(ltrim($hex, '#'), $i, 2)) / 255, [0, 2, 4]);
        $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private static function ratio(string $a, string $b): float
    {
        [$x, $y] = [self::lum($a), self::lum($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    private static function mix(string $fg, string $bg, float $alpha): string
    {
        $f = sscanf(ltrim($fg, '#'), '%02x%02x%02x');
        $b = sscanf(ltrim($bg, '#'), '%02x%02x%02x');

        return '#'.implode('', array_map(fn ($i) => sprintf('%02x', (int) round($alpha * $f[$i] + (1 - $alpha) * $b[$i])), [0, 1, 2]));
    }

    public function test_text_pairs_of_the_palette_reach_4_5_to_1(): void
    {
        // [text, background]: the pairs DESIGN.md allows for small text
        $pairs = [
            ['#13212C', '#FFFBF4'],   // navy on paper (body)
            ['#4D5A63', '#FFFBF4'],   // ink2 on paper (secondary text)
            ['#12304A', '#FFFBF4'],   // sky-night links on paper
            ['#12304A', '#DDF1FA'],   // sky-night on sky-tint
            ['#FFFFFF', '#CB1B32'],   // white on red
            ['#FFFFFF', '#13212C'],   // white on navy
            ['#13212C', '#F08D90'],   // navy on pink (festival issue cover label)
            ['#EFC08D', '#13212C'],   // peach on navy (monthly issue cover label)
            ['#13212C', '#FBEBD8'],   // navy on peach-light
        ];
        foreach ($pairs as [$fg, $bg]) {
            $this->assertGreaterThanOrEqual(4.5, self::ratio($fg, $bg), "$fg on $bg");
        }
    }

    public function test_the_faded_reading_rail_keeps_its_words_readable(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\[data-read-rail\]\[data-faded\] \[data-rail-tools\] \{ opacity: (\.\d+);/', $css);
        preg_match('/\[data-read-rail\]\[data-faded\] \[data-rail-tools\] \{ opacity: (\.\d+);/', $css, $m);
        $a = (float) $m[1];
        $this->assertGreaterThanOrEqual(4.5, self::ratio(self::mix('#13212C', '#FFFBF4', $a), '#FFFBF4'), 'rail words on paper');
        $this->assertGreaterThanOrEqual(4.5, self::ratio(self::mix('#FFFFFF', '#FFFBF4', $a), self::mix('#13212C', '#FFFBF4', $a)), 'the navy "শুধু লেখা" button');
    }

    public function test_issue_cover_small_labels_use_readable_colours(): void
    {
        $css = file_get_contents(public_path('css/issue-cover.css'));
        $this->assertStringContainsString('.hp-cv.full.k-special .flag .kind{color:#fff}', $css);
        $this->assertStringContainsString('.hp-cv.full.k-festival .flag .kind{color:var(--navy)}', $css);
        $this->assertStringNotContainsString('.flag .kind{color:var(--red-d)}', $css);
    }

    public function test_every_page_keeps_the_skip_link_language_and_main_landmark(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('href="#main"', false)
            ->assertSee('<main id="main">', false)
            ->assertSee('<html lang="bn">', false);
    }

    public function test_no_label_on_an_element_without_a_role(): void
    {
        // aria-label on a plain <div>/<span> is not allowed (axe aria-prohibited-attr); give it a role or drop it
        $bad = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $src = file_get_contents($file->getPathname());
            if (preg_match_all('/<(div|span)\b(?![^>]*\brole=)[^>]*\baria-label(ledby)?=/', $src, $m)) {
                $bad[] = str_replace(resource_path('views').'/', '', $file->getPathname());
            }
            if (str_contains($src, 'role="grid"')) {
                $bad[] = $file->getFilename().' (role="grid" needs rows and cells)';
            }
        }
        $this->assertSame([], $bad);
    }

    public function test_focus_is_never_hidden_under_the_fixed_bars(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('html { scroll-padding-bottom: calc(4.5rem + env(safe-area-inset-bottom)); }', $css);
        $this->assertStringContainsString('html { scroll-padding-top: 4rem;', $css);
    }

    public function test_games_can_be_played_with_a_keyboard(): void
    {
        $jal = file_get_contents(public_path('js/hp-jal.js'));
        $this->assertStringContainsString('e.detail !== 0', $jal, 'Enter/Space on a letter picks it');
        $this->assertStringContainsString("setAttribute('aria-pressed'", $jal);
        $this->assertStringContainsString('data-jal-grid role="group"', file_get_contents(resource_path('views/game-jal.blade.php')));

        $choice = file_get_contents(public_path('js/hp-choice.js'));
        $this->assertStringContainsString("\$('options').firstElementChild?.focus", $choice, 'focus moves to the next question');
        $this->assertStringContainsString("c.tabIndex = -1; c.focus();", $choice, 'and to the result at the end');
    }

    public function test_narrow_screens_do_not_scroll_sideways(): void
    {
        // 1.4.10 Reflow at 320px: the e-mail box may shrink, the numbers table scrolls inside its own box
        $this->assertStringContainsString('h-12 w-full min-w-0 flex-1', file_get_contents(resource_path('views/components/newsletter-signup.blade.php')));
        $this->assertStringContainsString('class="mt-6 overflow-x-auto" tabindex="0" role="region"', file_get_contents(resource_path('views/learn/numbers.blade.php')));
        $this->assertStringContainsString('grid grid-cols-1 gap-x-6', file_get_contents(resource_path('views/writers.blade.php')));
    }

    public function test_desk_grey_text_is_dark_enough(): void
    {
        $src = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
        $this->assertStringContainsString('html:not(.dark){--gray-400:oklch(0.53', $src);
        $this->assertStringContainsString('.fi-badge-delete-btn{min-width:24px;min-height:24px}', $src);
    }

    public function test_d373_the_menu_comes_back_when_scrolling_stops(): void
    {
        $app = file_get_contents(resource_path('js/app.js'));
        // Tailwind's translate-y-full / scale-x-0 set the CSS `translate` / `scale` properties; an inline `transform`
        // never undid them, so the phone toolbar and the progress line never showed
        $this->assertStringNotContainsString('bar.style.transform', $app);
        $this->assertStringNotContainsString('nav.style.transform', $app);
        $this->assertStringNotContainsString('progress.style.transform', $app);
        $this->assertStringContainsString("bar.style.translate = showBar ? '0 0' : '0 110%';", $app);
        $this->assertStringContainsString('idle = setTimeout(() => { hidden = false; acc = 0; tick(); }, 450);', $app);
        $this->assertStringContainsString('idle = setTimeout(rest, 450);', file_get_contents(resource_path('js/desk-nav.js')));
    }
}
