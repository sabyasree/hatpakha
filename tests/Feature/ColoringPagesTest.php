<?php

namespace Tests\Feature;

use App\Ai\ColoringArtist;
use App\Console\Commands\ColoringCommand;
use App\Enums\Role;
use App\Filament\Resources\ColoringPages\Pages\ListColoringPages;
use App\Models\AiUsage;
use App\Models\ColoringPage;
use App\Models\User;
use App\Support\ColoringPages;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Illustrated coloring pages (App\Support\ColoringPages, owner 2026-12-22): planned in a file; the pictures are our own
 * SVG line art in resources/coloring/art, checked strictly and published when the plan is loaded. The image-model path
 * (faked here: no test spends anything) is kept behind a switch that is off. A thin category and the hub without
 * pictures are never offered to search engines. Every test but one uses its own art folder with its own fixtures, so
 * none depends on which pictures exist.
 */
class ColoringPagesTest extends TestCase
{
    use RefreshDatabase;

    /** Names that belong to somebody: none may appear in the plan, the categories or the painter's instructions. */
    private const BLOCKED = ['disney', 'pixar', 'mickey', 'minnie', 'pokemon', 'pokémon', 'pikachu', 'barbie', 'lego', 'marvel', 'avengers', 'spider-man', 'spiderman', 'batman', 'superman',
        'elsa', 'frozen', 'moana', 'peppa', 'bluey', 'paw patrol', 'minecraft', 'roblox', 'fortnite', 'mario', 'sonic', 'hello kitty', 'sanrio', 'star wars', 'harry potter', 'hogwarts',
        'minion', 'sesame', 'elmo', 'barney', 'cocomelon', 'baby shark', 'transformers', 'hot wheels', 'nerf', 'nintendo', 'playstation', 'xbox', 'tesla', 'jeep', 'ferrari', 'coca', 'pepsi',
        'mcdonald', 'nike', 'adidas', 'grinch', 'rudolph', 'frosty', 'olaf', 'shrek', 'stitch', 'spongebob', 'dora', 'winnie', 'pooh', 'snoopy', 'garfield', 'tom and jerry', 'looney',
        'my little pony', 'care bear', 'power rangers', 'ninja turtles', 'thomas', 'paddington', 'peter rabbit', 'casper', 'labubu', 'squishmallow', 'kuromi', 'bratz', 'k-pop', 'taylor swift',
        'frisbee', 'popsicle', 'jet ski', 'band-aid', 'crayola', 'velcro', 'play-doh', 'rollerblade', 'hula hoop', 'ping-pong', 'zamboni', 'jacuzzi', 'onesie', 'santa', 'nfl', 'nba', 'fifa', 'ipl', 'uncle sam'];

