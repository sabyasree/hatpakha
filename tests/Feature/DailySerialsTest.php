<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Ai\Marketer;
use App\Ai\SerialWriter;
use App\Enums\Role;
use App\Models\Author;
use App\Models\EditorTask;
use App\Models\Post;
use App\Models\Section;
use App\Models\Serial;
use App\Models\User;
use App\Support\Handover;
use App\Support\SerialArt;
use App\Support\SerialDay;
use App\Support\SerialDesk;
use App\Support\SerialShelf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * D434 (owner, 2026-12-16: "Desk writing serials change to daily episode. User submitted serials, keep each Saturday…
 * make the desk written serials 30-35 episodes", published "by itself after checks", pictures "poster + every 5th
 * episode") and D437 (the ready-written serials, "one episode a day").
 */
class DailySerialsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Section $section;

    private ?string $shelf = null;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-16 12:00:00', 'Asia/Kolkata'));   // a Wednesday
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k', 'ai.openai.key' => null]);
        $this->owner = User::factory()->create(['role' => Role::Admin]);
        Author::firstOrCreate(['slug' => 'hatpakha-desk'], ['display_name' => 'হাতপাখা ডেস্ক', 'is_desk' => true]);
        $this->section = Section::firstOrCreate(['slug' => 'dharabahik'], ['name_bn' => 'ধারাবাহিক', 'format' => 'prose']);
    }

    protected function tearDown(): void
    {
        Claude::$fake = null;
        Carbon::setTestNow();
        if ($this->shelf) {
            File::deleteDirectory($this->shelf);
        }
        parent::tearDown();
    }

    private function ist(string $at): Carbon
    {
        return Carbon::parse($at, 'Asia/Kolkata')->utc();   // the same moment, as the database keeps it
    }

    private function when(?Carbon $at): string
    {
        return $at->copy()->timezone('Asia/Kolkata')->format('Y-m-d H:i');
    }

    /** A running desk serial with a plan of $planned episodes. */
    private function serial(array $over = [], int $planned = 8): Serial
    {
        return Serial::create($over + ['title' => 'নোনা হাওয়া', 'logline' => 'সমুদ্রের ধারের এক বাড়িতে রোজ রাতে আলো জ্বলে।', 'genre' => 'অলৌকিক', 'writer' => 'serial_ghost',
            'status' => 'active', 'slug' => 'nona-hawa-'.uniqid(), 'day' => 6, 'cadence' => 'daily', 'started_at' => now(),
            'bible' => ['setting' => 'দিঘার কাছে এক গ্রাম', 'characters' => [['name' => 'মৃণাল', 'role' => 'স্কুলশিক্ষক']],
                'episodes' => array_map(fn ($i) => ['title' => 'রাত '.$i, 'beat' => 'আলো জ্বলে '.$i], range(1, $planned)), 'cover_prompt' => 'a house by the sea at night']])->fresh();
    }

    private function episode(Serial $s, int $n, array $over = []): Post
    {
        $p = $this->makePost($over + ['slug' => 'ep-'.$s->id.'-'.$n.'-'.uniqid(), 'title' => $s->title.' (পর্ব '.$n.'): রাত', 'serial_id' => $s->id, 'episode_no' => $n,
            'section_id' => $this->section->id, 'format' => 'prose', 'status' => 'published', 'published_at' => now()->subDay(),
            'body_html' => '<p>'.str_repeat('মৃণাল জানলার দিকে তাকাল। ', 300).'</p>']);

        return $p->fresh();
    }

    public function test_a_daily_serial_takes_the_next_free_morning_and_a_weekly_one_keeps_its_saturday(): void
    {
        $daily = $this->serial();
        $this->assertTrue($daily->isDaily());
        $this->assertSame('2026-12-17 09:00', $this->when($daily->nextEpisodeAt()), 'After 8am: tomorrow morning');
        $this->episode($daily, 1, ['status' => 'scheduled', 'published_at' => $this->ist('2026-12-17 09:00')]);
        $this->assertSame('2026-12-18 09:00', $this->when($daily->nextEpisodeAt()), 'Never two on one day');
        $second = $this->episode($daily, 2, ['status' => 'scheduled', 'published_at' => $this->ist('2026-12-18 09:00')]);
        $this->assertSame('2026-12-18 09:00', $this->when($daily->nextEpisodeAt($second->id)), 'An episode\'s own day is free for itself');

        Carbon::setTestNow($this->ist('2026-12-20 07:30'));
        $fresh = $this->serial(['title' => 'ভোরের ডাক']);
        $this->assertSame('2026-12-20 09:00', $this->when($fresh->nextEpisodeAt()), 'Early in the morning: today at nine');
        Carbon::setTestNow($this->ist('2026-12-20 08:30'));
        $this->assertSame('2026-12-21 09:00', $this->when($fresh->nextEpisodeAt()), 'Less than an hour ahead: tomorrow');
        Carbon::setTestNow($this->ist('2026-12-16 12:00'));

        // A writer's serial and the detective series: Saturday, as before (D269).
        $writer = Serial::create(['title' => 'লেখকের গল্প', 'status' => 'active', 'slug' => 'lekhoker-golpo', 'day' => 6, 'user_id' => User::factory()->create()->id])->fresh();
        $case = Serial::create(['title' => 'পাকড়াশীর প্রুফ: খাম', 'status' => 'active', 'slug' => 'kham', 'day' => 6, 'writer' => 'serial_detective'])->fresh();
        foreach ([$writer, $case] as $weekly) {
            $this->assertSame('weekly', $weekly->cadence);
            $this->assertSame('2026-12-19 09:00', $this->when($weekly->nextEpisodeAt()), 'The next Saturday');
            $this->assertFalse($weekly->isEpisodeDay($this->ist('2026-12-17 09:00')));
            $this->assertSame('প্রতি শনিবার নতুন পর্ব', $weekly->cadenceLine());
            $this->assertSame('শনিবার', $weekly->nextWord());
            $this->assertTrue($weekly->paintsEpisode(2), 'A weekly serial: every episode has its picture');
            $this->assertTrue($weekly->marketsEpisode(2));
        }
        $this->episode($writer, 1, ['published_at' => $this->ist('2026-12-19 09:00'), 'status' => 'scheduled']);
        $this->assertSame('2026-12-26 09:00', $this->when($writer->nextEpisodeAt()));

        $this->assertTrue($daily->isEpisodeDay($this->ist('2026-12-17 09:00')));
        $this->assertSame(['প্রতিদিন নতুন পর্ব', 'প্রতিদিন', 'রোজ সকালে নতুন পর্ব'], [$daily->cadenceLine(), $daily->cadenceShort(), $daily->cadenceMorning()]);
        $this->assertSame('কাল সকালে', $daily->nextWord());
        Carbon::setTestNow($this->ist('2026-12-17 07:00'));
        $this->assertSame('আজ', $daily->nextWord(), 'The next episode is this morning');
        Carbon::setTestNow($this->ist('2026-12-16 12:00'));

        // The desk's rule for a publishing time: any day for a daily serial, Saturday only for a weekly one.
        $failed = function (?Post $post, string $at): bool {
            $said = false;
            (SerialDay::rule($post))('at', $at, function () use (&$said) { $said = true; });

            return $said;
        };
        $this->assertFalse($failed($second, '2026-12-17 09:00'));
        $this->assertTrue($failed($this->episode($writer, 2, ['status' => 'pending']), '2026-12-17 09:00'));
        $this->assertFalse($failed($writer->episodes()->where('episode_no', 2)->first(), '2026-12-26 09:00'));

        // Readers see the right words.
        $this->episode($daily, 3, ['published_at' => now()->subHour()]);
        $this->get($daily->url())->assertOk()->assertSee('প্রতিদিন নতুন পর্ব')->assertDontSee('প্রতি শনিবার');
        $this->get('/dharabahik/')->assertOk()->assertSee('প্রতিদিন');
    }

    public function test_the_plan_of_a_new_desk_serial_is_long_and_daily_and_never_written_past_its_end(): void
    {
        $asked = [];
        Claude::$fake = function ($purpose, $user, $schema) use (&$asked) {
            $asked[] = [$user, $schema];

            return in_array('cover_prompt', $schema['required'] ?? [], true)
                ? ['title' => 'দুই ঘর', 'logline' => 'বিয়ের পরের দিন সকালে দুজন অচেনা মানুষ।', 'setting' => 'বর্ধমান', 'characters' => [['name' => 'ঈশিতা', 'role' => 'নতুন বউ']],
                    // the first answer is too short: it is asked for once more
                    'episodes' => array_fill(0, count($asked) === 1 ? 12 : 32, ['title' => 'সকাল', 'beat' => 'চা']), 'cover_prompt' => 'two cups of tea']
                : ['episode' => ['title' => 'সকাল', 'paragraphs' => ['ঈশিতা চায়ের কাপ নামিয়ে রাখল।'], 'summary' => 'প্রথম সকাল।', 'image_prompt' => 'two cups', 'teaser' => 'আলমারিতে একটা চিঠি।']];
        };
        $this->assertSame('প্রেম', SerialWriter::WRITERS['serial_romance'][0]);
        foreach (['consent', 'never explicit', 'forced marriage is never shown as romantic'] as $must) {
            $this->assertStringContainsString($must, SerialWriter::WRITERS['serial_romance'][1]);
        }
        [$serial] = SerialWriter::start('serial_romance');
        $this->assertSame(['daily', 'প্রেম', 'proposed'], [$serial->fresh()->cadence, $serial->genre, $serial->status]);
        $this->assertCount(32, $serial->bible['episodes']);
        $this->assertStringContainsString('30 to 35', $asked[0][1]['properties']['episodes']['description']);
        $this->assertStringContainsString('had 12 episodes', $asked[1][0], 'A short plan is sent back with its count');
        $this->assertSame('two cups of tea', $serial->fresh()->bible['cover_prompt'], 'Kept, so the poster can be painted later');
        $this->assertStringContainsString('Write episode 1 of 32', $asked[2][0]);
        $this->assertSame('two cups', $serial->episodes()->first()->image_prompt);

        // The craft for a daily reader, and the lengths.
        $daily = SerialWriter::craft(true);
        foreach (['1000-1400 words', 'first three episodes decide', 'ONE high point', 'about every ten episodes', 'even in length', 'stop one beat EARLY'] as $must) {
            $this->assertStringContainsString($must, $daily);
        }
        $this->assertStringContainsString('1200-1800 words', SerialWriter::craft(false));
        $this->assertStringNotContainsString('first three episodes decide', SerialWriter::craft(false));

        // A daily serial is never written past its plan; a ready-written one never at all.
        $short = $this->serial([], 2);
        $this->episode($short, 1);
        $this->episode($short, 2);
        [$none, $why] = SerialWriter::next($short);
        $this->assertNull($none);
        $this->assertStringContainsString('সব পর্ব লেখা হয়ে গেছে', $why);
        [$none] = SerialWriter::next($this->serial(['shelf_key' => 'horror', 'title' => 'তৈরি গল্প']));
        $this->assertNull($none);
    }

    /** A tiny shelf: "horror" is whole, "family" lacks an episode, "detective" is whole (its writer is no AI writer). */
    private function shelf(): string
    {
        $this->shelf = $base = sys_get_temp_dir().'/hp-shelf-'.uniqid();
        $excerpt = fn (string $key, int $i) => 'এই পর্বে '.$key.' গল্পের '.\App\Support\Bn::num((string) $i).' নম্বর রাত: দরজার ওপাশে কে দাঁড়িয়ে, আর মৃণাল কেন আলো নেভাতে পারছে না, তার একটা উত্তর মেলে, আর নতুন প্রশ্ন ওঠে।';
        foreach (['horror' => 6, 'family' => 5, 'detective' => 6] as $key => $files) {
            File::makeDirectory($base.'/'.$key.'/episodes', 0755, true);
            File::put($base.'/'.$key.'/serial.json', json_encode(['key' => $key, 'title' => 'তৈরি গল্প '.$key,
                'logline' => 'সমুদ্রের ধারের এক পুরনো বাড়িতে রোজ রাতে আলো জ্বলে ওঠে, অথচ সেখানে কেউ থাকে না। মৃণাল একদিন দরজা খুলে ভেতরে ঢোকে।',
                'setting' => 'দিঘার কাছে এক গ্রাম', 'characters' => [['name' => 'মৃণাল সেন', 'role' => 'স্কুলশিক্ষক']], 'cover_prompt' => 'a house by the sea at night',
                'episodes' => array_map(fn ($i) => ['title' => 'রাত', 'beat' => 'আলো জ্বলে '.$i], range(1, 6))], JSON_UNESCAPED_UNICODE));
            foreach (range(1, $files) as $i) {
                File::put($base.'/'.$key.'/episodes/'.sprintf('%02d', $i).'.md', "title: আলোর রাত\nexcerpt: ".$excerpt($key, $i)."\nteaser: ".($i < 6 ? 'জানলার কাচে একটা হাতের ছাপ।' : '')
                    ."\nsummary: মৃণাল বাড়িতে ঢোকে।\nimage: ".($i % 5 === 1 ? 'an old door, half open' : '')."\n---\n"
                    ."মৃণাল দরজা ঠেলল। \"কে?\" সে ডাকল।\n\nভেতর থেকে কোনো উত্তর এল না, শুধু <b>হাওয়া</b> নয়, নোনা হাওয়া।\n\n".str_repeat('সে এক পা এগোল। ', 10)."\n");
            }
        }
        // the body of the family serial is fine, but one file is missing; horror has stray markup in one place? no: horror is clean
        File::put($base.'/horror/episodes/02.md', str_replace('<b>হাওয়া</b> নয়, ', '', File::get($base.'/horror/episodes/02.md')));
        foreach (['horror', 'detective', 'family'] as $key) {
            foreach (File::files($base.'/'.$key.'/episodes') as $f) {
                File::put($f->getPathname(), str_replace('<b>হাওয়া</b> নয়, ', '', File::get($f->getPathname())));
            }
        }

        return $base;
    }

    public function test_ready_written_serials_are_loaded_once_one_episode_a_day_and_a_bad_folder_is_skipped_whole(): void
    {
        $base = $this->shelf();
        $rules = ['episodes' => 6, 'words' => [20, 200], 'paragraphs' => 3];

        // Dry: says what it would do, changes nothing. With the real rules (50 episodes) the tiny folders are refused.
        $dry = SerialShelf::load($base, true, $rules);
        $this->assertSame(0, Serial::count());
        $this->assertStringContainsString('horror: would load', implode("\n", $dry));
        $this->artisan('hatpakha:serials-load', ['--path' => $base])->expectsOutputToContain('horror: SKIPPED')->assertSuccessful();
        $this->assertSame(0, Serial::count() + Post::count());

        $lines = implode("\n", SerialShelf::load($base, false, $rules));
        $this->assertStringContainsString('family: SKIPPED', $lines);
        $this->assertStringContainsString('06: file missing', $lines);
        $this->assertStringContainsString('romance: no folder', $lines);
        $this->assertSame(['detective', 'horror'], Serial::orderBy('shelf_key')->pluck('shelf_key')->all(), 'The incomplete folder is not loaded at all');
        $this->assertSame(12, Post::count());

        $horror = Serial::where('shelf_key', 'horror')->firstOrFail();
        $this->assertSame(['অলৌকিক', 'serial_ghost', 'daily', 'active'], [$horror->genre, $horror->writer, $horror->cadence, $horror->status]);
        $this->assertNotEmpty($horror->slug);
        $this->assertCount(6, $horror->bible['episodes']);
        $this->assertSame('a house by the sea at night', $horror->bible['cover_prompt']);
        $eps = $horror->episodes()->get();
        // Loaded at noon on the 16th: episode 1 tomorrow morning, then one a day; "horror" is the third serial, an hour after the first.
        $this->assertSame(['2026-12-17 10:00', '2026-12-18 10:00', '2026-12-22 10:00'], [$this->when($eps[0]->published_at), $this->when($eps[1]->published_at), $this->when($eps[5]->published_at)]);
        $this->assertSame('2026-12-17 11:00', $this->when(Serial::where('shelf_key', 'detective')->first()->episodes()->first()->published_at), 'Each serial half an hour after the one before');
        $this->assertSame(['scheduled'], $eps->pluck('status')->unique()->all());
        $one = $eps[0];
        $this->assertSame('তৈরি গল্প horror (পর্ব ১): আলোর রাত', $one->title);
        $this->assertStringStartsWith('<p>মৃণাল দরজা ঠেলল। "কে?" সে ডাকল।</p>', $one->body_html);
        $this->assertSame(3, substr_count($one->body_html, '<p>'), 'One paragraph for each block of the file');
        $this->assertSame(['hatpakha-desk'], $one->authors->pluck('slug')->all());
        $this->assertSame([$this->section->id, $this->owner->id], [$one->section_id, $one->reviewed_by]);
        $this->assertNotNull($one->ai_drafted_at);
        $this->assertStringContainsString('horror গল্পের ১ নম্বর রাত', $one->excerpt);
        $this->assertSame($one->excerpt, $one->seo_description);
        $this->assertSame('জানলার কাচে একটা হাতের ছাপ।', $one->episode_teaser);
        $this->assertNull($eps[5]->episode_teaser, 'The last episode has no "next"');
        $this->assertSame(['an old door, half open', null, 'an old door, half open'], [$one->image_prompt, $eps[1]->image_prompt, $eps[5]->image_prompt], 'A scene for episodes 1, 6, 11…');
        $this->assertStringStartsNotWith('desk-', $one->slug);
        $this->assertSame(6, $eps->pluck('slug')->unique()->count());

        // The detective serial's writer is a marker, not an AI writer: nothing writes on it, and no AI is asked.
        $this->assertSame('serial_goyenda', Serial::where('shelf_key', 'detective')->value('writer'));
        $this->assertArrayNotHasKey('serial_goyenda', SerialWriter::WRITERS);
        Claude::$fake = fn () => $this->fail('No AI call for a ready-written serial');
        $this->assertSame(0, SerialWriter::keepAhead());
        $this->assertSame(0, SerialDesk::run());
        $this->assertSame(0, Serial::where('writer', 'serial_detective')->count(), 'The cases job (writer serial_detective) cannot take it for a case');
        Claude::$fake = null;

        // Nothing is out before its morning; then one episode, and the reader who follows hears of that one only.
        $this->get($one->url())->assertNotFound();
        $this->assertSame(0, Post::published()->count());
        Carbon::setTestNow($this->ist('2026-12-17 10:05'));
        $this->assertSame([$one->id], Post::published()->where('serial_id', $horror->id)->pluck('id')->all());
        $this->get($one->fresh()->url())->assertOk()->assertSee('আলোর রাত');
        Carbon::setTestNow($this->ist('2026-12-16 12:00'));

        // Run again: nothing twice, nothing a person changed is written over, a missing episode comes back.
        $eps[1]->forceFill(['body_html' => '<p>সম্পাদকের হাতে বদলানো লেখা।</p>', 'title' => 'সম্পাদকের শিরোনাম'])->save();
        $eps[2]->forceDelete();
        $horror->forceFill(['title' => 'সম্পাদকের দেওয়া নাম'])->save();
        $again = implode("\n", SerialShelf::load($base, false, $rules));
        $this->assertStringContainsString('horror: added 1 missing episode', $again);
        $this->assertStringContainsString('detective: already loaded', $again);
        $this->assertSame([2, 12], [Serial::count(), Post::count()]);
        $this->assertSame('সম্পাদকের দেওয়া নাম', $horror->fresh()->title);
        $this->assertSame(['সম্পাদকের শিরোনাম', '<p>সম্পাদকের হাতে বদলানো লেখা।</p>'], [$eps[1]->fresh()->title, $eps[1]->fresh()->body_html]);
        $back = $horror->episodes()->where('episode_no', 3)->firstOrFail();
        $this->assertSame('2026-12-19 10:00', $this->when($back->published_at), 'Its own morning, two days after the first');
        $eps[3]->delete();   // in the trash: the owner took it away, it is not brought back
        $this->assertStringContainsString('horror: already loaded', implode("\n", SerialShelf::load($base, false, $rules)));
        $this->assertSame(11, Post::count());
    }

    public function test_a_folder_that_fails_a_check_says_why(): void
    {
        $base = $this->shelf();
        $rules = ['episodes' => 6, 'words' => [20, 200], 'paragraphs' => 3];
        $dir = $base.'/horror';
        $file = fn (int $i) => $dir.'/episodes/'.sprintf('%02d', $i).'.md';
        $good = [1 => File::get($file(1)), 2 => File::get($file(2)), 3 => File::get($file(3)), 4 => File::get($file(4))];
        $this->assertSame([], SerialShelf::read($dir, 'horror', $rules)[1]);

        File::put($file(1), str_replace('image: an old door, half open', 'image:', $good[1]));
        File::put($file(2), str_replace('title: আলোর রাত', 'title: পর্ব ২', $good[2]));
        File::put($file(3), $good[3]."\nক্রমশ\n");
        File::put($file(4), preg_replace('/^excerpt: .*$/m', 'excerpt: ছোট', $good[4]));
        [$data, $bad] = SerialShelf::read($dir, 'horror', $rules);
        $this->assertNull($data);
        foreach (['01: missing image prompt', '02: title has পর্ব or a number', '03: markup or ক্রমশ in the body', '04: excerpt length'] as $must) {
            $this->assertStringContainsString($must, implode("\n", $bad));
        }
        $this->assertStringContainsString('words', implode("\n", SerialShelf::read($dir, 'horror', ['episodes' => 6])[1]), 'The real length rule: 950 to 1450 words');
        $this->assertStringContainsString('horror: SKIPPED', implode("\n", SerialShelf::load($base, false, $rules)));
        $this->assertSame(0, Serial::where('shelf_key', 'horror')->count() + Post::whereHas('serial', fn ($q) => $q->where('shelf_key', 'horror'))->count());
    }

    public function test_pictures_poster_and_every_fifth_episode_and_the_rest_show_the_one_before(): void
    {
        config(['ai.openai.key' => 'k', 'ai.openai.image_model' => 'img-model', 'ai.openai.image_price_usd' => 0.04]);
        $img = imagecreatetruecolor(1536, 1024);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        Http::fake(['*/images/generations' => Http::response(['data' => [['b64_json' => base64_encode($png)]]])]);
        $painted = fn () => collect(Http::recorded())->count();

        $s = $this->serial([], 12);
        $this->assertSame([true, false, false, true, true], [$s->paintsEpisode(1), $s->paintsEpisode(2), $s->paintsEpisode(5), $s->paintsEpisode(6), $s->paintsEpisode(11)]);
        $eps = [];
        foreach (range(1, 12) as $n) {   // one a day from tomorrow, as the loader sets them
            $eps[$n] = $this->episode($s, $n, ['status' => 'scheduled', 'published_at' => $this->ist('2026-12-17 09:00')->addDays($n - 1), 'image_prompt' => $n % 5 === 1 ? 'a lamp in a window' : null]);
        }

        // First run: two paintings at most (the poster, and episode 1 which is due tomorrow); episode 6 is five days away.
        $this->assertSame(2, SerialArt::run());
        $this->assertSame(2, $painted());
        $s->refresh();
        $this->assertNotNull($s->cover_path);
        $one = $eps[1]->fresh();
        $this->assertNotNull($one->featured_image_path);
        $this->assertNotSame($s->cover_path, $one->featured_image_path, 'Its own picture');
        $this->assertTrue((bool) $one->image_is_ai);
        $this->assertNull($one->proposed_image_path, 'Put on by itself');
        foreach ([2, 3, 4, 5, 7, 12] as $n) {
            $this->assertSame($one->featured_image_path, $eps[$n]->fresh()->featured_image_path, "Episode {$n} shows the picture before it");
            $this->assertSame($one->featured_image_width, $eps[$n]->fresh()->featured_image_width);
        }
        $this->assertNull($eps[6]->fresh()->featured_image_path, 'Its own picture is still to come');

        // Nothing more to paint today; three days before episode 6 its picture is painted, and 7-10 follow it.
        $this->assertSame(0, SerialArt::run());
        Carbon::setTestNow($this->ist('2026-12-19 12:00'));
        $this->assertSame(1, SerialArt::run());
        $six = $eps[6]->fresh();
        $this->assertNotNull($six->featured_image_path);
        $this->assertNotSame($one->featured_image_path, $six->featured_image_path);
        $this->assertSame($six->featured_image_path, $eps[7]->fresh()->featured_image_path);
        $this->assertSame($six->featured_image_path, $eps[10]->fresh()->featured_image_path);
        $this->assertSame($one->featured_image_path, $eps[5]->fresh()->featured_image_path);
        $this->assertSame(3, $painted(), 'Twelve episodes so far: the poster and two pictures');

        // A picture a person put on an episode is left alone; taking it off never deletes a picture other episodes show.
        $eps[8]->fresh()->forceFill(['featured_image_path' => 'media/covers/2026/12/ownownownownownownownown.jpg', 'featured_image_width' => 1200, 'featured_image_height' => 800])->save();
        SerialArt::run();
        $this->assertSame('media/covers/2026/12/ownownownownownownownown.jpg', $eps[8]->fresh()->featured_image_path);
        $this->assertFileExists(public_path($six->featured_image_path));
        \App\Support\CoverImage::remove($eps[7]->fresh());
        $this->assertFileExists(public_path($six->featured_image_path), 'Episode 6 still shows it');

        // Pictures switched off: episodes still go out; a picture-episode that is out shows the one before it meanwhile.
        config(['ai.openai.key' => null]);
        Carbon::setTestNow($this->ist('2026-12-27 12:00'));   // episode 11 went out this morning
        $this->assertSame(0, SerialArt::run());
        $this->assertSame($six->featured_image_path, $eps[11]->fresh()->featured_image_path);
        $this->assertSame($six->featured_image_path, $eps[12]->fresh()->featured_image_path);
        config(['ai.openai.key' => 'k']);
        $this->assertSame(1, SerialArt::run(), 'Painted when pictures are back');
        $eleven = $eps[11]->fresh();
        $this->assertNotSame($six->featured_image_path, $eleven->featured_image_path);
        $this->assertSame($eleven->featured_image_path, $eps[12]->fresh()->featured_image_path);

        // A writer's serial is never this job's.
        $weekly = Serial::create(['title' => 'লেখকের গল্প', 'status' => 'active', 'slug' => 'lekhoker', 'day' => 6, 'user_id' => $this->owner->id]);
        $own = $this->episode($weekly, 2, ['image_prompt' => 'x', 'featured_image_path' => null]);
        SerialArt::run();
        $this->assertNull($own->fresh()->featured_image_path);
    }

    public function test_a_picture_that_cannot_be_painted_is_tried_once_a_day_three_times_and_the_episode_still_goes_out(): void
    {
        config(['ai.openai.key' => 'k', 'ai.openai.image_model' => 'img-model', 'ai.openai.image_price_usd' => 0.04]);
        Http::fake(['*/images/generations' => Http::response(['error' => ['message' => 'no']], 500)]);
        $s = $this->serial([], 12);
        $s->forceFill(['bible' => ['cover_prompt' => ''] + (array) $s->bible])->save();
        $one = $this->episode($s, 1, ['status' => 'scheduled', 'published_at' => $this->ist('2026-12-17 09:00'), 'image_prompt' => 'a lamp', 'featured_image_path' => null]);
        foreach (['2026-12-16 12:00' => 1, '2026-12-16 18:00' => 1, '2026-12-17 12:00' => 2, '2026-12-18 12:00' => 3, '2026-12-19 12:00' => 3] as $at => $tries) {
            Carbon::setTestNow($this->ist($at));
            SerialArt::run();
            Http::assertSentCount($tries);
        }
        $this->assertNull($one->fresh()->featured_image_path);
        $this->get($one->fresh()->url())->assertOk();   // out since the 17th, without a picture
    }

    public function test_the_ai_writers_paint_only_every_fifth_episode_of_a_daily_serial(): void
    {
        config(['ai.openai.key' => 'k', 'ai.openai.image_model' => 'img-model', 'ai.openai.image_price_usd' => 0.04]);
        $img = imagecreatetruecolor(1536, 1024);
        ob_start();
        imagepng($img);
        Http::fake(['*/images/generations' => Http::response(['data' => [['b64_json' => base64_encode(ob_get_clean())]]])]);
        Claude::$fake = fn ($purpose, $user, $schema) => ['episode' => ['title' => 'রাত', 'paragraphs' => ['মৃণাল দরজা ঠেলল।'], 'summary' => 'দরজা।', 'image_prompt' => 'a door', 'teaser' => 'হাতের ছাপ।']];
        $s = $this->serial([], 12);
        [$one] = SerialWriter::next($s);
        [$two] = SerialWriter::next($s);
        $this->assertNotNull($one->fresh()->proposed_image_path, 'Episode 1: its own picture');
        $this->assertNull($two->fresh()->proposed_image_path, 'Episode 2: none');
        $this->assertSame('a door', $two->fresh()->image_prompt, 'The scene is kept all the same');
        Http::assertSentCount(1);
    }

    public function test_the_serials_job_checks_schedules_holds_finishes_and_plans_the_next(): void
    {
        $problems = [];
        $checked = 0;
        $mends = 0;
        $plans = 0;
        Claude::$fake = function ($purpose, $user, $schema) use (&$problems, &$checked, &$mends, &$plans) {
            if ($purpose === 'serial_check') {
                $checked++;

                return ['problems' => $problems, 'doubts' => ['একটি তারিখ মিলিয়ে দেখা ভালো']];
            }
            if (isset($schema['properties']['edits'])) {
                $mends++;

                return ['edits' => []];   // cannot be mended
            }
            if (str_contains((string) $user, '<problems_found>')) {
                $mends++;

                return ['episode' => ['title' => 'রাত', 'paragraphs' => [str_repeat('আবার লেখা হল। ', 400)], 'summary' => 'আলো।', 'image_prompt' => '', 'teaser' => 'ছাপ।']];
            }
            if (in_array('cover_prompt', $schema['required'] ?? [], true)) {
                $plans++;

                return ['title' => 'পরের গল্প '.$plans, 'logline' => 'আর এক বাড়ি, আর এক আলো।', 'setting' => 'কাঁথি', 'characters' => [['name' => 'রমা', 'role' => 'নার্স']],
                    'episodes' => array_fill(0, 30, ['title' => 'রাত', 'beat' => 'আলো']), 'cover_prompt' => 'a lighthouse'];
            }

            return ['episode' => ['title' => 'রাত', 'paragraphs' => [str_repeat('মৃণাল জানলার দিকে তাকাল। ', 300)], 'summary' => 'আলো।', 'image_prompt' => 'a window', 'teaser' => 'ছাপ।']];
        };
        $this->assertArrayHasKey('serials', Handover::JOBS);
        $this->assertTrue(Handover::on('serials'), 'On unless the owner switches it off');

        $s = $this->serial([], 8);
        $this->episode($s, 1, ['published_at' => $this->ist('2026-12-16 09:00')]);
        $ep2 = $this->episode($s, 2, ['status' => 'draft', 'published_at' => null, 'ai_drafted_at' => now(), 'slug' => 'desk-serial-x-2']);
        EditorTask::propose('serial_episode', 'নতুন পর্ব', [], $ep2);

        // Passes: tomorrow morning, its address made permanent, its desk task closed. The job also writes the next one (two ahead).
        $this->assertSame(1, SerialDesk::run());
        $ep2->refresh();
        $this->assertSame(['scheduled', '2026-12-17 09:00'], [$ep2->status, $this->when($ep2->published_at)]);
        $this->assertStringStartsNotWith('desk-', $ep2->slug);
        $this->assertSame($this->owner->id, $ep2->reviewed_by);
        $this->assertFalse(EditorTask::where('type', 'serial_episode')->where('status', 'open')->where('subject_id', $ep2->id)->exists());
        $ep3 = $s->episodes()->where('episode_no', 3)->firstOrFail();
        $this->assertSame('draft', $ep3->status, 'Written ahead by the job, one in a run');
        $this->assertSame(1, $checked);

        // The next round: episode 3 passes and gets the day after; a second episode is not written within two hours.
        $this->assertSame(1, SerialDesk::run());
        $this->assertSame(['scheduled', '2026-12-18 09:00'], [$ep3->fresh()->status, $this->when($ep3->fresh()->published_at)]);
        $this->assertSame(3, (int) $s->episodes()->max('episode_no'));
        $this->assertSame(0, SerialDesk::run(), 'Nothing new to do');
        $this->assertSame(2, $checked, 'A text is checked once');

        // Fails its check: the writer is asked to cure it (three tries), then it waits for the owner with the reasons; nothing overtakes it.
        Carbon::setTestNow($this->ist('2026-12-17 12:00'));   // episode 2 went out this morning: one ahead, so the next is written
        $problems = ['মৃণালের নাম এই পর্বে মৃন্ময় হয়ে গেছে'];
        SerialDesk::run();
        $ep4 = $s->episodes()->where('episode_no', 4)->firstOrFail();
        foreach (range(1, 5) as $round) {
            $this->assertSame(0, SerialDesk::run());
        }
        $this->assertSame('draft', $ep4->fresh()->status);
        $this->assertNull($ep4->fresh()->published_at);
        $flag = EditorTask::where('key', 'handover.episode.'.$ep4->id)->where('status', 'open')->firstOrFail();
        $this->assertSame($problems, $flag->payload['errors']);
        $this->assertSame(Handover::REPAIR_TRIES, \App\Models\AuditLog::where('action', 'handover.episode_mended')->where('subject_id', $ep4->id)->count());
        $this->assertSame(0, $plans, 'Six episodes still to come: no next serial yet');

        // Episode 3 goes out: five left. Episode 5 is written but waits behind episode 4, and the writer's next serial
        // is planned once, as a proposal the owner starts.
        Carbon::setTestNow($this->ist('2026-12-18 12:00'));
        SerialDesk::run();
        $ep5 = $s->episodes()->where('episode_no', 5)->firstOrFail();
        SerialDesk::run();
        $this->assertSame('draft', $ep5->fresh()->status, 'Never out of order');
        $next = Serial::where('writer', 'serial_ghost')->where('status', 'proposed')->get();
        $this->assertCount(1, $next);
        $this->assertSame(['daily', 30], [$next[0]->cadence, count($next[0]->bible['episodes'])]);
        $this->assertSame('draft', $next[0]->episodes()->first()->status, 'Never started by itself');
        $this->assertTrue(EditorTask::where('key', 'handover.serial_waiting')->where('status', 'open')->exists());
        $this->assertSame(1, $plans, 'Not a second one');

        // The owner corrects episode 4: it is read afresh and goes; episode 5 follows it.
        $problems = [];
        $ep4->fresh()->forceFill(['body_html' => '<p>'.str_repeat('মৃণাল নিজের নাম ঠিক করে লিখল। ', 250).'</p>'])->save();
        $this->assertSame(2, SerialDesk::run());
        $this->assertSame(['scheduled', '2026-12-19 09:00'], [$ep4->fresh()->status, $this->when($ep4->fresh()->published_at)]);
        $this->assertSame(['scheduled', '2026-12-20 09:00'], [$ep5->fresh()->status, $this->when($ep5->fresh()->published_at)]);
        $this->assertFalse(EditorTask::where('key', 'handover.episode.'.$ep4->id)->where('status', 'open')->exists());

        // The owner stops an episode: it is left alone.
        Carbon::setTestNow($this->ist('2026-12-19 12:00'));
        SerialDesk::run();
        $ep6 = $s->episodes()->where('episode_no', 6)->firstOrFail();
        Handover::stop($ep6);
        $before = $checked;
        Carbon::setTestNow($this->ist('2026-12-19 15:00'));
        $this->assertSame(0, SerialDesk::run());
        $this->assertSame(['draft', $before], [$ep6->fresh()->status, $checked]);
        $this->assertSame('proposed', $next[0]->fresh()->status);
        $this->assertSame(1, $plans);

        // The last planned episode is out: the serial is finished.
        foreach (range(6, 8) as $n) {
            ($s->episodes()->where('episode_no', $n)->first() ?? $this->episode($s, $n))->forceFill(['status' => 'published', 'published_at' => now()->subMinute(), 'auto_stopped' => true])->save();
        }
        SerialDesk::run();
        $this->assertSame('finished', $s->fresh()->status);

        // Switched off: nothing runs. The detective series and a writer's serial are never this job's.
        $late = $this->serial(['title' => 'বন্ধ থাকলে'], 8);
        $this->episode($late, 1);
        $waits = $this->episode($late, 2, ['status' => 'draft', 'published_at' => null, 'ai_drafted_at' => now()]);
        Handover::set('serials', false);
        $done = Handover::run();
        $this->assertSame(0, $done['serials']);
        $this->assertSame('draft', $waits->fresh()->status);
        $case = Serial::create(['title' => 'পাকড়াশীর প্রুফ: খাম', 'status' => 'active', 'slug' => 'kham', 'day' => 6, 'writer' => 'serial_detective', 'bible' => ['episodes' => [['title' => 'ক', 'beat' => 'খ']]]]);
        $this->episode($case, 1);
        Handover::set('serials', true);
        SerialDesk::run();
        $this->assertSame('active', $case->fresh()->status, 'Its own job marks a case finished');
    }

    public function test_social_posts_are_made_for_the_picture_episodes_and_the_last_only(): void
    {
        $s = $this->serial([], 12);
        $this->assertSame([1, 6, 11, 12], array_values(array_filter(range(1, 12), fn ($n) => $s->marketsEpisode($n))));
        $two = $this->episode($s, 2, ['published_at' => now()->subHour()]);
        $six = $this->episode($s, 6, ['published_at' => now()->subHours(2)]);
        $calls = 0;
        Claude::$fake = function () use (&$calls) {
            $calls++;

            return null;   // no post is made in this test; what matters is which episodes are asked for at all
        };
        $this->assertFalse(Marketer::wanted($two));
        $this->assertTrue(Marketer::wanted($six));
        $this->assertNull(Marketer::forPiece($two));
        $this->assertSame(0, $calls, 'No AI call for an episode between');
        Marketer::forPiece($six);
        $this->assertSame(1, $calls);
        Marketer::forPiece($two, 'piece', true);
        $this->assertSame(2, $calls, 'The owner can still ask for any episode by hand');
        $this->assertTrue(Marketer::wanted($this->makePost()), 'An ordinary piece is not affected');
        $weekly = Serial::create(['title' => 'লেখকের গল্প', 'status' => 'active', 'slug' => 'lekhoker', 'day' => 6, 'user_id' => $this->owner->id])->fresh();
        $this->assertTrue(Marketer::wanted($this->episode($weekly, 2)), 'A weekly serial: every episode, as before');
    }

    public function test_the_desk_shows_how_often_and_lets_the_owner_switch_a_desk_serial_only(): void
    {
        $desk = $this->serial();
        $writers = Serial::create(['title' => 'লেখকের গল্প', 'status' => 'active', 'slug' => 'lekhoker', 'day' => 6, 'user_id' => User::factory()->create()->id])->fresh();
        $shelf = $this->serial(['title' => 'তৈরি গল্প', 'shelf_key' => 'horror', 'writer' => 'serial_goyenda']);
        $this->actingAs($this->owner);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('desk'));
        \Livewire\Livewire::test(\App\Filament\Resources\Serials\Pages\ListSerials::class)->assertOk()->assertSee('প্রতিদিন')->assertSee('প্রতি সপ্তাহে · শনিবার');

        $edit = \App\Filament\Resources\Serials\Pages\EditSerial::class;
        \Livewire\Livewire::test($edit, ['record' => $desk->getRouteKey()])->assertSee('নতুন পর্ব কত ঘন ঘন')->assertActionVisible('next')
            ->fillForm(['cadence' => 'weekly', 'day' => 6])->call('save')->assertHasNoFormErrors();
        $this->assertSame('weekly', $desk->fresh()->cadence);
        $this->assertSame('2026-12-19 09:00', $this->when($desk->fresh()->nextEpisodeAt()), 'Back to Saturdays');
        \Livewire\Livewire::test($edit, ['record' => $desk->getRouteKey()])->fillForm(['cadence' => 'daily'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('daily', $desk->fresh()->cadence);

        // A writer's serial is weekly, whatever is sent; a ready-written serial has no "write the next episode".
        \Livewire\Livewire::test($edit, ['record' => $writers->getRouteKey()])->assertDontSee('নতুন পর্ব কত ঘন ঘন')->assertActionHidden('next')
            ->set('data.cadence', 'daily')->call('save');
        $this->assertSame('weekly', $writers->fresh()->cadence);
        \Livewire\Livewire::test($edit, ['record' => $shelf->getRouteKey()])->assertOk()->assertActionHidden('next');
    }
}
