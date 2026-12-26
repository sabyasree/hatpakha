<?php

namespace App\Filament\Support;

use App\Enums\Role;
use App\Models\AuditLog;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * D515: a list of the desk as a plain CSV file, for a meeting or an accountant. Written by this class alone (no
 * package), admins only, and every download is written to the কাজের খাতা with what was taken and how many rows.
 * The file starts with a byte-order mark, so a spreadsheet program reads the Bengali as Bengali.
 */
final class CsvExport
{
    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, scalar|null>>  $rows
     */
    public static function download(string $file, array $header, iterable $rows, string $what, int $count): StreamedResponse
    {
        abort_unless(auth()->user()?->hasRole(Role::Admin) ?? false, 403);
        AuditLog::record('desk.exported', null, ['what' => $what, 'rows' => $count, 'by' => auth()->id()]);

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row));
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell that starts like a formula is written as text (spreadsheet programs run "=…"). */
    public static function cell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }
}
