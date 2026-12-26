<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\BanglaMonth;
use App\Models\FestivalTime;
use App\Models\JanunPage;
use App\Support\BanglaDate;
use App\Support\FestivalPlan;
use App\Support\Handover;
use App\Support\JanunPlan;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D309 (owner, 2026-11-27: "yes, build the desk list"): what the জেনে রাখুন job is doing, in one read-only page:
 * every planned page with its state, date and why it was held; each festival's checked times; the calendar's months.
 */
class JanunBoard extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.janun-board';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'ছোটরা, শেখা ও খেলা';   // D512

    protected static ?string $navigationLabel = 'জেনে রাখুন';

    protected static ?string $title = 'জেনে রাখুন';

    protected static ?string $slug = 'janun';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        // D326: a held greeting set or names page needs a person before its day comes: red; held reference pages: grey
        return self::heldTimely() ? 'danger' : 'gray';
    }

    /** Greeting sets and name pages that stopped (held, or gave up after three tries). */
    public static function heldTimely(): int
    {
        return \App\Models\GreetingSet::where('status', 'held')->orWhere(fn ($q) => $q->where('status', 'planned')->where('tries', '>=', 3))->count()
            + \App\Models\NamePage::where('status', 'held')->count();
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = JanunPage::where('status', 'held')->count() + self::heldTimely()) ? \App\Support\Bn::num((string) $n) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[JanunPage::where('status', 'held')->count(), 'টি পাতা আটকে আছে'], [self::heldTimely(), 'টি শুভেচ্ছা বা নামের পাতা আটকে আছে']]);
    }

    /**
     * Owner (2026-12-01): "if there is any confusion, show me the draft and ask for publish." A held page is read in
     * full (খসড়া দেখুন) and published only when the owner clicks; a mantra that did not pass goes out as shown.
     */
    public function approve(int $id): void
    {
        abort_unless(self::canAccess(), 403);
        $p = JanunPage::findOrFail($id);
        $ok = \App\Ai\JanunDesk::approve($p, (string) auth()->user()->name);
        \Filament\Notifications\Notification::make()
            ->title($ok ? __('প্রকাশ হয়েছে') : __('এখনও প্রকাশ করা যাবে না: মন্ত্র আবার লেখা হচ্ছে, পরে দেখুন'))
            ->{$ok ? 'success' : 'warning'}()->send();
    }

    /** A held page the owner can publish now: not one that promises a mantra and has none to show yet. */
    public static function canApprove(JanunPage $p): bool
    {
        $b = (array) $p->body;

        return $p->status === 'held' && (! \App\Ai\JanunDesk::promisesMantra($p) || \App\Ai\JanunDesk::mantraCount($b) + \App\Ai\JanunDesk::uncheckedCount($b) > 0);
    }

    /** Why a page is where it is, in plain words. */
    public static function reason(JanunPage $p): string
    {
        $c = (array) $p->check;
        $parts = [];
        if (($c['removed'] ?? 0) > 0) {
            $parts[] = \App\Support\Bn::num((string) $c['removed']).'টি অংশ যাচাইয়ে ভুল বা অনিশ্চিত, তাই বাদ';
        }
        $dropped = collect((array) ($c['mantras'] ?? []))->where('kept', false)->reject(fn ($r) => ! empty($r['chosen']))->pluck('name');   // D424: one the owner chose is not left out
        if ($dropped->isNotEmpty()) {
            $parts[] = 'মন্ত্র বাদ (কোনো পরিচিত সূত্রে হুবহু মেলেনি): '.$dropped->implode(', ');
        }
        if (($c['poem']['poem'] ?? null) === 'not matched') {
            $parts[] = 'কবিতার লেখা দুটি সূত্রে হুবহু মেলেনি';
        }

        return match ($p->status) {
            'held' => (! empty($c['taken_down']) ? 'সাইট থেকে সরানো হয়েছে (মন্ত্র ছাড়া প্রকাশ হবে না); ' : '')
                .(\App\Ai\JanunDesk::uncheckedCount((array) $p->body) > 0 ? 'আপনার সিদ্ধান্তের অপেক্ষায়: খসড়া দেখে প্রকাশ করতে পারেন; ' : '')
                .'আটকে আছে: '.($parts ? implode('; ', $parts).'; ' : '').(\App\Ai\JanunDesk::promisesMantra($p) && \App\Ai\JanunDesk::mantraCount((array) $p->body) === 0
                ? (empty($c['edited']) ? 'শিরোনামে মন্ত্রের কথা আছে কিন্তু কোনো মন্ত্র যাচাইয়ে টেকেনি, তাই প্রকাশ হবে না; সপ্তাহে একবার আবার খোঁজা হবে; চাইলে "সম্পাদনা করুন" টিপে নিজে মন্ত্র লিখে প্রকাশ করতে পারেন'
                    : 'শিরোনামে মন্ত্রের কথা আছে কিন্তু কোনো মন্ত্র নেই; আপনি পাতাটি বদলেছেন, তাই ডেস্ক আর মন্ত্র খুঁজবে না: "সম্পাদনা করুন" টিপে মন্ত্র লিখে প্রকাশ করুন')
                : 'যাচাইয়ের পরে পাতা খুব ছোট হয়ে গেছে, তাই প্রকাশ হবে না'),
            'planned' => $p->tries > 0 ? 'লেখা তৈরি হয়নি ('.\App\Support\Bn::num((string) $p->tries).' বার চেষ্টা'.($p->tries >= 3 ? '; আর চেষ্টা হবে না' : '').')' : 'অপেক্ষায় (ঘণ্টায় একটি করে লেখা হয়)',
            'drafted' => 'লেখা তৈরি; যাচাই চলছে',
            default => implode('; ', $parts),
        };
    }

    protected function getViewData(): array
    {
        $order = JanunPlan::order();   // D383
        $pages = JanunPage::all()->sortBy(fn ($p) => array_search($p->key, $order, true))->values();
        $festivals = collect(FestivalPlan::FESTIVALS)->map(function ($f, $key) {
            $rows = FestivalTime::where('festival', $key)->orderBy('cycle')->orderBy('position')->get()->groupBy('cycle');

            return ['key' => $key, 'name' => $f[0], 'total' => count($f[2]), 'years' => $rows];
        })->values();
        $months = BanglaMonth::orderBy('year')->orderBy('month')->get()->groupBy('year');

        $holidays = \App\Models\HolidayList::orderBy('year')->orderBy('country')->get();
        $tithi = \App\Models\TithiDay::where('day', '>=', now('Asia/Kolkata')->toDateString())->get();

        $greetings = \App\Models\GreetingSet::all()->sortBy(fn ($g) => array_search($g->slug, array_keys(\App\Support\GreetingPlan::OCCASIONS), true))->values();   // D315

        $names = \App\Models\NamePage::all()->sortBy(fn ($p) => array_search($p->letter, array_keys(\App\Support\NamePlan::LETTERS), true).$p->gender)->values();   // D316

        return ['names' => $names, 'greetings' => $greetings, 'holidays' => $holidays, 'tithi' => ['ok' => $tithi->where('status', 'verified')->count(), 'held' => $tithi->where('status', 'held')->values(), 'last' => $tithi->max('day')], 'pages' => $pages, 'counts' => $pages->countBy('status'), 'on' => Handover::on('janun'), 'festivals' => $festivals, 'months' => $months];
    }
}
