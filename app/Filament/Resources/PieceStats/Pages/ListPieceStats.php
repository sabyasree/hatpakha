<?php

namespace App\Filament\Resources\PieceStats\Pages;

use App\Filament\Resources\PieceStats\PieceStatResource;
use App\Support\Bn;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;

class ListPieceStats extends ListRecords
{
    protected static string $resource = PieceStatResource::class;

    /** D515: every published piece with its numbers, as a CSV file (admin only, logged). No reader is named in it. */
    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('export')->label(__('CSV ফাইলে নামান'))->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible(fn () => auth()->user()?->hasRole(\App\Enums\Role::Admin) ?? false)
                ->action(function () {
                    $query = PieceStatResource::getEloquentQuery()->orderByDesc('views_30')->orderBy('posts.id');
                    $count = (clone $query)->count();
                    $rows = (function () use ($query) {
                        foreach ($query->lazy(300) as $p) {
                            yield [$p->title, $p->authors->map(fn ($a) => $a->publicName())->implode(', '), $p->section?->name_bn, $p->url(), $p->published_at?->timezone('Asia/Kolkata')->format('Y-m-d'),
                                (int) $p->views_30, (int) $p->views_all, (int) $p->likes_count, (int) $p->comments_n, (int) $p->saves_n, (int) $p->finished_n, (int) $p->from_search, (int) $p->from_social];
                        }
                    })();

                    return \App\Filament\Support\CsvExport::download('hatpakha-pieces.csv',
                        ['title', 'writer', 'section', 'address', 'published', 'opened_30_days', 'opened_total', 'likes', 'comments', 'saves', 'read_to_the_end', 'from_google', 'from_social'],
                        $rows, 'pieces', $count);
                }),
        ];
    }

    /** The whole site in one line: the last 30 days against the 30 before. */
    public function getSubheading(): ?string
    {
        $sum = fn (int $from, int $to) => (int) DB::table('post_views')->whereBetween('day', [now()->subDays($from)->toDateString(), now()->subDays($to)->toDateString()])->sum('views');
        $now = $sum(29, 0);
        $before = $sum(59, 30);

        return __('গত ৩০ দিনে সব লেখা মিলিয়ে :now বার খোলা হয়েছে (তার আগের ৩০ দিনে :before বার)। যে কোনো কলামের নামে টিপলে সেই অনুযায়ী সাজানো হবে।',
            ['now' => Bn::num((string) $now), 'before' => Bn::num((string) $before)]);
    }
}
