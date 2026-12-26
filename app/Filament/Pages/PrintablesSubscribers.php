<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\PrintableSubscriber;
use App\Support\PrintablesList;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D469: the parents-and-teachers list for free printables, apart from the magazine's list (গ্রাহক তালিকা). How many,
 * in which language, parents or teachers, where they came from; the newest fifty; the confirmed addresses as a CSV
 * file; "remove" (the row stays as unsubscribed, so the address is never mailed again); and what is printed and
 * downloaded most. Admins only (it shows e-mail addresses). Letters to this list are written and sent in চিঠি, on the
 * owner's click; nothing here sends anything.
 */
class PrintablesSubscribers extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.printables-subscribers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPrinter;

    protected static ?string $navigationLabel = 'ছাপার পাতার গ্রাহক';

    protected static ?string $title = 'ছাপার পাতার গ্রাহক';

    protected static ?string $slug = 'printables-list';

    protected static string|\UnitEnum|null $navigationGroup = 'ছোটরা, শেখা ও খেলা';   // D512

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public function getViewData(): array
    {
        return [
            'totals' => PrintablesList::totals(),
            'latest' => PrintableSubscriber::latest('id')->limit(50)->get(),
            'top7' => PrintablesList::top(7),
            'top30' => PrintablesList::top(30),
            'packs' => [
                'ask7' => PrintablesList::sum('pack_ask', 7), 'open7' => PrintablesList::sum('pack_open', 7), 'join7' => PrintablesList::sum('join', 7),
                'ask30' => PrintablesList::sum('pack_ask', 30), 'open30' => PrintablesList::sum('pack_open', 30), 'join30' => PrintablesList::sum('join', 30),
                // D480: the box before a print: shown, answered with an address. D511: "No thanks" is gone, so its count
                // no longer grows; the old total is kept and shown as what happened before the address was needed.
                'gate7' => PrintablesList::sum('gate', 7), 'gateJoin7' => PrintablesList::sum('gate_join', 7),
                'gate30' => PrintablesList::sum('gate', 30), 'gateJoin30' => PrintablesList::sum('gate_join', 30),
                'gateSkip30' => PrintablesList::sum('gate_skip', 30), 'gateSkipEver' => PrintablesList::ever('gate_skip'),
            ],
            'families' => PrintablesList::byFamily(30),   // D471
            'postal' => filled(config('mail.postal_address')),
        ];
    }

    /** Stop letters to an address. The row stays (unsubscribed), so signing up again cannot put it back. */
    public function remove(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $s = PrintableSubscriber::findOrFail($id);
        PrintablesList::unsubscribe($s);
        AuditLog::record('printables.removed', null, ['subscriber' => $s->id]);
        Notification::make()->title(__('ঠিকানাটি তালিকা থেকে সরানো হল; আর ই-মেল যাবে না'))->success()->send();
    }

    /** The confirmed addresses as a CSV file (address, language, parent or teacher, where from, when confirmed). */
    public function export()
    {
        abort_unless(static::canAccess(), 403);
        AuditLog::record('printables.exported', null, ['count' => PrintableSubscriber::mailable()->count()]);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'language', 'role', 'source', 'source_page', 'confirmed_at', 'packs_opened']);
            PrintableSubscriber::mailable()->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    // a cell that starts like a formula is written as text (spreadsheet programs run "=…")
                    $safe = fn (?string $v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
                    fputcsv($out, [$safe($s->email), $s->lang, (string) $s->role, $s->source_kind, $safe($s->source_path), $s->consented_at?->toDateString(), $s->packs_opened]);
                }
            });
            fclose($out);
        }, 'hatpakha-printables-list.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
