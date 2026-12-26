<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Support\HealthReport as Report;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * Owner (2026-11-12): the weekly / monthly health report lives here, not in an email. One verdict on top,
 * "waiting for you" next, then each part of the site with its numbers and a link to where to act.
 */
class HealthReport extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.health-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $navigationLabel = 'সাপ্তাহিক রিপোর্ট';

    protected static ?string $title = 'সাপ্তাহিক রিপোর্ট';

    protected static ?string $slug = 'health';
    protected static string|\UnitEnum|null $navigationGroup = 'রিপোর্ট ও খাতা';   // D512

    protected static ?int $navigationSort = 1;

    #[Url]
    public string $period = 'week';

    #[Url]
    public int $back = 0;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return \App\Support\DeskInbox::join([[1, ' জরুরি বিষয় আছে, খুলে দেখুন']]);   // D279: every number says what it counts
    }

    public static function getNavigationBadge(): ?string
    {
        return rescue(fn () => cache()->remember('desk.health.badge', 600, fn () => Report::build()['overall'] === Report::URGENT ? '!' : null), null, false);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';   // D279: red = waiting for you, grey = for information
    }

    public function show(string $period, int $back = 0): void
    {
        $this->period = $period === 'month' ? 'month' : 'week';
        $this->back = max(0, min(24, $back));
    }

    /**
     * D515: the numbers of the period on the screen as a CSV file (admin only, logged). Three columns: where, what,
     * how many. Totals only; no reader or writer is named in it.
     */
    public function export()
    {
        abort_unless(static::canAccess(), 403);
        $r = Report::build($this->period, $this->back);
        $rows = self::exportRows($r);

        return \App\Filament\Support\CsvExport::download('hatpakha-report-'.$r['from']->format('Y-m-d').'-'.$r['to']->format('Y-m-d').'.csv',
            ['section', 'measure', 'value'], $rows, 'report:'.$r['period'].':'.$r['from']->format('Y-m-d'), count($rows));
    }

    /** @return list<array{0: string, 1: string, 2: int|float|string}> */
    public static function exportRows(array $r): array
    {
        $rows = [['period', 'from', $r['from']->format('Y-m-d')], ['period', 'to', $r['to']->format('Y-m-d')]];
        foreach (['readers', 'publishing', 'comments', 'mail', 'phones', 'returning', 'ai', 'site'] as $part) {
            foreach ((array) ($r[$part] ?? []) as $key => $value) {
                if (in_array($key, ['status', 'why', 'top', 'places', 'issue_needs', 'checked_at'], true)) {
                    continue;
                }
                if (is_array($value)) {
                    foreach ($value as $k => $v) {
                        if (is_scalar($v)) {
                            $rows[] = [$part, $key.'.'.$k, $v];
                        }
                    }
                } elseif (is_scalar($value)) {
                    $rows[] = [$part, (string) $key, $value];
                }
            }
        }
        $g = rescue(fn () => \App\Support\DeskNumbers::growth(), null, false);
        if ($g) {
            $rows[] = ['growth', 'new_members.7_days', $g['members'][0]];
            $rows[] = ['growth', 'new_members.30_days', $g['members'][1]];
            foreach (['letters' => 'magazine_letter_list', 'printables' => 'printables_list'] as $key => $name) {
                foreach (['joined', 'confirmed', 'left'] as $m) {
                    $rows[] = ['growth', $name.'.'.$m.'.7_days', $g[$key][$m][0]];
                    $rows[] = ['growth', $name.'.'.$m.'.30_days', $g[$key][$m][1]];
                }
            }
            $rows[] = ['growth', 'magazine_letter_list.now', $g['lettersNow']];
            $rows[] = ['growth', 'printables_list.now', $g['printablesNow']];
        }
        $a = rescue(fn () => \App\Support\DeskNumbers::arcade(), null, false);
        foreach ((array) ($a['total'] ?? []) as $k => $v) {
            $rows[] = ['games', (string) $k, $v];
        }
        if (auth()->user()?->hasRole(Role::Admin)) {
            foreach ((array) rescue(fn () => \App\Models\Sponsor::totals(), [], false) as $k => $v) {
                $rows[] = ['sponsors_rupees', (string) $k, $v];
            }
        }

        return $rows;
    }

    public function getViewData(): array
    {
        return ['r' => Report::build($this->period, $this->back)];
    }
}
