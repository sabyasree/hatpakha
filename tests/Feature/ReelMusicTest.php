<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\ReelMusic;
use App\Support\Studio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** D395: the owner's music under the reels: uploaded in /desk, kept private, one switched-on track per reel. */
class ReelMusicTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (ReelMusic::tracks() as $t) {
            @unlink(ReelMusic::path($t['file']));
        }
        parent::tearDown();
    }

    private function mp3(string $name = 'Indian Temple.mp3'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "ID3\x03\x00\x00\x00\x00\x00\x00".str_repeat("\xFF\xFB\x90\x64".str_repeat("\x00", 413), 20));
    }

    public function test_an_admin_uploads_a_track_and_it_is_kept_private(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        // phone pickers hide downloaded mp3 files behind accept="audio/*" (owner, 2026-12-07: "mp3 file showing hidden")
        Livewire::test(Marketing::class)->assertSee('রিলের গান')->assertSeeHtml('wire:model="reelMusic"')->assertDontSeeHtml('accept="audio/*"')->set('reelMusic', $this->mp3());
        $tracks = ReelMusic::tracks();
        $this->assertCount(1, $tracks);
        $this->assertSame('Indian Temple', $tracks[0]['name']);
        $this->assertMatchesRegularExpression(ReelMusic::NAME, $tracks[0]['file']);
        $this->assertFileExists(ReelMusic::path($tracks[0]['file']));
        $this->assertStringStartsWith(storage_path('app/private/'), ReelMusic::path($tracks[0]['file']), 'Not in the public folder: the licence allows it in a video, not as a file');
        $this->assertStringContainsString('/studio/music/', (string) file_get_contents(base_path('.gitignore')), 'Never in git (the repository is public)');

        Livewire::test(Marketing::class)->assertSee('Indian Temple')->call('toggleReelMusic', $tracks[0]['file']);
        $this->assertFalse(ReelMusic::tracks()[0]['on']);
        $this->assertNull(ReelMusic::pick(5), 'A switched-off track is not used');
        Livewire::test(Marketing::class)->call('removeReelMusic', $tracks[0]['file']);
        $this->assertSame([], ReelMusic::tracks());
        $this->assertFileDoesNotExist(ReelMusic::path($tracks[0]['file']));
    }

    public function test_only_real_audio_and_only_from_admins(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(Marketing::class)->set('reelMusic', UploadedFile::fake()->createWithContent('song.mp3', '<?php echo 1;'));
        $this->assertSame([], ReelMusic::tracks(), 'Checked by its bytes, not its name');

        $this->actingAs(User::factory()->create(['role' => Role::Editor]));
        Livewire::test(Marketing::class)->assertDontSee('রিলের গান')->set('reelMusic', $this->mp3());
        $this->assertSame([], ReelMusic::tracks());
    }

    public function test_each_reel_gets_the_same_switched_on_track_every_time(): void
    {
        ReelMusic::add($this->mp3('One.mp3'));
        ReelMusic::add($this->mp3('Two.mp3'));
        $files = array_column(ReelMusic::tracks(), 'file');
        $this->assertContains(ReelMusic::pick(41), $files);
        $this->assertSame(ReelMusic::pick(41), ReelMusic::pick(41));
        $this->assertCount(2, array_unique(array_map(fn ($i) => ReelMusic::pick($i), range(1, 40))), 'Both tracks are used');

        SocialPost::query()->delete();
        $reel = SocialPost::create(['kind' => 'riddle', 'status' => 'ready', 'title' => 'ধাঁধা', 'texts' => ['facebook' => 'x']]);
        $reel->forceFill(['format' => 'reel', 'design' => ['reel' => ['t' => 'riddle', 'clue' => 'জলে থাকে', 'letters' => ['ক']]]])->save();
        $jobs = collect(Studio::pending())->keyBy('id');
        $this->assertSame(ReelMusic::pick($reel->id), $jobs[$reel->id]['music']);
        $this->assertTrue($jobs->filter(fn ($j) => $j['format'] !== 'reel')->every(fn ($j) => ($j['music'] ?? null) === null), 'Cards have no sound');
    }

    public function test_a_stored_list_cannot_point_outside_the_music_folder(): void
    {
        \App\Models\Setting::put(ReelMusic::LIST, (string) json_encode([['file' => '../../.env', 'name' => 'x', 'on' => true, 'at' => '2026-12-07 10:00:00']]));
        $this->assertSame([], ReelMusic::tracks());
        $this->assertFalse(ReelMusic::remove('../../.env'));
        $this->assertNull(ReelMusic::pick(1));
    }
}
