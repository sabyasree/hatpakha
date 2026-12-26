<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Filament\Support\DeskHelp;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D512 (owner approved): "ডেস্ক সহায়িকা", the desk's own guide: what can be done by hand and where, when to use it,
 * whether it also runs by itself, and the list of reports. Everything shown comes from App\Filament\Support\DeskHelp.
 * Read-only: the page changes nothing. An editor sees the lines an editor can open.
 */
class DeskGuide extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.desk-guide';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'ডেস্ক সহায়িকা';

    protected static ?string $title = 'ডেস্ক সহায়িকা';

    protected static ?string $slug = 'guide';

    protected static ?int $navigationSort = -1;   // right under আজকের কাজ, above the groups

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Editor) ?? false;
    }

    /**
     * Every menu entry this person can open: Bengali name => [name in the desk's language, its group, its address].
     *
     * @return array<string, array{0:string,1:?string,2:string}>
     */
    public static function menu(): array
    {
        $out = [];
        foreach (Filament::getNavigation() as $group) {
            foreach ($group->getItems() as $item) {
                $out[$item->getLabel()] = [$item->getLabel(), $group->getLabel(), $item->getUrl()];
            }
        }

        return $out;
    }

    /** @return array{jobs: array<string, array{title:string,about:string,rows:list<array>}>, reports: list<array>} */
    public function guide(): array
    {
        $en = app()->getLocale() === 'en';
        $pick = fn (?array $pair) => $pair === null ? null : $pair[$en ? 1 : 0];
        $menu = self::menu();
        $admin = auth()->user()?->hasRole(Role::Admin) ?? false;
        // where: "group → entry", in the desk's language, with the entry's address when this person can open it
        $where = function (string $bn) use ($menu) {
            $label = \App\Filament\Support\DeskMenu::text($bn);
            $hit = $menu[$label] ?? null;

            return ['label' => $label, 'group' => $hit[1] ?? null, 'url' => $hit[2] ?? null];
        };
        $jobs = [];
        foreach (DeskHelp::JOBS as $key => [$bn, $english, $about]) {
            $jobs[$key] = ['title' => $en ? $english : $bn, 'about' => $pick($about), 'rows' => []];
        }
        foreach (DeskHelp::features() as $f) {
            if ($f['who'] === 'admin' && ! $admin) {
                continue;
            }
            $jobs[$f['job']]['rows'][] = ['name' => $pick($f['name']), 'does' => $pick($f['does']), 'when' => $pick($f['when']), 'auto' => $pick($f['auto']),
                'where' => $where($f['menu']), 'admin' => $f['who'] === 'admin'];
        }
        $reports = [];
        foreach (DeskHelp::reports() as $r) {
            if ($r['who'] === 'admin' && ! $admin) {
                continue;
            }
            $reports[] = ['name' => $pick($r['name']), 'answers' => $pick($r['answers']), 'where' => $where($r['menu'])];
        }

        return ['jobs' => array_filter($jobs, fn ($j) => $j['rows'] !== []), 'reports' => $reports];
    }
}
