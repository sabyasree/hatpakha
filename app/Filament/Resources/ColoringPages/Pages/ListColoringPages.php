<?php

namespace App\Filament\Resources\ColoringPages\Pages;

use App\Ai\ColoringArtist;
use App\Filament\Resources\ColoringPages\ColoringPageResource;
use App\Models\ColoringPage;
use App\Support\Bn;
use App\Support\ColoringPages;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListColoringPages extends ListRecords
{
    protected static string $resource = ColoringPageResource::class;

    public const BATCH = 20;

    /** How many pictures stand where, and what has been spent. */
    public function getSubheading(): ?string
    {
        $by = ColoringPage::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $n = fn (string $s) => Bn::num((string) ($by[$s] ?? 0));

        return __('দেখার অপেক্ষায়: ').$n('drawn').' · '.__('প্রকাশিত: ').$n('approved').' · '.__('বাদ: ').$n('rejected').' · '.__('এখনও আঁকা হয়নি: ').$n('planned')
            .' · '.__('আঁকার তালিকায়: ').Bn::num((string) ColoringPage::whereNotNull('queued_at')->count())
            .' · '.__('এ পর্যন্ত খরচ: $').Bn::num(number_format((float) ColoringPage::sum('cost_usd'), 2))
            .' · '.__('সাইটে দেখানো বিভাগ: ').Bn::num((string) count(ColoringPages::listed())).__(' (একটি বিভাগ দেখাতে অন্তত ৪টি প্রকাশিত ছবি লাগে)');
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, string $status, bool $red = false) => Tab::make($label)
            ->badge(fn () => ($n = ColoringPage::where('status', $status)->count()) ? Bn::num((string) $n) : null)->badgeColor($red ? 'danger' : 'gray')
            ->modifyQueryUsing(fn ($query) => $query->where('status', $status));

        return [
            'drawn' => $tab(__('দেখার অপেক্ষায়'), 'drawn', true),
            'approved' => $tab(__('প্রকাশিত'), 'approved'),
            'rejected' => $tab(__('বাদ'), 'rejected'),
            'planned' => $tab(__('এখনও আঁকা হয়নি'), 'planned'),
            'all' => Tab::make(__('সব')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return ColoringPage::drawn()->exists() ? 'drawn' : 'approved';
    }

    /** What "draw the next ones" would take, for a category or in the planned order. */
    public static function batch(?string $category): \Illuminate\Support\Collection
    {
        return ColoringPages::nextToDraw(self::BATCH, filled($category) ? $category : null);
    }

    protected function getHeaderActions(): array
    {
        $admin = fn () => ColoringPageResource::isAdmin();
        $cost = fn (int $n) => '$'.number_format($n * ColoringArtist::price(), 2);

        return [
            // Paid work, started by a person, with the cost shown first. The pictures are proposals (D42).
            Action::make('drawNext')->label(__('পরের ২০টি ছবি আঁকান'))->icon('heroicon-o-paint-brush')->color('primary')
                ->visible(fn () => $admin() && ColoringArtist::enabled() && ColoringPage::drawable()->whereNull('queued_at')->exists())
                ->modalHeading(__('পরের ছবিগুলো আঁকাবেন?'))
                ->modalDescription(fn () => __('প্রতিটি ছবির খরচ প্রায় $').number_format(ColoringArtist::price(), 2).__('; ২০টির জন্য প্রায় ').$cost(self::BATCH)
                    .__('। বিভাগ না বাছলে ঠিক করা ক্রমে আঁকা হবে (ভ্যালেন্টাইনস ডে, শীত, পশুপাখি, ডাইনোসর, ইউনিকর্ন…)। মিনিটে দুটি করে আঁকা হয়; আঁকা ছবি এই পাতায় আসে, আপনি অনুমোদন না করা পর্যন্ত সাইটে যায় না।'))
                ->schema([
                    \Filament\Forms\Components\Select::make('category')->label(__('বিভাগ (না বাছলে পরের ক্রম অনুযায়ী)'))
                        ->options(function () {
                            $left = ColoringPage::drawable()->whereNull('queued_at')->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category');
                            $out = [];
                            foreach (ColoringPages::categories() as $slug => $c) {
                                if ($left[$slug] ?? 0) {
                                    $out[$slug] = $c['name'].' ('.Bn::num((string) $left[$slug]).')';
                                }
                            }

                            return $out;
                        })->live()
                        ->helperText(fn ($state) => __('এবার আঁকা হবে: ').Bn::num((string) ($n = self::batch($state)->count())).__('টি ছবি, আনুমানিক খরচ ').$cost($n)),
                ])
                ->modalSubmitActionLabel(__('হ্যাঁ, আঁকান'))
                ->action(function (array $data) use ($cost) {
                    if ($why = ColoringArtist::blocked()) {
                        Notification::make()->title(__('এখন আঁকানো যাচ্ছে না'))->body(\App\Filament\Support\AiOff::say($why))->warning()->send();

                        return;
                    }
                    $rows = self::batch($data['category'] ?? null);
                    $rows->each->queue();
                    \App\Models\AuditLog::record('coloring.draw_batch', null, ['n' => $rows->count(), 'category' => $data['category'] ?? null]);
                    Notification::make()->title(Bn::num((string) $rows->count()).__('টি ছবি আঁকার তালিকায় গেল'))->body(__('আনুমানিক খরচ ').$cost($rows->count()))->success()->send();
                }),
            // The same matching a release does by itself: every planned page has its row, every picture file is published.
            Action::make('loadPlan')->label(__('ছবিগুলো মিলিয়ে নিন'))->icon('heroicon-o-arrow-path')->color('gray')
                ->visible($admin)->requiresConfirmation()
                ->modalDescription(__('ছবির তালিকা আর আমাদের আঁকা ছবির ফাইল মিলিয়ে দেখা হবে: নতুন ছবি প্রকাশ হবে, যে ছবির ফাইল নেই তা সরে যাবে। আপনি যে ছবি "বাদ" দিয়েছেন তা বাদই থাকবে। প্রতি রিলিজে এটা নিজে থেকেই হয়; কোনো খরচ নেই।'))
                ->action(function () {
                    $r = ColoringPages::sync();
                    Notification::make()->title(Bn::num((string) $r['published']).__('টি নতুন ছবি প্রকাশিত হল'))
                        ->body($r['invalid'] ? __('নিয়ম না মানায় বাদ পড়া ফাইল: ').implode(', ', array_keys($r['invalid'])) : null)->success()->send();
                }),
            Action::make('page')->label(__('পাতাটি দেখুন'))->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(ColoringPages::url())->openUrlInNewTab(),
        ];
    }
}
