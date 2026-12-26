<?php

namespace App\Filament\Pages;

use App\Ai\EditorPackage;
use App\Enums\Role;
use App\Filament\Resources\Posts\PostResource;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\JanunPage;
use App\Models\NamePage;
use App\Models\Post;
use App\Models\Section;
use App\Support\Bn;
use App\Support\Schedule;
use App\Support\SerialDay;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * D404 (owner, 2026-12-11: "a page in desk which shows a calendar with the post planner … I can change, add. It should
 * be like a proper planner"; designed with UX): every piece's publishing time on a week or month calendar, in the four
 * daily slots (App\Support\Schedule). A scheduled piece is moved by dragging it or with "সময় বদলান"; a piece waiting
 * for a decision is never scheduled here: the chosen time is carried into the usual approve dialog (D42).
 */
class Planner extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    public const TZ = 'Asia/Kolkata';

    /** Short slot labels for the grid, and the spoken ones for screen readers and dialogs. */
    public const SLOT_SHORT = ['৯:০০', '১২:৩০', '৪:০০', '৭:৩০'];

    public const SLOT_LONG = ['সকাল ৯টা', 'দুপুর সাড়ে ১২টা', 'বিকেল ৪টে', 'সন্ধে সাড়ে ৭টা'];

    /** D515: pieces outside the four slots shown per day before "+ আরও" (the whole day opens from it). */
    public const OTHER_SHOWN = 5;

    protected string $view = 'filament.pages.planner';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'সংখ্যা ও প্রকাশ';   // D512

    protected static ?string $navigationLabel = 'প্রকাশের পরিকল্পনা';

    protected static ?string $title = 'প্রকাশের পরিকল্পনা';

    protected static ?string $slug = 'planner';

    protected static ?int $navigationSort = 1;

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url(as: 'view')]
    public string $mode = 'week';

    #[Url(as: 'from')]
    public ?string $from = null;

    /** The waiting list's filters: a section id, and "publish" (the AI said publish) or "all". */
    public ?string $waitSection = null;

    public string $waitAi = 'all';

    /** What the last change did, read out by screen readers (aria-live). */
    public string $announce = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    // ── Period ──────────────────────────────────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->mode = $this->mode === 'month' ? 'month' : 'week';
    }

    /** The first day shown (Kolkata), from the URL or today. */
    public function anchor(): Carbon
    {
        try {
            $d = filled($this->from) ? Carbon::createFromFormat('Y-m-d', (string) $this->from, self::TZ)->startOfDay() : null;
        } catch (\Throwable) {
            $d = null;
        }
        $d ??= now(self::TZ)->startOfDay();

        return $this->mode === 'month' ? $d->startOfMonth() : $d->startOfWeek(Carbon::MONDAY);
    }

    /** @return array{0: Carbon, 1: Carbon} the visible range, Kolkata days, inclusive */
    public function range(): array
    {
        $a = $this->anchor();
        if ($this->mode === 'month') {
            return [$a->copy()->startOfWeek(Carbon::MONDAY), $a->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay()];
        }

        return [$a, $a->copy()->addDays(6)];
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'month' ? 'month' : 'week';
        $this->from = $this->anchor()->format('Y-m-d');
    }

    public function shift(int $dir): void
    {
        $a = $this->anchor();
        $this->from = ($this->mode === 'month' ? $a->addMonthsNoOverflow($dir <=> 0) : $a->addWeeks($dir <=> 0))->format('Y-m-d');
    }

    public function goToday(): void
    {
        $this->from = null;
    }

    public function goTo(string $date): void
    {
        $this->mode = 'week';
        $this->from = $date;
    }

    // ── Data ────────────────────────────────────────────────────────────────────────────────────────────────────

    /** The slot (0-3) a time belongs to: the nearest within an hour; null = "অন্য সময়". */
    public static function slotOf(Carbon $at): ?int
    {
        $at = $at->copy()->setTimezone(self::TZ);
        $best = null;
        $gap = 61;
        foreach (Schedule::slots($at) as $i => $slot) {
            $d = abs($slot->diffInMinutes($at, false));
            if ($d <= 60 && $d < $gap) {
                [$best, $gap] = [$i, $d];
            }
        }

        return $best;
    }

    /**
     * Everything with a time in the range, as plain arrays (D18: nothing cached; only the visible days are read).
     *
     * @return list<array<string,mixed>>
     */
    public function items(Carbon $from, Carbon $to): array
    {
        $a = $from->copy()->setTimezone(self::TZ)->startOfDay();
        $b = $to->copy()->setTimezone(self::TZ)->endOfDay();
        $now = now();
        $out = [];

        $posts = Post::query()->with(['section:id,name_bn', 'authors', 'serial:id,day'])
            ->whereIn('status', ['scheduled', 'published'])->whereBetween('published_at', [$a->copy()->utc(), $b->copy()->utc()])
            ->orderBy('published_at')->limit(400)->get();
        // Waiting for the writer's OK: the time is kept with the word changes (few at a time; filtered here).
        $confirm = Post::query()->with(['section:id,name_bn', 'authors', 'serial:id,day'])
            ->where('status', 'confirm')->limit(200)->get()
            ->filter(fn (Post $p) => filled($p->pending_edits['at'] ?? null))
            ->each(fn (Post $p) => $p->setAttribute('planner_at', Carbon::parse((string) $p->pending_edits['at'])))
            ->filter(fn (Post $p) => $p->planner_at->between($a, $b));

        foreach ($posts->concat($confirm) as $p) {
            $at = ($p->planner_at ?? $p->published_at)->copy()->setTimezone(self::TZ);
            $desk = $p->authors->contains(fn ($au) => (bool) $au->is_desk);
            $kind = match (true) {
                $p->status === 'confirm' => 'confirm',
                $p->published_at <= $now => 'published',
                $desk => 'desk',
                (bool) $p->serial_id => 'serial',
                default => 'scheduled',
            };
            $out[] = [
                'key' => 'post-'.$p->id, 'type' => 'post', 'id' => $p->id, 'kind' => $kind,
                'title' => (string) $p->title, 'writer' => (string) ($p->authors->first()?->publicName() ?? ''),
                'section' => (string) ($p->section?->name_bn ?? ''), 'initial' => mb_substr((string) ($p->section?->name_bn ?? '·'), 0, 1),
                'at' => $at->toIso8601String(), 'date' => $at->format('Y-m-d'), 'slot' => self::slotOf($at),
                'episode' => $p->serial_id ? (int) $p->episode_no : null, 'serial' => (bool) $p->serial_id,
                'movable' => in_array($kind, ['scheduled', 'serial', 'confirm'], true) && $at->gt($now),
                'open' => $kind === 'published' ? $p->url() : route('post.preview', $p),
                'edit' => PostResource::getUrl('edit', ['record' => $p]),
            ];
        }

        // The desk's own pages (D301, D314): shown, never moved here
        $board = JanunBoard::canAccess() ? JanunBoard::getUrl() : null;
        foreach (JanunPage::whereIn('status', ['scheduled', 'published'])->whereBetween('publish_at', [$a->copy()->utc(), $b->copy()->utc()])->limit(100)->get() as $j) {
            $out[] = $this->deskItem('janun-'.$j->id, $j->id, (string) $j->title, $j->sectionName(), $j->publish_at, $j->status === 'published' ? $j->url() : $board, $board);
        }
        foreach (NamePage::whereIn('status', ['scheduled', 'live'])->whereBetween('publish_at', [$a->copy()->utc(), $b->copy()->utc()])->limit(100)->get() as $n) {
            $out[] = $this->deskItem('name-'.$n->id, $n->id, $n->title(), __('নাম'), $n->publish_at, $n->status === 'live' ? $n->url() : $board, $board);
        }

        usort($out, fn ($x, $y) => [$x['at'], $x['key']] <=> [$y['at'], $y['key']]);

        return $out;
    }

    private function deskItem(string $key, int $id, string $title, string $section, Carbon $at, ?string $open, ?string $edit): array
    {
        $at = $at->copy()->setTimezone(self::TZ);

        return ['key' => $key, 'type' => 'desk', 'id' => $id, 'kind' => 'desk', 'title' => $title, 'writer' => __('হাতপাখা ডেস্ক'),
            'section' => $section, 'initial' => mb_substr($section, 0, 1), 'at' => $at->toIso8601String(), 'date' => $at->format('Y-m-d'),
            'slot' => self::slotOf($at), 'episode' => null, 'serial' => false, 'movable' => false, 'open' => $open, 'edit' => $edit];
    }

    /** @return array<string,string> issue day (Kolkata) => title */
    public function issues(Carbon $from, Carbon $to): array
    {
        return Issue::whereNotNull('published_at')
            ->whereBetween('published_at', [$from->copy()->setTimezone(self::TZ)->startOfDay()->utc(), $to->copy()->setTimezone(self::TZ)->endOfDay()->utc()])
            ->get(['id', 'title', 'published_at'])
            ->mapWithKeys(fn (Issue $i) => [$i->published_at->copy()->setTimezone(self::TZ)->format('Y-m-d') => (string) $i->title])->all();
    }

    /** The word every item carries, so colour is never the only signal. */
    public static function tag(array $item): string
    {
        return match ($item['kind']) {
            'confirm' => __('সম্মতির অপেক্ষায়'),
            'published' => __('প্রকাশিত'),
            'serial' => __('পর্ব').' '.Bn::num((string) ($item['episode'] ?: '')),
            'desk' => __('ডেস্ক'),
            default => __('সূচিতে'),
        };
    }

    /** One day's spoken name, e.g. "শনিবার ১২ ডিসেম্বর". */
    public static function dayName(Carbon $d): string
    {
        return Bn::num($d->copy()->locale(app()->getLocale())->isoFormat('dddd D MMMM'));
    }

    /** The days on screen, each with its four slots and the "other times" row. */
    public function days(): array
    {
        [$a, $b] = $this->range();
        $items = collect($this->items($a, $b))->groupBy('date');
        $issues = $this->issues($a, $b);
        $now = now(self::TZ);
        $month = $this->anchor()->month;
        $days = [];
        for ($d = $a->copy(); $d->lte($b); $d = $d->copy()->addDay()) {
            $key = $d->format('Y-m-d');
            $list = collect($items->get($key, []))->values();
            $slots = [];
            foreach (Schedule::slots($d) as $i => $slot) {
                $in = $list->whereStrict('slot', $i)->values()->all();
                $slots[] = ['i' => $i, 'at' => $slot->toIso8601String(), 'past' => $slot->lte($now), 'items' => $in,
                    'aria' => self::dayName($d).', '.__(self::SLOT_LONG[$i]).', '.($in ? Bn::num((string) count($in)).__('টি লেখা') : __('খালি'))];
            }
            $days[] = [
                'date' => $key, 'name' => self::dayName($d), 'dow' => Bn::num($d->copy()->locale(app()->getLocale())->isoFormat('ddd')),
                'num' => Bn::num($d->format('j')), 'month' => Bn::num($d->copy()->locale(app()->getLocale())->isoFormat('MMM')),
                'past' => $d->lt($now->copy()->startOfDay()), 'today' => $d->isSameDay($now), 'saturday' => $d->isSaturday(),
                'out' => $this->mode === 'month' && $d->month !== $month, 'issue' => $issues[$key] ?? null,
                'slots' => $slots, 'other' => $list->whereNull('slot')->values()->all(), 'all' => $list->all(), 'count' => $list->count(),
            ];
        }

        return $days;
    }

    /**
     * Pieces sent in by writers and waiting for a decision: the AI's "publish" first (best score first), then the ones
     * the AI has not read, then the rest.
     *
     * @return list<array<string,mixed>>
     */
    public function waiting(): array
    {
        $q = Post::query()->with(['section:id,name_bn', 'authors', 'latestAiReview'])
            ->where('status', 'pending')->whereNotNull('submitted_by')->orderBy('submitted_at')->limit(150);
        if (filled($this->waitSection)) {
            $q->where('section_id', (int) $this->waitSection);
        }

        return $q->get()->map(function (Post $p) {
            $r = EditorPackage::report($p);
            $decision = $r['decision'] ?? null;

            return ['id' => $p->id, 'title' => (string) $p->title, 'writer' => (string) ($p->authors->first()?->publicName() ?? ''),
                'section' => (string) ($p->section?->name_bn ?? ''), 'serial' => (bool) $p->serial_id,
                'days' => $p->submitted_at ? (int) floor($p->submitted_at->diffInDays(now(), true)) : null,
                'ai' => $r === null ? 'none' : (string) $decision, 'score' => (float) ($r['score'] ?? 0),
                'rank' => $decision === 'publish' ? 0 : ($r === null ? 1 : 2)];
        })->when($this->waitAi === 'publish', fn ($c) => $c->where('ai', 'publish'))
            ->sort(fn ($x, $y) => [$x['rank'], -$x['score']] <=> [$y['rank'], -$y['score']])->values()->all();
    }

    public function getViewData(): array
    {
        [$a, $b] = $this->range();
        $anchor = $this->anchor();

        return [
            'days' => $this->days(),
            'waiting' => $this->waiting(),
            'sections' => Section::orderBy('sort')->pluck('name_bn', 'id')->all(),
            'period' => $this->mode === 'month'
                ? Bn::num($anchor->copy()->locale(app()->getLocale())->isoFormat('MMMM YYYY'))
                : Bn::num($a->copy()->locale(app()->getLocale())->isoFormat('D MMM')).' – '.Bn::num($b->copy()->locale(app()->getLocale())->isoFormat('D MMM YYYY')),
        ];
    }

    // ── Rules and changes ───────────────────────────────────────────────────────────────────────────────────────

    /** Why a piece cannot go at this time (null = it can). */
    public static function refusal(Post $post, Carbon $at): ?string
    {
        if ($at->lte(now())) {
            return __('পেরিয়ে যাওয়া সময়ে বসানো যায় না। সামনের একটি সময় বেছে নিন।');
        }
        if ($post->serial && ! $post->serial->isEpisodeDay($at)) {
            return __(SerialDay::MESSAGE);
        }

        return null;
    }

    /** What to know before moving (allowed all the same). @return list<string> */
    public function warnings(Post $post, Carbon $at): array
    {
        $k = $at->copy()->setTimezone(self::TZ);
        $day = collect($this->items($k, $k))->reject(fn ($i) => $i['key'] === 'post-'.$post->id);
        $w = [];
        if (! $post->serial_id && ($t = $this->issues($k, $k)[$k->format('Y-m-d')] ?? null)) {
            $w[] = __('এই দিনে সংখ্যা বেরোচ্ছে: ').$t;
        }
        if ($day->count() >= Schedule::PER_DAY) {
            $w[] = __('দিনে ৪টির বেশি');
        }
        if (($s = self::slotOf($k)) !== null && $day->whereStrict('slot', $s)->isNotEmpty()) {
            $w[] = __('একই সময়ে ২টি');
        }

        return $w;
    }

    /** The current time of a movable piece (scheduled, or waiting for the writer's OK). */
    private static function timeOf(Post $post): ?Carbon
    {
        return $post->status === 'confirm' ? (filled($post->pending_edits['at'] ?? null) ? Carbon::parse((string) $post->pending_edits['at']) : null) : $post->published_at;
    }

    public static function when(Carbon $at): string
    {
        $k = $at->copy()->setTimezone(self::TZ);
        $s = self::slotOf($k);

        return self::dayName($k).', '.($s !== null && $k->format('H:i') === Schedule::TIMES[$s] ? __(self::SLOT_LONG[$s]) : Bn::num($k->format('h:i')).' '.($k->hour < 12 ? 'AM' : 'PM'));
    }

    /**
     * Move a scheduled piece (or one waiting for the writer's OK) to another time. Only the time changes.
     * The writer is not e-mailed about a new time (the owner may ask for that later).
     */
    public function move(int $postId, string $to): bool
    {
        abort_unless(self::canAccess(), 403);
        $post = Post::with(['serial', 'authors'])->findOrFail($postId);
        $at = Carbon::parse($to)->utc()->seconds(0);
        $old = self::timeOf($post);

        $why = match (true) {
            ! in_array($post->status, ['scheduled', 'confirm'], true) || ! $old || $old->lte(now()) => __('প্রকাশিত লেখা সরানো যায় না।'),
            $post->authors->contains(fn ($a) => (bool) $a->is_desk) => __('ডেস্কের লেখা এখান থেকে সরানো যায় না।'),
            default => self::refusal($post, $at),
        };
        if ($why) {
            Notification::make()->title($why)->danger()->send();
            $this->announce = $why;

            return false;
        }

        if ($post->status === 'confirm') {
            $post->forceFill(['pending_edits' => array_merge((array) $post->pending_edits, ['at' => $at->toIso8601String()])])->save();
        } else {
            $post->forceFill(['published_at' => $at])->save();
        }
        AuditLog::record('post.rescheduled', $post, ['from' => $old->copy()->utc()->toIso8601String(), 'to' => $at->toIso8601String()]);
        $this->announce = $post->title.': '.self::when($at);
        Notification::make()->title(__('সময় বদলেছে'))->body($this->announce)->success()->send();

        return true;
    }

    /**
     * A waiting piece is never scheduled here (D42): the chosen time is kept for the approve dialog, which opens on the
     * posts list with the time already filled in.
     */
    public function place(int $postId, string $at)
    {
        abort_unless(self::canAccess(), 403);
        $post = Post::with('serial')->where('status', 'pending')->findOrFail($postId);
        $time = Carbon::parse($at)->utc()->seconds(0);
        if ($why = self::refusal($post, $time)) {
            Notification::make()->title($why)->danger()->send();
            $this->announce = $why;

            return null;
        }
        session(['planner.at.'.$post->id => $time->toIso8601String()]);

        return redirect(self::approveUrl($post));
    }

    public static function approveUrl(Post $post): string
    {
        return PostResource::getUrl('index', ['tab' => 'review', 'tableAction' => 'approve', 'tableActionRecord' => $post->id]);
    }

    /** The approve dialog's time, if the planner chose one (read once). */
    public static function takeChosenTime(Post $post): ?Carbon
    {
        $v = session()->pull('planner.at.'.$post->id);

        return $v ? Carbon::parse((string) $v) : null;
    }

    // ── Dialogs ─────────────────────────────────────────────────────────────────────────────────────────────────

    /** The time chooser: a day, one of the four slots, or another time. */
    private static function timeFields(?Carbon $at = null): array
    {
        $opts = [];
        foreach (Schedule::TIMES as $i => $t) {
            $opts[$t] = __(self::SLOT_LONG[$i]);
        }
        $opts['other'] = __('অন্য সময়');

        return [
            DatePicker::make('day')->label(__('দিন'))->required()->native(false)->displayFormat('d/m/Y')->minDate(now(self::TZ)->startOfDay()),
            Radio::make('slot')->label(__('সময়'))->options($opts)->required()->live()->inline(),
            TimePicker::make('time')->label(__('অন্য সময়'))->seconds(false)->visible(fn ($get) => $get('slot') === 'other')->required(fn ($get) => $get('slot') === 'other'),
        ];
    }

    private static function fillTime(?Carbon $at): array
    {
        $k = ($at ?? Schedule::nextSlot())->copy()->setTimezone(self::TZ);
        $s = in_array($k->format('H:i'), Schedule::TIMES, true) ? $k->format('H:i') : 'other';

        return ['day' => $k->format('Y-m-d'), 'slot' => $s, 'time' => $k->format('H:i')];
    }

    private static function timeFrom(array $data): string
    {
        $t = ($data['slot'] ?? '') === 'other' ? substr((string) ($data['time'] ?? '09:00'), 0, 5) : (string) $data['slot'];

        return Carbon::createFromFormat('Y-m-d H:i', substr((string) $data['day'], 0, 10).' '.$t, self::TZ)->toIso8601String();
    }

    /** A piece's card: what it is, when, and what can be done. */
    public function detailAction(): Action
    {
        return Action::make('detail')->slideOver()->modalWidth(Width::Medium)
            ->modalHeading(fn (array $arguments) => $this->find((string) ($arguments['key'] ?? ''))['title'] ?? __('লেখা'))
            ->modalSubmitAction(false)->modalCancelActionLabel(__('বন্ধ করুন'))
            ->modalContent(fn (array $arguments) => \App\Filament\Support\Safe::view('filament.pages.planner-detail', ['item' => $this->find((string) ($arguments['key'] ?? ''))]));
    }

    /** One item by its key, read again from the database. */
    public function find(string $key): ?array
    {
        [$type, $id] = array_pad(explode('-', $key, 2), 2, '0');
        $at = match ($type) {
            'post' => ($p = Post::find((int) $id)) ? self::timeOf($p) : null,
            'janun' => JanunPage::find((int) $id)?->publish_at,
            'name' => NamePage::find((int) $id)?->publish_at,
            default => null,
        };
        if (! $at) {
            return null;
        }
        $item = collect($this->items($at, $at))->firstWhere('key', $key);
        if ($item && $type === 'post') {
            $item['status'] = (string) Post::whereKey((int) $id)->value('status');
        }

        return $item;
    }

    public function rescheduleAction(): Action
    {
        return Action::make('reschedule')->label(__('সময় বদলান'))->icon('heroicon-o-clock')
            ->modalHeading(fn (array $arguments) => __('সময় বদলান: ').(Post::find((int) ($arguments['id'] ?? 0))?->title ?? ''))
            ->modalDescription(fn (array $arguments) => ($p = Post::find((int) ($arguments['id'] ?? 0))) && ($t = self::timeOf($p)) ? __('এখন: ').self::when($t) : null)
            ->modalSubmitActionLabel(__('সময় বদলান'))
            ->fillForm(fn (array $arguments) => self::fillTime(($p = Post::find((int) ($arguments['id'] ?? 0))) ? self::timeOf($p) : null))
            ->schema(self::timeFields())
            ->action(function (array $data, array $arguments, Action $action) {
                if (! $this->move((int) ($arguments['id'] ?? 0), self::timeFrom($data))) {
                    $action->halt();
                }
            });
    }

    /** A drop on the calendar: says what changes, then moves. */
    public function moveAction(): Action
    {
        return Action::make('move')->requiresConfirmation()->icon('heroicon-o-arrows-right-left')
            ->modalHeading(fn (array $arguments) => __('সময় বদলাবেন?').' '.(Post::find((int) ($arguments['id'] ?? 0))?->title ?? ''))
            ->modalDescription(function (array $arguments) {
                $p = Post::with('serial')->find((int) ($arguments['id'] ?? 0));
                $old = $p ? self::timeOf($p) : null;
                if (! $p || ! $old || blank($arguments['to'] ?? null)) {
                    return null;
                }
                $to = Carbon::parse((string) $arguments['to']);
                $lines = [__('পুরনো: ').self::when($old).' → '.__('নতুন: ').self::when($to)];
                if ($why = self::refusal($p, $to)) {
                    $lines[] = $why;
                }

                return implode(' · ', array_merge($lines, $this->warnings($p, $to)));
            })
            ->modalSubmitActionLabel(__('হ্যাঁ, সরান'))
            ->action(fn (array $arguments) => $this->move((int) ($arguments['id'] ?? 0), (string) ($arguments['to'] ?? '')));
    }

    /** "বসান" on a waiting piece: choose the time, then decide in the approve dialog. */
    public function placeAction(): Action
    {
        return Action::make('place')->label(__('বসান'))->icon('heroicon-o-calendar')
            ->modalHeading(fn (array $arguments) => __('কবে প্রকাশ হবে: ').(Post::find((int) ($arguments['id'] ?? 0))?->title ?? ''))
            ->modalDescription(__('সময় বেছে নিলে "মনোনীত" ডায়ালগ খুলবে, সেই সময় বসানো থাকবে। সেখানে মনোনীত করলেই লেখা সূচিতে উঠবে।'))
            ->modalSubmitActionLabel(__('এগিয়ে যান'))
            ->fillForm(fn () => self::fillTime(null))
            ->schema(self::timeFields())
            ->action(fn (array $data, array $arguments) => $this->place((int) ($arguments['id'] ?? 0), self::timeFrom($data)));
    }

    /** An empty slot clicked: pick a waiting piece for it. */
    public function fillAction(): Action
    {
        return Action::make('fill')->icon('heroicon-o-plus')
            ->modalHeading(fn (array $arguments) => __('এই সময়ে কোন লেখা: ').(filled($arguments['at'] ?? null) ? self::when(Carbon::parse((string) $arguments['at'])) : ''))
            ->modalDescription(__('বেছে নিলে "মনোনীত" ডায়ালগ খুলবে, এই সময় বসানো থাকবে।'))
            ->modalSubmitActionLabel(__('এগিয়ে যান'))
            ->schema([
                Select::make('post')->label(__('অপেক্ষায় থাকা লেখা'))->required()->searchable()
                    ->options(fn () => collect($this->waiting())->mapWithKeys(fn ($w) => [$w['id'] => $w['title'].' — '.$w['writer']])->all()),
            ])
            ->action(fn (array $data, array $arguments) => $this->place((int) $data['post'], (string) ($arguments['at'] ?? '')));
    }

    /** A month day with more than fits: its full list. */
    public function dayAction(): Action
    {
        return Action::make('day')->slideOver()->modalWidth(Width::Medium)
            ->modalHeading(fn (array $arguments) => filled($arguments['date'] ?? null) ? self::dayName(Carbon::createFromFormat('Y-m-d', (string) $arguments['date'], self::TZ)) : '')
            ->modalSubmitAction(false)->modalCancelActionLabel(__('বন্ধ করুন'))
            ->modalContent(function (array $arguments) {
                $d = Carbon::createFromFormat('Y-m-d', (string) ($arguments['date'] ?? now(self::TZ)->format('Y-m-d')), self::TZ);

                return \App\Filament\Support\Safe::view('filament.pages.planner-day', ['items' => $this->items($d, $d), 'date' => $d->format('Y-m-d')]);
            });
    }
}
