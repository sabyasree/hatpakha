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

    /**
     * D424 (owner: "If it is held, then I need to see the difference. The 2 mantras I need to review; if I feel one is
     * correct, I can choose"). The mantra that did not pass, the AI's wording and each well-known page's own wording,
     * side by side with the differences marked; the owner picks one and it becomes the page's mantra (saved at once).
     * @return list<array{i: int, j: int, m: array, versions: list<array>, note: string}>
     */
    public function waiting(): array
    {
        $p = $this->page();
        $found = collect((array) (((array) $p->check)['mantras'] ?? []))->keyBy('name');
        $out = [];
        foreach ((array) ($this->data['body']['sections'] ?? []) as $i => $s) {
            foreach ((array) ($s['unchecked'] ?? []) as $j => $m) {
                $r = (array) ($found[$m['name'] ?? ''] ?? []);
                $versions = collect((array) ($r['versions'] ?? []))
                    ->reject(fn ($v) => JanunDesk::letters((string) $v['text']) === JanunDesk::letters((string) ($m['text'] ?? '')))
                    ->unique(fn ($v) => JanunDesk::letters((string) $v['text']))->values()->all();
                $out[] = ['i' => $i, 'j' => $j, 'm' => $m, 'versions' => $versions, 'note' => (string) ($r['note'] ?? ''),
                    'same' => collect((array) ($r['versions'] ?? []))->filter(fn ($v) => JanunDesk::letters((string) $v['text']) === JanunDesk::letters((string) ($m['text'] ?? '')))->pluck('site')->unique()->values()->all()];
            }
        }

        return $out;
    }

    /** Ask for the sources' wording (done on the next run of the desk, a few minutes). */
    public function askCompare(): void
    {
        abort_unless(self::canAccess(), 403);
        JanunDesk::askCompare($this->page(), (string) auth()->user()->name);
        Notification::make()->success()->title(__('খোঁজা শুরু হবে। ১০–২০ মিনিট পরে এই পাতাটি আবার খুলুন।'))->send();
    }

    /** The owner chooses a wording ($v: a page's version, or -1 for the AI's): it becomes a mantra of the page, saved now. */
    public function chooseMantra(int $i, int $j, int $v): void
    {
        abort_unless(self::canAccess(), 403);
        $m = $this->data['body']['sections'][$i]['unchecked'][$j] ?? null;
        if (! is_array($m)) {
            return;
        }
        $pick = collect($this->waiting())->first(fn ($w) => $w['i'] === $i && $w['j'] === $j);
        $version = $v >= 0 ? ($pick['versions'][$v] ?? null) : null;
        if ($v >= 0 && ! $version) {
            return;
        }
        if ($version) {
            $m['text'] = (string) $version['text'];
            $m['checked_on'] = [$version['site']];
            $m['checked_urls'] = [$version['url']];
        }
        $m['chosen'] = ['by' => (string) auth()->user()->name, 'at' => now()->toIso8601String(), 'from' => $version['url'] ?? 'draft'];
        $this->data['body']['sections'][$i]['mantras'][] = $m;
        array_splice($this->data['body']['sections'][$i]['unchecked'], $j, 1);
        $this->rev++;
        AuditLog::record('janun.mantra_chosen', null, ['key' => $this->page()->key, 'name' => $m['name'] ?? '', 'from' => $m['chosen']['from']]);
        $this->save();
        $p = $this->page();   // the board stops listing it as left out
        $check = (array) $p->check;
        $check['mantras'] = collect((array) ($check['mantras'] ?? []))->map(fn ($r) => ($r['name'] ?? null) === ($m['name'] ?? '') ? ['chosen' => true] + $r : $r)->all();
        $p->forceFill(['check' => $check])->save();
    }

    /** The owner leaves a waiting mantra out: it is taken off the page (saved now), so publishing never shows it. */
    public function dropMantra(int $i, int $j): void
    {
        abort_unless(self::canAccess(), 403);
        $m = $this->data['body']['sections'][$i]['unchecked'][$j] ?? null;
        if (! is_array($m)) {
            return;
        }
        array_splice($this->data['body']['sections'][$i]['unchecked'], $j, 1);
        $this->rev++;
        AuditLog::record('janun.mantra_dropped', null, ['key' => $this->page()->key, 'name' => $m['name'] ?? '']);
        $this->save();
    }

    /**
     * Words of $other, each marked when it is not in $base (by letters only: punctuation and spaces do not count). The
     * longest common run of words is kept; everything else is a difference. Line breaks are kept as "\n" items.
     * @return list<array{0: string, 1: bool}>
     */
    public static function diff(string $base, string $other): array
    {
        $tok = fn (string $t) => array_values(array_filter(preg_split('/[ \t]+|(\n)/u', str_replace("\r", '', $t), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY), fn ($w) => $w !== ''));
        $a = array_map(fn ($w) => JanunDesk::letters($w), array_filter($tok($base), fn ($w) => $w !== "\n"));
        $a = array_values(array_filter($a, fn ($w) => $w !== ''));
        $b = $tok($other);
        $bk = array_map(fn ($w) => $w === "\n" ? null : JanunDesk::letters($w), $b);
        $n = count($a);
        $m = count($b);
        $L = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($x = $n - 1; $x >= 0; $x--) {
            for ($y = $m - 1; $y >= 0; $y--) {
                $L[$x][$y] = $bk[$y] !== null && $bk[$y] !== '' && $a[$x] === $bk[$y] ? $L[$x + 1][$y + 1] + 1 : max($L[$x + 1][$y], $L[$x][$y + 1]);
            }
        }
        $out = [];
        $x = 0;
        $y = 0;
        while ($y < $m) {
            if ($bk[$y] === null || $bk[$y] === '') {
                $out[] = [$b[$y], false];   // a line break or punctuation alone
                $y++;
            } elseif ($x < $n && $a[$x] === $bk[$y]) {
                $out[] = [$b[$y], false];
                $x++;
                $y++;
            } elseif ($x < $n && $L[$x + 1][$y] >= $L[$x][$y + 1]) {
                $x++;   // a word of $base that $other does not have
            } else {
                $out[] = [$b[$y], true];
                $y++;
            }
        }

        return $out;
    }

    protected function getViewData(): array
    {
        $p = $this->page();

        return ['p' => $p, 'schema' => self::schema($p->kind), 'editable' => in_array($p->status, self::EDITABLE, true), 'reason' => JanunBoard::reason($p),
            'waiting' => in_array($p->status, self::EDITABLE, true) ? $this->waiting() : [], 'compare' => (array) (((array) $p->check)['compare'] ?? [])];
    }
}