    private string $art;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'America/New_York'));
        ColoringPages::$dir = 'media/coloring-test';
        ColoringPages::$shareDir = 'images/coloring-test';
        ColoringPages::$art = $this->art = sys_get_temp_dir().'/hp-coloring-art-'.getmypid().'-'.mt_rand();
        mkdir($this->art, 0777, true);
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k', 'ai.openai.key' => 'k', 'ai.openai.image_model' => 'img-model', 'ai.openai.image_price_usd' => 0.06]);
    }

    protected function tearDown(): void
    {
        foreach ([public_path('media/coloring-test'), public_path('images/coloring-test'), $this->art] as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        ColoringPages::$dir = 'media/coloring';
        ColoringPages::$shareDir = 'images/coloring';
        ColoringPages::$art = null;
        ColoringPages::$planFile = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A small picture as the image model might send it: black outlines on white (or one flat colour, to be turned down). */
    private function picture(?array $fill = null): string
    {
        $im = imagecreatetruecolor(512, 768);
        imagefill($im, 0, 0, imagecolorallocate($im, ...($fill ?? [255, 255, 255])));
        if ($fill === null) {
            $k = imagecolorallocate($im, 0, 0, 0);
            imagesetthickness($im, 10);
            imagerectangle($im, 120, 200, 400, 560, $k);
            imageline($im, 120, 200, 260, 90, $k);
            imageline($im, 260, 90, 400, 200, $k);
            imagefilledellipse($im, 260, 380, 60, 60, $k);
        }
        ob_start();
        imagepng($im);

        return ob_get_clean();
    }

    private function fakeModel(?string $png = null): void
    {
        Http::fake(['*/images/generations' => Http::response(['data' => [['b64_json' => base64_encode($png ?? $this->picture())]]])]);
    }

    /** A small picture of our own kind: outlines, a title, the right box. */
    private function svg(string $title, string $more = ''): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>'.e($title).'</title>'
            .'<g fill="none" stroke="#000" stroke-width="9" stroke-linecap="round" stroke-linejoin="round">'
            .'<circle cx="425" cy="520" r="260"/><path d="M300 620 Q425 720 550 620"/><circle cx="340" cy="450" r="14" fill="#000"/><rect x="120" y="900" width="610" height="90" fill="#fff"/>'
            .$more.'</g></svg>';
    }

    /** Puts art files in the test's own folder for the first $n planned pages of a category and loads them. */
    private function approved(string $category, int $n): \Illuminate\Support\Collection
    {
        $rows = array_slice(array_values(array_filter(ColoringPages::plan(), fn ($r) => $r['category'] === $category)), 0, $n);
        foreach ($rows as $r) {
            file_put_contents($this->art.'/'.$r['slug'].'.svg', $this->svg($r['title']));
        }
        ColoringPages::sync();

        return ColoringPage::approved()->whereIn('slug', array_column($rows, 'slug'))->orderBy('id')->get();
    }

    /** The image-model path is off unless a test switches it on. */
    private function aiOn(): void
    {
        config(['ai.coloring_draw' => true]);
    }

    private function desk(): User
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('desk'));

        return $admin;
    }

    // ---------- the plan ----------

    public function test_the_plan_is_about_300_pages_with_no_duplicate_and_nobody_elses_names(): void
    {
        $plan = ColoringPages::plan();
        $cats = ColoringPages::categories();
        $this->assertGreaterThanOrEqual(300, count($plan));
        $this->assertSame(count($plan), count(array_unique(array_column($plan, 'slug'))), 'Every address once');
        $this->assertSame(count($plan), count(array_unique(array_map('strtolower', array_column($plan, 'title')))), 'Every title once');
        $per = array_count_values(array_column($plan, 'category'));
        foreach ($cats as $slug => $c) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $slug);
            foreach (['name', 'title', 'lead', 'idea', 'group', 'months'] as $key) {
                $this->assertArrayHasKey($key, $c, $slug);
            }
            $this->assertStringContainsString('Coloring Pages', $c['title'], $slug);
            $this->assertGreaterThanOrEqual(8, $per[$slug] ?? 0, $slug.': enough planned pictures to fill the category');
        }
        $this->assertSame([], array_diff(array_keys($per), array_keys($cats)), 'Every planned page sits in a known category');
        foreach (['lead', 'idea'] as $key) {
            $this->assertSame(count($cats), count(array_unique(array_column($cats, $key))), "No {$key} shared between categories (D432)");
        }
        foreach ($plan as $row) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*-coloring-page$/', $row['slug']);
            $this->assertStringEndsWith(' Coloring Page', $row['title']);
            $this->assertContains($row['age_band'], ColoringPage::AGES, $row['slug']);
            $this->assertGreaterThan(12, strlen($row['subject']), $row['slug']);
            $this->assertLessThanOrEqual(400, strlen($row['subject']), $row['slug']);
        }
        // the categories the owner's search figures ask for
        foreach (['christmas', 'halloween', 'unicorns', 'cute', 'mandalas-and-patterns', 'adults-and-older-kids', 'animals', 'dinosaurs', 'valentines-day', 'winter', 'diwali', 'holi', 'eid', 'durga-puja', 'alphabet', 'numbers'] as $must) {
            $this->assertArrayHasKey($must, $cats);
        }
        $this->assertSame(26, $per['alphabet']);
        $this->assertSame(10, $per['numbers']);

        $text = strtolower(json_encode([$plan, $cats, ColoringArtist::STYLE, ColoringArtist::FOR_AGE], JSON_UNESCAPED_UNICODE));
        foreach (self::BLOCKED as $name) {
            $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($name, '/').'\b/u', $text, "A name that belongs to somebody: {$name}");
        }
    }

    public function test_loading_publishes_our_art_and_a_second_load_changes_nothing(): void
    {
        file_put_contents($this->art.'/elephant-coloring-page.svg', $this->svg('Elephant Coloring Page'));
        file_put_contents($this->art.'/lion-coloring-page.svg', $this->svg('Lion Coloring Page'));
        file_put_contents($this->art.'/not-in-the-plan.svg', $this->svg('Something Else'));
        file_put_contents($this->art.'/giraffe-coloring-page.svg', $this->svg('Giraffe Coloring Page', '<script>alert(1)</script>'));
        $this->artisan('hatpakha:coloring', ['action' => 'load'])
            ->expectsOutputToContain('2 picture(s) newly published')
            ->expectsOutputToContain('not served, giraffe-coloring-page.svg: element not allowed: script')
            ->expectsOutputToContain('not served, not-in-the-plan.svg')->assertSuccessful();
        $n = count(ColoringPages::plan());
        $this->assertSame($n, ColoringPage::count());
        $this->assertSame(['elephant-coloring-page', 'lion-coloring-page'], ColoringPage::approved()->orderBy('slug')->pluck('slug')->all());
        $this->assertSame($n - 2, ColoringPage::planned()->count());
        $el = ColoringPage::where('slug', 'elephant-coloring-page')->firstOrFail();
        $this->assertSame(['Elephant Coloring Page', 'animals', '2-4', 'art', 'media/coloring-test/elephant-coloring-page.svg', 850, 1100], [$el->title, $el->category, $el->age_band, $el->source, $el->image_path, $el->width, $el->height]);
        $this->assertNotNull($el->approved_at);
        $this->assertFileExists(public_path($el->image_path));
        $this->assertFileDoesNotExist(public_path('media/coloring-test/giraffe-coloring-page.svg'), 'A file that fails the check is never put where a browser can fetch it');
        $this->assertFileDoesNotExist(public_path('media/coloring-test/not-in-the-plan.svg'));
        $this->assertStringNotContainsString('script', file_get_contents(public_path($el->image_path)));

        $el->update(['title' => 'Happy Elephant Coloring Page']);
        $before = ColoringPage::orderBy('id')->get()->map->only(['slug', 'status', 'title', 'version', 'approved_at'])->all();
        $this->artisan('hatpakha:coloring', ['action' => 'load'])->expectsOutputToContain('0 picture(s) newly published')->assertSuccessful();
        $this->assertEquals($before, ColoringPage::orderBy('id')->get()->map->only(['slug', 'status', 'title', 'version', 'approved_at'])->all(), 'A second load changes nothing; an edited title stays');

        // the picture changes: a new version in its address; the file goes: the page goes
        file_put_contents($this->art.'/elephant-coloring-page.svg', $this->svg('Elephant Coloring Page', '<circle cx="425" cy="200" r="40"/>'));
        unlink($this->art.'/lion-coloring-page.svg');
        ColoringPages::sync();
        $this->assertNotSame($el->version, $el->fresh()->version);
        $this->assertStringContainsString('cy="200"', file_get_contents(public_path($el->image_path)));
        $lion = ColoringPage::where('slug', 'lion-coloring-page')->firstOrFail();
        $this->assertSame(['planned', null, null], [$lion->status, $lion->source, $lion->image_path]);
        $this->assertFileDoesNotExist(public_path('media/coloring-test/lion-coloring-page.svg'));
        // the seeder (run on every deploy) does the same matching
        file_put_contents($this->art.'/lion-coloring-page.svg', $this->svg('Lion Coloring Page'));
        $this->seed();
        $this->assertSame('approved', $lion->fresh()->status);
    }

    public function test_the_check_lets_through_line_art_only(): void
    {
        $ok = \App\Support\ColoringArt::check($this->svg('Elephant Coloring Page', '<!-- a note --><polygon points="10,10 60,10 35,50" transform="translate(100 100) rotate(10)"/>'));
        $this->assertSame([true, 'Elephant Coloring Page'], [$ok['ok'], $ok['title']]);
        $this->assertStringNotContainsString('a note', $ok['clean'], 'Only the parsed tree is written out again');
        $head = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>T</title>';
        $bad = [
            'script' => $this->svg('T', '<script>alert(1)</script>'),
            'style element' => $this->svg('T', '<style>*{fill:red}</style>'),
            'event attribute' => $this->svg('T', '<circle cx="1" cy="1" r="1" onload="alert(1)"/>'),
            'style attribute' => $this->svg('T', '<circle cx="1" cy="1" r="1" style="fill:red"/>'),
            'link' => $this->svg('T', '<a href="https://example.com"><circle cx="1" cy="1" r="1"/></a>'),
            'image' => $this->svg('T', '<image href="data:image/png;base64,AAAA" width="1" height="1"/>'),
            'use' => $this->svg('T', '<use href="#a"/>'),
            'foreign object' => $this->svg('T', '<foreignObject><p>x</p></foreignObject>'),
            'text' => $this->svg('T', '<text x="1" y="1">Hi</text>'),
            'loose text' => $this->svg('T', 'hello'),
            'xlink' => str_replace('<svg ', '<svg xmlns:xlink="http://www.w3.org/1999/xlink" ', $this->svg('T', '<circle cx="1" cy="1" r="1" xlink:href="#a"/>')),
            'color fill' => $this->svg('T', '<circle cx="1" cy="1" r="1" fill="#f00"/>'),
            'url fill' => $this->svg('T', '<circle cx="1" cy="1" r="1" fill="url(#g)"/>'),
            'gray stroke' => $this->svg('T', '<circle cx="1" cy="1" r="1" stroke="#888"/>'),
            'large black area' => $this->svg('T', '<circle cx="400" cy="400" r="120" fill="#000"/>'),
            'large black path' => $this->svg('T', '<path d="M100 100 L500 100 L500 500 Z" fill="#000"/>'),
            'black on the group' => str_replace('<g fill="none"', '<g fill="#000"', $this->svg('T')),
            'path with other letters' => $this->svg('T', '<path d="M0 0 url(x)"/>'),
            'transform with other words' => $this->svg('T', '<circle cx="1" cy="1" r="1" transform="javascript:alert(1)"/>'),
            'opacity' => $this->svg('T', '<circle cx="1" cy="1" r="1" opacity="0.5"/>'),
            'dashes' => $this->svg('T', '<circle cx="1" cy="1" r="1" stroke-dasharray="4"/>'),
            'wrong box' => str_replace('0 0 850 1100', '0 0 100 100', $this->svg('T')),
            'width on the root' => str_replace('<svg ', '<svg width="850" ', $this->svg('T')),
            'no title' => str_replace('<title>T</title>', '', $this->svg('T')),
            'two titles' => str_replace('<title>T</title>', '<title>T</title><title>U</title>', $this->svg('T')),
            'no namespace' => str_replace(' xmlns="http://www.w3.org/2000/svg"', '', $this->svg('T')),
            'doctype' => '<!DOCTYPE svg [<!ENTITY x "y">]>'.$this->svg('T'),
            'processing instruction' => '<?xml-stylesheet href="a.css"?>'.$this->svg('T'),
            'cdata' => $head.'<![CDATA[<script>]]></svg>',
            'nested svg' => $this->svg('T', '<svg viewBox="0 0 850 1100"></svg>'),
            'broken' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>T</title><g>',
            'too large' => $this->svg('T', str_repeat('<circle cx="1" cy="1" r="1"/>', 900)),
            'empty' => '',
        ];
        foreach ($bad as $what => $svg) {
            $r = \App\Support\ColoringArt::check($svg);
            $this->assertFalse($r['ok'], $what);
            $this->assertNull($r['clean'], $what);
            $this->assertNotSame([], $r['errors'], $what);
        }
    }

    /** The one test that reads the real folder: it passes with whatever files are there, also with none. */
    public function test_every_art_file_in_the_repository_is_valid_planned_titled_and_small(): void
    {
        ColoringPages::$art = null;
        $plan = array_column(ColoringPages::plan(), 'title', 'slug');
        foreach (\App\Support\ColoringArt::files() as $slug => $file) {
            $this->assertArrayHasKey($slug, $plan, basename($file).': the file name is a planned page\'s address');
            $this->assertLessThan(20 * 1024, filesize($file), basename($file));
            $r = \App\Support\ColoringArt::check(file_get_contents($file));
            $this->assertSame([], $r['errors'], basename($file));
            $this->assertSame($plan[$slug], $r['title'], basename($file).': the title is the plan\'s');
            $this->assertStringContainsString('viewBox="0 0 850 1100"', $r['clean']);
        }
        foreach (glob(resource_path('coloring/art/*')) ?: [] as $f) {
            $this->assertStringEndsWith('.svg', $f, 'Only pictures in the art folder');
        }
        $this->assertTrue(true);
    }

    public function test_new_art_shows_on_the_pages_without_anybody_loading_it(): void
    {
        foreach (array_slice(array_values(array_filter(ColoringPages::plan(), fn ($r) => $r['category'] === 'animals')), 0, 4) as $r) {
            file_put_contents($this->art.'/'.$r['slug'].'.svg', $this->svg($r['title']));
        }
        $this->assertSame(0, ColoringPage::count(), 'Nothing loaded: as right after a release whose release tasks did not load');
        $hub = $this->get('/coloring-pages/')->assertOk()->getContent();
        $this->assertStringContainsString('Animal Coloring Pages', $hub);
        $this->assertSame(4, ColoringPage::approved()->count());
        $this->get('/coloring-pages/animals/elephant-coloring-page/')->assertOk();
    }

    public function test_a_corrected_line_in_the_plan_reaches_the_picture_without_anybody_loading_it(): void
    {
        // a plan of its own, written twice (two files: a changed file is a new release)
        $plan = function (string $name, string $tiger, string $lion): string {
            $rows = [['Tiger', $tiger, '6-8'], ['Lion', $lion, '4-6'], ['Bear', 'a round bear beside a honey pot', '2-4'], ['Zebra', 'a zebra on a plain', '6-8'], ['Rabbit', 'a rabbit with a carrot', '2-4']];
            file_put_contents($this->art.'/'.$name, '<?php return '.var_export(['animals' => $rows], true).';');

            return $this->art.'/'.$name;
        };
        ColoringPages::$planFile = $plan('plan-1.php', 'a tiger walking through tall grass', 'a lion on a rock');
        foreach (['tiger', 'bear', 'zebra', 'rabbit'] as $name) {
            file_put_contents($this->art.'/'.$name.'-coloring-page.svg', $this->svg(ucfirst($name).' Coloring Page'));
        }
        ColoringPages::sync();
        $this->assertSame(5, ColoringPage::count());
        $tiger = ColoringPage::where('slug', 'tiger-coloring-page')->firstOrFail();
        $lion = ColoringPage::where('slug', 'lion-coloring-page')->firstOrFail();
        $this->assertSame('a tiger walking through tall grass', $tiger->subject);
        $this->get('/coloring-pages/animals/tiger-coloring-page/')->assertOk()->assertSee('shows a tiger walking through tall grass.');
        // a picture the image model drew from the old line keeps that line
        $lion->forceFill(['source' => 'ai', 'status' => 'approved', 'approved_at' => now(), 'image_path' => 'media/coloring-test/lion.png'])->save();
        $before = [$tiger->version, $tiger->status, (string) $tiger->approved_at];
        $signature = \App\Support\ColoringArt::signature();

        // the release: the same pictures, two lines of the plan rewritten to say what is drawn
        ColoringPages::$planFile = $plan('plan-2.php', 'a tiger sitting between two bamboo stalks', 'a lion asleep');
        $this->assertNotSame($signature, \App\Support\ColoringArt::signature(), 'A changed line of the plan is a reason to match the rows again');
        \Illuminate\Support\Facades\Cache::forget('coloring.art.signature');
        $page = $this->get('/coloring-pages/animals/tiger-coloring-page/')->assertOk();
        $page->assertSee('shows a tiger sitting between two bamboo stalks.')->assertDontSee('tall grass');
        $tiger->refresh();
        $this->assertSame('a tiger sitting between two bamboo stalks', $tiger->subject);
        $this->assertSame($before, [$tiger->version, $tiger->status, (string) $tiger->approved_at], 'Only the sentence changed');
        $this->assertSame('a lion on a rock', $lion->fresh()->subject);
        $this->assertSame(5, ColoringPage::count());
    }

    public function test_the_image_model_path_is_off_unless_switched_on(): void
    {
        $this->fakeModel();
        ColoringCommand::loadPlan();
        $this->assertFalse(ColoringArtist::enabled());
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 2, '--yes' => true])->expectsOutputToContain('switched off (COLORING_AI_DRAW)')->assertSuccessful();
        ColoringPage::first()->queue();
        $this->assertSame(0, ColoringArtist::drawQueued());
        Http::assertNothingSent();
        $this->assertNull(collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->first(fn ($e) => $e->description === 'draw coloring pages'), 'No scheduler line runs for it');

        $this->approved('animals', 4);
        $this->desk();
        $el = ColoringPage::where('slug', 'elephant-coloring-page')->firstOrFail();
        $page = Livewire::test(ListColoringPages::class)->assertActionHidden('drawNext')->assertCanSeeTableRecords([$el])
            ->assertTableActionHidden('redraw', $el)->assertSeeHtml('elephant-coloring-page.svg');
        // an admin hides a picture; loading again does not bring it back; "approve" does
        $page->callTableAction('reject', $el);
        $this->get($el->url())->assertNotFound();
        ColoringPages::sync();
        $this->assertSame('rejected', $el->fresh()->status);
        Livewire::test(ListColoringPages::class, ['activeTab' => 'rejected'])->callTableAction('approve', $el);
        $this->get($el->url())->assertOk();
        Livewire::test(ListColoringPages::class)->callAction('loadPlan');
        $this->assertSame(4, ColoringPage::approved()->count());
    }

    // ---------- drawing ----------

    public function test_a_dry_run_says_the_cost_and_spends_nothing(): void
    {
        $this->aiOn();
        $this->fakeModel();
        ColoringCommand::loadPlan();
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 300, '--dry' => true])
            ->expectsOutputToContain('300 planned picture(s) to draw. Estimated cost: $18.00')
            ->expectsOutputToContain('nothing was spent')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertSame(0, AiUsage::count());
        $this->assertSame(0, ColoringPage::where('status', '!=', 'planned')->count());
    }

    public function test_drawing_asks_first_stores_the_sheet_and_leaves_it_for_a_person(): void
    {
        $this->aiOn();
        $this->fakeModel();
        ColoringCommand::loadPlan();
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 2, '--category' => 'animals'])
            ->expectsConfirmation('Draw 2 picture(s) for about $0.12?', 'no')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 2, '--category' => 'animals', '--yes' => true])->assertSuccessful();
        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            $prompt = $request['prompt'];

            return $request['size'] === '1024x1536' && $request['model'] === 'img-model'
                && str_contains($prompt, 'coloring book') && str_contains($prompt, 'No shading') && str_contains($prompt, 'no text, letters, numbers')
                && str_contains($prompt, 'a friendly elephant') && str_contains($prompt, 'For ages 2 to 4')
                && ! str_contains($prompt, 'gouache');   // not the covers' prompt
        });
        $el = ColoringPage::where('slug', 'elephant-coloring-page')->firstOrFail();
        $this->assertSame('drawn', $el->status);
        $this->assertSame([2550, 3300, 1], [$el->width, $el->height, $el->attempts]);
        $this->assertEqualsWithDelta(0.06, $el->cost_usd, 0.0001);
        $this->assertStringStartsWith('media/coloring-test/elephant-coloring-page-', $el->image_path);
        $this->assertFileExists(public_path($el->image_path));
        foreach (ColoringPages::WIDTHS as $w) {
            $this->assertFileExists(public_path(ColoringPages::variant($el->image_path, $w)));
        }
        // the sheet: US Letter portrait, two colours only, white at the corners (margins), black somewhere in the middle
        $png = imagecreatefrompng(public_path($el->image_path));
        $this->assertSame([2550, 3300], [imagesx($png), imagesy($png)]);
        $this->assertFalse(imageistruecolor($png));
        $this->assertSame(2, imagecolorstotal($png));
        $at = fn (int $x, int $y) => imagecolorsforindex($png, imagecolorat($png, $x, $y))['red'];
        $this->assertSame(255, $at(20, 20));
        $this->assertSame(255, $at(2530, 3280));
        $run = count(array_filter(range(400, 2900, 10), fn (int $y) => $at(1275, $y) === 0));
        $this->assertGreaterThan(20, $run, 'The filled dot of the fixture, enlarged with the drawing and centred on the sheet');
        $this->assertSame(0, count(array_filter(range(0, 3299, 10), fn (int $y) => $at(60, $y) === 0)), 'Nothing in the half-inch margin');
        $this->assertSame(2, AiUsage::where('purpose', 'image')->count(), 'In the spend log, under the designer');
        $this->assertEqualsWithDelta(0.12, (float) AiUsage::sum('cost_usd'), 0.0001);

        // drawn is not public (D42)
        $this->assertSame(0, ColoringPage::approved()->count());
        $this->get('/coloring-pages/animals/elephant-coloring-page/')->assertNotFound();
        $this->get('/coloring-pages/animals/')->assertNotFound();
        $this->assertStringNotContainsString('coloring-pages', $this->get('/sitemap-pages.xml')->getContent());
    }

    public function test_alphabet_and_number_sheets_may_show_their_one_character_and_nothing_else(): void
    {
        ColoringCommand::loadPlan();
        $a = ColoringArtist::prompt(ColoringPage::where('slug', 'letter-a-coloring-page')->firstOrFail());
        $this->assertStringContainsString('The only writing in the picture is the capital and small letter A', $a);
        $this->assertStringContainsString('No other text', $a);
        $seven = ColoringArtist::prompt(ColoringPage::where('slug', 'number-7-coloring-page')->firstOrFail());
        $this->assertStringContainsString('the numeral 7, drawn once', $seven);
        $this->assertStringContainsString('Absolutely no text', ColoringArtist::prompt(ColoringPage::where('slug', 'school-bus-coloring-page')->firstOrFail()));
        $this->assertStringContainsString('For teenagers and adults', ColoringArtist::prompt(ColoringPage::where('slug', 'detailed-mandala-coloring-page')->firstOrFail()));
    }

    public function test_the_check_turns_down_black_empty_gray_and_colored_pictures(): void
    {
        $this->aiOn();
        ColoringCommand::loadPlan();
        $look = fn (?array $fill) => ColoringArtist::look(imagecreatefromstring($this->picture($fill)))['reject'];
        $this->assertNull($look(null), 'Clean outlines pass');
        $this->assertSame('mostly black', $look([0, 0, 0]));
        $this->assertSame('mostly empty', $look([255, 255, 255]));
        $this->assertSame('large gray areas (shading)', $look([150, 150, 150]));
        $this->assertSame('large colored areas', $look([230, 60, 60]));

        $this->fakeModel($this->picture([150, 150, 150]));
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 1, '--category' => 'birds', '--yes' => true])->assertSuccessful();
        $owl = ColoringPage::where('slug', 'owl-coloring-page')->firstOrFail();
        $this->assertSame(['rejected', 'check: large gray areas (shading)'], [$owl->status, $owl->note]);
        $this->assertNotNull($owl->image_path, 'Kept, so the owner can look and overrule');
        // D273: what was turned down is not drawn again by itself
        $this->assertFalse(ColoringPages::nextToDraw(400)->contains('id', $owl->id));
    }

    public function test_nothing_is_drawn_while_ai_is_off_and_a_failing_row_is_left_alone_after_three_tries(): void
    {
        Http::fake(['*/images/generations' => Http::response(['error' => ['message' => 'no']], 500)]);
        ColoringCommand::loadPlan();
        $this->aiOn();
        config(['ai.enabled' => false]);
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 2, '--yes' => true])->expectsOutputToContain('Not drawn: AI is switched off')->assertSuccessful();
        Http::assertNothingSent();
        $row = ColoringPage::where('slug', 'elephant-coloring-page')->firstOrFail();
        $row->queue();
        $this->assertSame(0, ColoringArtist::drawQueued());
        $this->assertNotNull($row->fresh()->queued_at, 'It waits for the switch');

        config(['ai.enabled' => true]);
        foreach ([1, 2, 3] as $try) {
            $this->assertStringStartsWith('image API 500', ColoringArtist::draw($row->fresh()));
        }
        $row->refresh();
        $this->assertSame(['planned', 3, 0.0], [$row->status, $row->attempts, $row->cost_usd], 'A failed call costs nothing and is counted');
        $this->assertFalse(ColoringPages::nextToDraw(400)->contains('id', $row->id));
    }

    public function test_the_drawing_order_follows_the_season_and_the_most_searched(): void
    {
        ColoringCommand::loadPlan();
        $order = ColoringPages::nextToDraw(400)->pluck('category')->unique()->values()->all();
        $this->assertSame(ColoringPages::DRAW_FIRST, array_slice($order, 0, count(ColoringPages::DRAW_FIRST)));
        $this->assertSame(['dinosaurs'], ColoringPages::nextToDraw(5, 'dinosaurs')->pluck('category')->unique()->all());
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--category' => 'no-such', '--dry' => true])->assertFailed();
        $this->artisan('hatpakha:coloring', ['action' => 'status'])->expectsOutputToContain('none yet')->assertSuccessful();
    }

    // ---------- the public pages ----------

    public function test_with_no_approved_picture_the_hub_offers_the_sheets_we_already_have_and_is_not_indexed(): void
    {
        ColoringCommand::loadPlan();
        $html = $this->get('/coloring-pages/')->assertOk()->getContent();
        $this->get('/coloring-pages')->assertStatus(301)->assertRedirect(url('/coloring-pages').'/');
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<title>Free Printable Coloring Pages for Kids | Hatpakha</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('noindex, follow', $html, 'A coloring hub without coloring pictures is not offered to search');
        $this->assertStringContainsString('Ready to print today', $html);
        $this->assertStringContainsString('href="'.url('/color-by-number').'/"', $html);
        $this->assertStringContainsString('href="'.url('/printable-activities').'/"', $html);
        foreach (\App\Support\ActivityPacks::slugs() as $pack) {
            $this->assertStringContainsString('href="'.url('/'.$pack).'/"', $html);
        }
        $this->assertStringNotContainsString('cl-cats', $html, 'No empty grid');
        $this->assertStringNotContainsString('cl-grid', $html);
        $this->assertStringNotContainsString('In season now', $html);
        $this->assertStringNotContainsString('media/coloring', $html);
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/og/card-english.jpg').'"', $html);
        $this->assertStringContainsString('"FAQPage"', $html);
        $this->assertStringNotContainsString(url('/coloring-pages'), $this->get('/sitemap-pages.xml')->getContent());
        $this->assertSame([ColoringPages::HUB], array_column(ColoringPages::pages(), 'slug'));
        foreach (array_keys(ColoringPages::categories()) as $slug) {
            $this->get('/coloring-pages/'.$slug.'/')->assertNotFound();
        }
    }

    public function test_only_approved_pictures_are_public_and_a_thin_category_is_hidden_and_noindex(): void
    {
        $animals = $this->approved('animals', 4);
        $birds = $this->approved('birds', 3);
        $christmas = $this->approved('christmas', 5);
        $waiting = ColoringPage::planned()->inCategory('animals')->first();
        $waiting->forceFill(['status' => 'drawn', 'source' => 'ai', 'image_path' => 'media/coloring-test/waiting.png'])->save();   // an image-model proposal nobody approved
        $this->assertSame(['animals' => 4, 'christmas' => 5], ColoringPages::listed());

        // the hub: listed categories only, indexed now, the season's strip
        $hub = $this->get('/coloring-pages/')->assertOk()->getContent();
        $this->assertStringNotContainsString('noindex', $hub);
        $this->assertStringContainsString('href="'.url('/coloring-pages/animals').'/"', $hub);
        $this->assertStringContainsString('Animal Coloring Pages', $hub);
        $this->assertStringNotContainsString(url('/coloring-pages/birds'), $hub, 'A thin category is not listed');
        $this->assertStringNotContainsString('Ready to print today', $hub);
        $this->assertStringContainsString('In season now', $hub);
        $this->assertSame(['christmas'], ColoringPages::seasonal(), 'December: Christmas is in season; winter has no pictures yet');
        $this->assertStringContainsString('"CollectionPage"', $hub);
        $this->assertStringContainsString('Coloring Sheets', $hub);

        // a listed category
        $cat = $this->get('/coloring-pages/animals/')->assertOk()->getContent();
        $this->get('/coloring-pages/animals')->assertStatus(301)->assertRedirect(url('/coloring-pages/animals').'/');
        $this->assertStringContainsString('<title>Animal Coloring Pages: Free Printable | Hatpakha</title>', $cat);
        $this->assertStringContainsString('index, follow', $cat);
        $this->assertStringNotContainsString('noindex', $cat);
        $this->assertSame(1, substr_count($cat, '<h1'));
        $this->assertSame(4, substr_count($cat, 'class="cl-tile"'));
        foreach ($animals as $p) {
            $this->assertStringContainsString('href="'.$p->url().'"', $cat);
        }
        $this->assertStringNotContainsString($waiting->slug, $cat, 'Drawn but not approved: not shown');
        $this->assertMatchesRegularExpression('/<img src="[^"]+\/media\/coloring-test\/[a-z-]+\.svg\?v=[0-9a-f]{10}" alt="[^"]+coloring page: [^"]+" width="425" height="550" loading="eager"/', $cat);
        $this->assertStringContainsString('"ItemList"', $cat);
        $this->assertStringContainsString('"BreadcrumbList"', $cat);

        // a thin category answers, but is not for search engines
        $thin = $this->get('/coloring-pages/birds/')->assertOk()->getContent();
        $this->assertStringContainsString('noindex, follow', $thin);
        $this->assertStringContainsString('noindex, follow', $this->get($birds[0]->url())->assertOk()->getContent());

        // one picture
        $p = $animals[0];
        $this->assertSame(url('/coloring-pages/animals/elephant-coloring-page').'/', $p->url());
        $html = $this->get($p->url())->assertOk()->getContent();
        $this->get(rtrim($p->url(), '/'))->assertStatus(301)->assertRedirect($p->url());
        $this->assertStringContainsString('<title>Elephant Coloring Page: Free Printable | Hatpakha</title>', $html);
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.$p->url().'"', $html);
        // an SVG is no share picture: the English card until the JPEG is made, then the JPEG
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/og/card-english.jpg').'"', $html);
        @mkdir(public_path('images/coloring-test'));
        file_put_contents(public_path('images/coloring-test/elephant-coloring-page-share.jpg'), 'jpeg');
        $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/coloring-test/elephant-coloring-page-share.jpg').'"', $this->get($p->url())->getContent());
        $this->assertStringContainsString('"ImageObject"', $html);
        $this->assertStringContainsString('"contentUrl":"'.$p->png().'"', $html);
        $this->assertStringContainsString('"encodingFormat":"image/svg+xml"', $html);
        // D514: Search Console's two image fields point at the page that says how the pictures may be used
        $terms = json_encode(\App\Support\Url::to(\App\Support\KidsDoor::TERMS), JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('"license":'.$terms, $html);
        $this->assertStringContainsString('"acquireLicensePage":'.$terms, $html);
        $this->get(\App\Support\KidsDoor::TERMS.'/')->assertOk();
        $this->assertStringContainsString('alt="Elephant coloring page: a friendly elephant standing in grass', $html);
        $this->assertStringContainsString('<img src="'.$p->png().'" alt="Elephant coloring page', $html);
        $this->assertMatchesRegularExpression('/elephant-coloring-page\.svg\?v=[0-9a-f]{10}" alt="[^"]+" width="850" height="1100" fetchpriority="high"/', $html);
        // print (the picture alone, with the small credit) and download (a PNG made in the browser; the SVG without JavaScript)
        $this->assertStringContainsString('data-tool="coloring"', $html);
        $this->assertStringContainsString('data-cl-sheet', $html);
        $this->assertStringContainsString('<span class="cl-foot" aria-hidden="true">hatpakha.com</span>', $html);
        $this->assertMatchesRegularExpression('/<button type="button"[^>]*data-cl-print/', $html);
        $this->assertStringContainsString('<a href="'.$p->png().'" download="elephant-coloring-page.svg" class="cl-download" data-cl-download  data-cl-png="elephant-coloring-page.png"', preg_replace('/ {2,}/', '  ', $html));
        $this->assertStringNotContainsString('onclick', $html, 'No inline handlers (CSP)');
        // the text comes from the row
        $this->assertStringContainsString('This Elephant coloring page shows a friendly elephant standing in grass', $html);
        $this->assertStringContainsString('very thick outlines', $html);
        $this->assertStringContainsString('Original line art by Hatpakha. Free to print for home and classroom use.', $html);
        // without the page's random codes (nonce, form token, encoded data), which can hold any two letters by chance
        $this->assertStringNotContainsString('AI', preg_replace('/[A-Za-z0-9+\/=_-]{20,}/', '', $html));
        $this->assertSame(3, substr_count($html, 'class="cl-tile"'), 'The other three animals');

        // not approved, another category's address, unknown: no page
        $this->get('/coloring-pages/animals/'.$waiting->slug.'/')->assertNotFound();
        $this->get('/coloring-pages/birds/elephant-coloring-page/')->assertNotFound();
        $this->get('/coloring-pages/no-such-category/')->assertNotFound();
        $this->get('/coloring-pages/animals/no-such-coloring-page/')->assertNotFound();

        // hiding it takes it off the site
        $p->reject();
        $this->get($p->url())->assertNotFound();
        $this->assertSame(['christmas' => 5], ColoringPages::listed(), 'Three animals left: the category is thin again');
    }

    public function test_no_two_picture_pages_share_a_paragraph(): void
    {
        ColoringCommand::loadPlan();
        $seen = [];
        foreach (ColoringPage::all() as $p) {
            foreach (ColoringPages::about($p) as $para) {
                $this->assertArrayNotHasKey($para, $seen, $p->slug);
                $seen[$para] = true;
            }
        }
    }

    public function test_a_long_category_has_real_pages_with_their_own_addresses(): void
    {
        $this->approved('alphabet', 26);
        $one = $this->get('/coloring-pages/alphabet/')->assertOk()->getContent();
        $this->assertSame(24, substr_count($one, 'class="cl-tile"'));
        $this->assertStringContainsString('href="'.url('/coloring-pages/alphabet').'/?page=2" rel="next"', $one);
        $this->assertStringNotContainsString('noindex', $one);
        $two = $this->get('/coloring-pages/alphabet/?page=2')->assertOk()->getContent();
        $this->assertSame(2, substr_count($two, 'class="cl-tile"'));
        $this->assertStringContainsString('noindex, follow', $two, 'docs/SEO.md: page 2 onward');
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/coloring-pages/alphabet').'/?page=2"', $two);
        $this->assertStringContainsString('(Page 2)', $two);
        $this->assertStringContainsString('href="'.url('/coloring-pages/alphabet').'/" rel="prev"', $two);
        $this->get('/coloring-pages/alphabet?page=2')->assertStatus(301)->assertRedirect(url('/coloring-pages/alphabet').'/?page=2');
        $this->get('/coloring-pages/alphabet/?page=1')->assertStatus(301)->assertRedirect(url('/coloring-pages/alphabet').'/');
        $this->get('/coloring-pages/alphabet/?page=3')->assertNotFound();
        $this->get('/coloring-pages/alphabet/?page=abc')->assertNotFound();
    }

    /** UX review 2026-12-22: Number 10 came second (after 1) and a picture had no way to the next one. */
    public function test_numbers_are_in_counting_order_and_a_picture_leads_to_the_one_before_and_after(): void
    {
        $this->approved('numbers', 10);
        $html = $this->get('/coloring-pages/numbers/')->assertOk()->getContent();
        preg_match_all('~<a href="[^"]*/coloring-pages/numbers/number-(\d+)-coloring-page/" class="cl-tile"~', $html, $m);
        $this->assertSame(array_map('strval', range(1, 10)), $m[1]);
        $this->assertSame('number-1-coloring-page', ColoringPages::covers(['numbers'])['numbers']->slug);
        $locs = array_values(array_filter(array_column(ColoringPages::sitemap(), 'loc'), fn ($l) => str_contains($l, '/numbers/number-')));
        $this->assertStringContainsString('number-2-', $locs[1]);
        $this->assertStringContainsString('number-10-', $locs[9]);

        $step = fn (string $slug) => (preg_match('~<nav class="cl-step".*?</nav>~s', $this->get('/coloring-pages/numbers/'.$slug.'/')->assertOk()->getContent(), $n) ? $n[0] : '');
        $two = $step('number-2-coloring-page');
        $this->assertMatchesRegularExpression('~<a href="[^"]*/number-1-coloring-page/" class="cl-step-prev"><span aria-hidden="true">← </span><span class="tl-sr">Previous: </span>Number 1</a>~', $two);
        $this->assertMatchesRegularExpression('~<a href="[^"]*/number-3-coloring-page/" class="cl-step-next"><span class="tl-sr">Next: </span>Number 3<span aria-hidden="true"> →</span></a>~', $two);
        $this->assertStringContainsString('/number-10-coloring-page/', $step('number-9-coloring-page'));
        $one = $step('number-1-coloring-page');
        $this->assertStringNotContainsString('cl-step-prev', $one, 'the first has no Previous');
        $this->assertStringContainsString('/number-2-coloring-page/', $one);
        $ten = $step('number-10-coloring-page');
        $this->assertStringContainsString('/number-9-coloring-page/', $ten);
        $this->assertStringNotContainsString('cl-step-next', $ten, 'the last has no Next');
        // under the buttons, inside the picture's box, and before the first ad
        $page = $this->get('/coloring-pages/numbers/number-2-coloring-page/')->getContent();
        $this->assertLessThan(strpos($page, 'data-cl-step'), strpos($page, 'data-cl-download'));
        $this->assertLessThan(strpos($page, 'class="cl-about"'), strpos($page, 'data-cl-step'));

        // the letters keep the plan's order, A to Z
        $this->approved('alphabet', 26);
        preg_match_all('~/coloring-pages/alphabet/letter-([a-z])-coloring-page/" class="cl-tile"~', $this->get('/coloring-pages/alphabet/')->getContent(), $a);
        $this->assertSame(range('a', 'x'), $a[1]);
    }

    public function test_the_sitemap_has_listed_categories_and_their_pictures_with_the_image(): void
    {
        $animals = $this->approved('animals', 4);
        $birds = $this->approved('birds', 2);
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.url('/coloring-pages').'/</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/coloring-pages/animals').'/</loc>', $xml);
        foreach ($animals as $p) {
            $this->assertStringContainsString('<loc>'.$p->url().'</loc>', $xml);
            $this->assertStringContainsString('<image:loc>'.e($p->png()).'</image:loc>', $xml);
        }
        $this->assertStringNotContainsString('coloring-pages/birds', $xml, 'A thin category and its pictures are left out');
        $this->assertStringNotContainsString('?page=', $xml);
    }

    public function test_the_catalogue_for_the_landing_page_resolves_and_the_address_is_reserved(): void
    {
        $this->approved('animals', 4);
        $this->approved('diwali', 4);
        $pages = ColoringPages::pages();
        $this->assertSame(['coloring-pages', 'coloring-pages/animals', 'coloring-pages/diwali'], array_column($pages, 'slug'));
        foreach ($pages as $page) {
            foreach (['slug', 'url', 'title', 'blurb', 'group', 'ages', 'country', 'thumb'] as $key) {
                $this->assertArrayHasKey($key, $page);
            }
            $this->assertNotNull($page['thumb']);
            $this->get(parse_url($page['url'], PHP_URL_PATH))->assertOk();
        }
        $this->assertSame(['both', 'both', 'in'], array_column($pages, 'country'));

        $this->assertContains('coloring-pages', ColoringPages::reservedSlugs());
        $post = $this->makePost(['slug' => 'coloring-pages']);
        $this->assertNotSame('coloring-pages', $post->fresh()->slug, 'A piece can never take the address');
    }

    public function test_ads_come_after_the_picture_and_its_text_never_beside_the_buttons(): void
    {
        config(['services.adsense.slots' => ['list' => '6', 'english' => '8', 'tool_faq' => '9']]);
        $this->asLiveSite();
        $animals = $this->approved('animals', 4);
        $html = $this->get($animals[0]->url())->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="hp-ad-pending"'));
        $this->assertStringContainsString('>Advertisement<', $html);
        $this->assertStringContainsString('min-height: 250px', $html, 'Reserved height: no layout shift');
        $first = strpos($html, 'class="hp-ad-pending"');
        $this->assertGreaterThan(strpos($html, 'data-cl-download'), $first);
        $this->assertGreaterThan(strpos($html, 'class="cl-credit"'), $first, 'The whole text sits between the buttons and the first ad');
        $actions = substr($html, strpos($html, 'class="cl-show"'), strpos($html, 'class="cl-about"') - strpos($html, 'class="cl-show"'));
        $this->assertStringNotContainsString('hp-ad', $actions);

        $this->approved('alphabet', 26);
        $grid = $this->get('/coloring-pages/alphabet/')->getContent();
        $this->assertSame(2, substr_count($grid, 'class="hp-ad-pending"'), 'One between the two rows of twelve, one after the grid');
        $this->assertLessThan(strpos($grid, 'class="hp-ad-pending"'), strpos($grid, 'class="cl-tile"'), 'Never above the first pictures');
        $hub = $this->get('/coloring-pages/')->getContent();
        $this->assertLessThan(strpos($hub, 'class="hp-ad-pending"'), strpos($hub, 'class="cl-cat"'));
    }

    // ---------- the desk ----------

    public function test_the_desk_lists_drawn_pictures_and_only_a_persons_click_publishes(): void
    {
        $this->aiOn();
        $this->fakeModel();
        ColoringCommand::loadPlan();
        $admin = $this->desk();
        $this->artisan('hatpakha:coloring', ['action' => 'draw', '--limit' => 3, '--category' => 'animals', '--yes' => true])->assertSuccessful();
        [$elephant, $lion, $giraffe] = ColoringPage::drawn()->orderBy('id')->get()->all();

        $page = Livewire::test(ListColoringPages::class)
            ->assertCanSeeTableRecords([$elephant, $lion, $giraffe])
            ->assertSee('দেখার অপেক্ষায়: ৩')->assertSee('এ পর্যন্ত খরচ: $০.১৮')
            ->assertSeeHtml(e($elephant->webp(900)));
        $this->assertSame([], \App\Filament\Support\Safe::$failed);
        $this->assertSame('৩', \App\Filament\Resources\ColoringPages\ColoringPageResource::getNavigationBadge());

        $page->callTableAction('approve', $elephant);
        $elephant->refresh();
        $this->assertSame(['approved', $admin->id], [$elephant->status, $elephant->approved_by]);
        $this->assertNotNull($elephant->approved_at);
        $this->get($elephant->url())->assertOk();

        $page->callTableAction('reject', $lion);
        $this->assertSame('rejected', $lion->fresh()->status);

        $page->callTableAction('retitle', $giraffe, ['title' => ' Tall Giraffe <b>Coloring</b> Page ']);
        $this->assertSame('Tall Giraffe Coloring Page', $giraffe->fresh()->title);
        $this->assertSame('giraffe-coloring-page', $giraffe->fresh()->slug, 'The address stays');

        // draw again: on the list, drawn by the scheduler, a new file, the old one gone, approval needed again
        $old = $elephant->image_path;
        Livewire::test(ListColoringPages::class, ['activeTab' => 'all'])->callTableAction('redraw', $elephant);
        $elephant->refresh();
        $this->assertNotNull($elephant->queued_at);
        $this->assertSame('drawn', $elephant->status, 'Off the site until the new picture is approved');
        $this->get($elephant->url())->assertNotFound();
        $this->assertSame(1, ColoringArtist::drawQueued());
        $elephant->refresh();
        $this->assertNull($elephant->queued_at);
        $this->assertNotSame($old, $elephant->image_path);
        $this->assertFileDoesNotExist(public_path($old));
        $this->assertSame(2, $elephant->attempts);

        // bulk approve
        Livewire::test(ListColoringPages::class)->callTableBulkAction('approveSelected', [$elephant, $giraffe]);
        $this->assertSame(2, ColoringPage::approved()->count());
        $this->assertSame('rejected', $lion->fresh()->status);
    }

    public function test_draw_next_20_shows_the_cost_takes_a_category_and_draws_nothing_inside_the_request(): void
    {
        $this->aiOn();
        $this->fakeModel();
        ColoringCommand::loadPlan();
        $this->desk();
        $page = Livewire::test(ListColoringPages::class);
        $this->assertStringContainsString('$1.20', (string) $page->instance()->getAction('drawNext')->getModalDescription(), 'The cost is said before the click');
        $page->callAction('drawNext');
        Http::assertNothingSent();
        $this->assertSame(20, ColoringPage::whereNotNull('queued_at')->count());
        $this->assertSame(['valentines-day', 'winter', 'animals'], ColoringPage::whereNotNull('queued_at')->orderBy('queued_at')->orderBy('id')->get()
            ->sortBy(fn ($p) => ColoringPages::drawRank($p->category))->pluck('category')->unique()->values()->all());
        $this->assertSame(0, ColoringPage::where('status', '!=', 'planned')->count());

        Livewire::test(ListColoringPages::class)->callAction('drawNext', ['category' => 'dinosaurs']);
        $this->assertSame(8, ColoringPage::whereNotNull('queued_at')->inCategory('dinosaurs')->count(), 'A category has eight');

        $this->assertSame(2, ColoringArtist::drawQueued(), 'Two a minute, by the scheduler');
        Http::assertSentCount(2);
        $this->assertSame(2, ColoringPage::drawn()->count());
        $this->assertSame(0, ColoringPage::approved()->count(), 'Drawing never publishes');

        // an editor may look but neither publish nor spend
        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(ListColoringPages::class)->assertActionHidden('drawNext')
            ->assertTableActionHidden('approve', ColoringPage::drawn()->first())
            ->assertTableActionHidden('redraw', ColoringPage::drawn()->first());
    }
}
