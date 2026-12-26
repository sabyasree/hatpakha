<?php

namespace App\Filament\Pages;

use App\Ai\KidsAlphabet;
use App\Ai\Narrator;
use App\Ai\TeamJobs;
use App\Enums\Role;
use App\Models\EditorTask;
use App\Models\Post;
use App\Models\Section;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D101: ছোটদের হাতপাখা at the desk. The alphabet (picture + AI voice per letter, approve or remove), the children's
 * pieces with their age, word meanings and reading, and buttons to set the AI teacher, narrator and designer to work.
 */
class KidsCorner extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.kids-corner';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFaceSmile;
    protected static string|\UnitEnum|null $navigationGroup = 'ছোটরা, শেখা ও খেলা';   // D512

    protected static ?string $navigationLabel = 'ছোটদের হাতপাখা';

    protected static ?string $title = 'ছোটদের হাতপাখা';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';   // D279: red = waiting for you, grey = for information
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[collect(\App\Ai\KidsAlphabet::state())->filter(fn ($s) => (! empty($s['pic']) && empty($s['pic_ok'])) || (! empty($s['audio']) && empty($s['audio_ok'])))->count(), 'টি ছবি বা পাঠ দেখার অপেক্ষায়']]);   // D279: every number says what it counts
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = collect(KidsAlphabet::state())->filter(fn ($s) => (! empty($s['pic']) && empty($s['pic_ok'])) || (! empty($s['audio']) && empty($s['audio_ok'])))->count();

        return $waiting ? \App\Support\Bn::num((string) $waiting) : null;
    }

    protected function getHeaderActions(): array
    {
        $job = fn (string $name, string $label, string $agent, string $key, string $icon) => Action::make($name)->label(__($label))->icon($icon)->color('gray')
            ->action(function () use ($agent, $key) {
                if (\App\Filament\Support\AiOff::stops($agent, $key)) {   // D512: no "the team took the job" while the AI is off
                    return;
                }
                TeamJobs::queue($agent, $key);
                Notification::make()->title(__('এআই দল কাজটি নিয়েছে'))->body(__('কয়েক মিনিটে এখানে দেখা যাবে।'))->success()->send();
            });

        return [
            $job('pics', 'বর্ণমালার ছবি', 'designer', 'alphabet', 'heroicon-o-photo'),
            $job('voice', 'বর্ণমালার কণ্ঠ', 'narrator', 'alphabet', 'heroicon-o-speaker-wave'),
            $job('teach', 'লেখার বয়স ও শব্দের মানে', 'teacher', 'all', 'heroicon-o-academic-cap'),
            $job('read', 'লেখা পড়ে শোনানো', 'narrator', 'all', 'heroicon-o-microphone'),
        ];
    }

    /** D102: the owner picks the voice by ear. */
    public function chooseVoice(string $use, string $voice): void
    {
        Narrator::setVoice($use, $voice);
        Notification::make()->title(__('কণ্ঠ বাছা হয়েছে'))->body(__('এখন থেকে নতুন পাঠ এই কণ্ঠে হবে।'))->success()->send();
    }

    public function makeSamples(): void
    {
        if (\App\Filament\Support\AiOff::stops('narrator', 'samples')) {
            return;
        }
        TeamJobs::queue('narrator', 'samples');
        Notification::make()->title(__('এআই দল কাজটি নিয়েছে'))->body(__('কয়েক মিনিটে এখানে দেখা যাবে।'))->success()->send();
    }

    public function revoice(): void
    {
        if (\App\Filament\Support\AiOff::stops('narrator', 'revoice')) {
            return;
        }
        TeamJobs::queue('narrator', 'revoice');
        Notification::make()->title(__('এআই দল কাজটি নিয়েছে'))->body(__('কয়েক মিনিটে এখানে দেখা যাবে।'))->success()->send();
    }

    public function decide(int $i, string $what, bool $ok): void
    {
        abort_unless(in_array($what, ['pic', 'audio'], true), 422);
        KidsAlphabet::decide($i, $what, $ok);
        if (collect(KidsAlphabet::state())->every(fn ($s) => (empty($s['pic']) || ! empty($s['pic_ok'])) && (empty($s['audio']) || ! empty($s['audio_ok'])))) {
            EditorTask::open('kids_alphabet')->get()->each->close();
        }
    }

    public function approveAll(string $what): void
    {
        abort_unless(in_array($what, ['pic', 'audio'], true), 422);
        foreach (KidsAlphabet::state() as $i => $s) {
            if (! empty($s[$what])) {
                KidsAlphabet::decide((int) $i, $what, true);
            }
        }
        Notification::make()->title(__('অনুমোদিত'))->success()->send();
    }

    public function data(): array
    {
        $sec = Section::where('slug', Section::KIDS)->first();

        return [
            'letters' => KidsAlphabet::letters(),
            'state' => KidsAlphabet::state(),
            'section' => $sec,
            'voices' => Narrator::voices(),
            'uses' => Narrator::USES,
            'samples' => Narrator::samples(),
            'chosen' => ['alphabet' => Narrator::voice('alphabet'), 'stories' => Narrator::voice('stories')],
            'outdated' => Narrator::outdated(),
            'pieces' => $sec ? Post::with('authors')->where('section_id', $sec->id)->whereIn('status', ['draft', 'pending', 'scheduled', 'published'])->orderByRaw("status = 'published'")->latest('updated_at')->get() : collect(),
        ];
    }
}
