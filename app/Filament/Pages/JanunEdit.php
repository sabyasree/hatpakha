<?php

namespace App\Filament\Pages;

use App\Ai\JanunDesk;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\JanunPage;
use App\Support\JanunPlan;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * D421 (owner, looking at /desk → জেনে রাখুন: "I can't edit these posts"). One জেনে রাখুন page in a plain form: the
 * titles, the Google description, and every part of the written page (paragraphs, steps, mantras, questions, sources),
 * each part addable, removable and movable. A held page can be published from here once it has what it needs. The
 * owner's own words are theirs: once the owner has edited a page, the desk never writes its mantras again (retryMantras).
 * A page not written yet (planned) or being checked (drafted) cannot be edited: there is nothing to edit, or the check
 * would change it under the owner's hands.
 */
class JanunEdit extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.janun-edit';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'janun-edit';

    protected static ?string $title = 'জেনে রাখুন: পাতা সম্পাদনা';

    #[Url]
    public ?int $id = null;

    /** title, seo_title, body */
    public array $data = [];

    /** Bumped when parts are added, removed or moved, so the form is drawn afresh. */
    public int $rev = 0;

    public const EDITABLE = ['held', 'scheduled', 'published'];

    /** The words for each part of a page. */
    public const LABELS = [
        'description' => 'গুগলে দেখানো ছোট বিবরণ (১২০–১৫৫ অক্ষর)', 'intro' => 'শুরুর কথা', 'summary' => 'সারকথা',
        'facts' => 'এক নজরে', 'label' => 'বিষয়', 'value' => 'তথ্য',
        'sections' => 'অংশ', 'heading' => 'শিরোনাম', 'paragraphs' => 'অনুচ্ছেদ', 'steps' => 'ধাপ বা তালিকা',
        'mantras' => 'মন্ত্র', 'unchecked' => 'যাচাই না হওয়া মন্ত্র (প্রকাশ করলে এগুলোও দেখাবে)', 'name' => 'মন্ত্রের নাম', 'text' => 'মূল লেখা', 'roman' => 'ইংরেজি হরফে পড়া', 'meaning' => 'মানে', 'english' => 'ইংরেজিতে',
        'faq' => 'প্রশ্ন ও উত্তর', 'q' => 'প্রশ্ন', 'a' => 'উত্তর', 'sources' => 'সূত্র',
        'entries' => 'শব্দের তালিকা', 'term' => 'শব্দ', 'example' => 'উদাহরণ',
        'poet' => 'কবি', 'book' => 'বই', 'words' => 'কঠিন শব্দ', 'about' => 'কবিতার কথা',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public function page(): JanunPage
    {
        $p = JanunPage::find($this->id);
        abort_unless($p, 404);

        return $p;
    }

    public function mount(): void
    {
        $this->load();
    }

    private function load(): void
    {
        $p = $this->page();
        $body = (array) $p->body;
        // every field the page's kind has is there to fill, even when the AI left it out
        foreach ((array) (self::schema($p->kind)['properties'] ?? []) as $key => $s) {
            if (! array_key_exists($key, $body) && $key !== 'unchecked') {
                $body[$key] = ($s['type'] ?? '') === 'array' ? [] : '';
            }
        }
        $this->data = ['title' => (string) $p->title, 'seo_title' => (string) $p->seo_title, 'body' => $body];
        $this->rev++;
    }

    /** The page kind's shape (JanunDesk::schema), with a guide section's waiting mantras added. */
    public static function schema(string $kind): array
    {
        $s = JanunDesk::schema($kind);
        if (isset($s['properties']['sections']['items']['properties']['mantras'])) {
            $s['properties']['sections']['items']['properties']['unchecked'] = $s['properties']['sections']['items']['properties']['mantras'];
        }

        return $s;
    }

    public function getTitle(): string
    {
        return __('জেনে রাখুন: পাতা সম্পাদনা');
    }

    public function addItem(string $path): void
    {
        $list = (array) data_get($this->data, $path, []);
        $item = data_get(self::schema($this->page()->kind), self::schemaPath($path).'.items', ['type' => 'string']);
        $list[] = self::blank($item);
        data_set($this->data, $path, $list);
        $this->rev++;
    }

    public function removeItem(string $path, int $i): void
    {
        $list = (array) data_get($this->data, $path, []);
        unset($list[$i]);
        data_set($this->data, $path, array_values($list));
        $this->rev++;
    }

    public function moveItem(string $path, int $i, int $by): void
    {
        $list = array_values((array) data_get($this->data, $path, []));
        $j = $i + $by;
        if (isset($list[$i], $list[$j])) {
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
            data_set($this->data, $path, $list);
            $this->rev++;
        }
    }

    /** "body.sections.2.mantras" → "properties.sections.items.properties.mantras" */
    public static function schemaPath(string $path): string
    {
        $out = [];
        foreach (array_slice(explode('.', $path), 1) as $part) {
            $out[] = ctype_digit($part) ? 'items' : 'properties.'.$part;
        }

        return implode('.', $out);
    }

    public static function blank(array $schema): mixed
    {
        return match ($schema['type'] ?? 'string') {
            'object' => array_map(fn ($s) => self::blank($s), (array) ($schema['properties'] ?? [])),
            'array' => [],
            default => '',
        };
    }

    /** Plain text only, trimmed; empty lines and empty parts dropped. */
    public static function clean(mixed $value, array $schema): mixed
    {
        return match ($schema['type'] ?? 'string') {
            'object' => (function () use ($value, $schema) {
                $out = (array) $value;   // keys the editor does not know (approved_by…) are kept
                foreach ((array) ($schema['properties'] ?? []) as $k => $s) {
                    if (array_key_exists($k, $out) || ($s['type'] ?? '') !== 'array') {
                        $out[$k] = self::clean($out[$k] ?? null, $s);
                    }
                }

                return $out;
            })(),
            'array' => array_values(array_filter(array_map(fn ($v) => self::clean($v, (array) ($schema['items'] ?? [])), (array) $value),
                fn ($v) => is_array($v) ? collect($v)->except(['approved_by'])->filter(fn ($x) => is_array($x) ? $x !== [] : trim((string) $x) !== '')->isNotEmpty() : $v !== '')),
            default => trim(str_replace(["\r\n", "\r"], "\n", strip_tags((string) $value))),
        };
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $p = $this->page();
        if (! in_array($p->status, self::EDITABLE, true)) {
            Notification::make()->warning()->title(__('এই পাতাটি এখন বদলানো যায় না: লেখা বা যাচাই চলছে।'))->send();

            return;
        }
        $title = trim(strip_tags((string) ($this->data['title'] ?? '')));
        if ($title === '') {
            Notification::make()->danger()->title(__('পাতার নাম ফাঁকা রাখা যায় না।'))->send();

            return;
        }
        $body = self::clean($this->data['body'] ?? [], self::schema($p->kind));
        foreach ((array) ($body['sections'] ?? []) as $i => $s) {
            if (array_key_exists('unchecked', (array) $s) && $s['unchecked'] === []) {
                unset($body['sections'][$i]['unchecked']);
            }
        }
        $check = (array) $p->check;
        $check['edited'] = ['by' => (string) auth()->user()->name, 'at' => now()->toIso8601String()];
        $p->forceFill(['title' => mb_substr($title, 0, 200), 'seo_title' => mb_substr(trim(strip_tags((string) ($this->data['seo_title'] ?? ''))), 0, 120) ?: null,
            'seo_description' => JanunPlan::clip((string) ($body['description'] ?? '')) ?: null, 'body' => $body, 'check' => $check])->save();
        AuditLog::record('janun.edited', null, ['key' => $p->key]);
        cache()->forget('janun:any');
        if ($p->status === 'published' && $p->publish_at && $p->publish_at->lte(now())) {
            \App\Support\IndexNow::ping([$p->url()]);
        }
        $this->load();

        $warn = JanunDesk::promisesMantra($p) && JanunDesk::mantraCount($body) + JanunDesk::uncheckedCount($body) === 0;
        Notification::make()->{$warn ? 'warning' : 'success'}()->title(match (true) {
            $warn => __('রাখা হয়েছে। শিরোনামে মন্ত্রের কথা আছে কিন্তু কোনো মন্ত্র নেই, তাই পাতাটি প্রকাশ হবে না।'),
            $p->status === 'published' => __('রাখা হয়েছে। সাইটে বদল দেখা যাচ্ছে।'),
            $p->status === 'held' => __('রাখা হয়েছে। পড়ে দেখে "প্রকাশ করুন" টিপুন।'),
            default => __('রাখা হয়েছে। ঠিক করা দিনে প্রকাশ হবে।'),
        })->send();
    }

    /** A held page: save what is in the form, then publish it. */
    public function publish(): void
    {
        $this->save();
        $p = $this->page();
        if ($p->status !== 'held') {
            return;
        }
        if (! JanunBoard::canApprove($p)) {
            Notification::make()->warning()->title(__('এখনও প্রকাশ করা যাবে না: শিরোনামে মন্ত্রের কথা আছে, অন্তত একটি মন্ত্র লিখুন।'))->send();

            return;
        }
        $ok = JanunDesk::approve($p, (string) auth()->user()->name);
        $this->load();
        Notification::make()->{$ok ? 'success' : 'warning'}()->title($ok ? __('প্রকাশ হয়েছে') : __('প্রকাশ করা গেল না'))->send();
    }

    protected function getViewData(): array
    {
        $p = $this->page();

        return ['p' => $p, 'schema' => self::schema($p->kind), 'editable' => in_array($p->status, self::EDITABLE, true), 'reason' => JanunBoard::reason($p)];
    }
}
