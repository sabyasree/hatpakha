<?php

namespace App\Filament\Pages;

use App\Ai\Claude;
use App\Ai\WhyNote;
use App\Enums\Role;
use App\Models\Post;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * D442: the editor's note under a piece ("why this piece"). The desk drafts a line or two for the newest writers'
 * pieces; here the owner reads each one, changes it into their own words, and approves or drops it. Only an
 * approved note is shown to readers (D42). The owner's approved notes teach the next drafts their voice.
 */
class EditorNotes extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;

    protected string $view = 'filament.pages.editor-notes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'সম্পাদকের টীকা';

    protected static ?string $title = 'সম্পাদকের টীকা';

    protected static ?string $slug = 'editor-notes';

    protected static string|\UnitEnum|null $navigationGroup = 'সংখ্যা ও প্রকাশ';   // D512

    protected static ?int $navigationSort = 8;

    /** @var array<int, string> the words in each box, by piece */
    public array $text = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Role::Admin) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => Post::published()->where('why_draft', '!=', '')->whereNull('why_note')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public function mount(): void
    {
        foreach ($this->waiting() as $p) {
            $this->text[$p->id] = (string) $p->why_draft;
        }
    }

    /** @return \Illuminate\Support\Collection<int, Post> */
    public function waiting()
    {
        return Post::published()->with(['authors', 'section'])->where('why_draft', '!=', '')->whereNull('why_note')->latest('published_at')->limit(30)->get();
    }

    public function getViewData(): array
    {
        return [
            'waiting' => $this->waiting(),
            'done' => Post::published()->with('authors')->whereNotNull('why_note')->latest('why_note_at')->limit(15)->get(),
            'blocked' => Claude::blocked(),
            'worn' => $this->wornCount(),
        ];
    }

    public function approve(int $id): void
    {
        $post = Post::published()->findOrFail($id);
        $words = trim((string) ($this->text[$id] ?? ''));
        if ($words === '') {
            Notification::make()->title(__('টীকা ফাঁকা: কিছু লিখুন, বা "বাদ দিন" টিপুন'))->warning()->send();

            return;
        }
        WhyNote::approve($post, $words);
        unset($this->text[$id]);
        Notification::make()->title(__('টীকাটি লেখার নিচে দেখানো হবে'))->success()->send();
    }

    /** Not this piece: the draft is thrown away and no new one is made for it. */
    public function skip(int $id): void
    {
        Post::published()->findOrFail($id)->forceFill(['why_draft' => ''])->saveQuietly();
        unset($this->text[$id]);
    }

    /** One note written again, the owner's click: a waiting draft is replaced; a shown note comes down and its new draft waits above. */
    public function redo(int $id): void
    {
        $post = Post::published()->findOrFail($id);
        $new = WhyNote::again($post);
        if ($new === null) {
            Notification::make()->title(__('নতুন টীকা এল না: এআই বন্ধ আছে, বা লেখাটি টীকার উপযুক্ত নয়। আগেরটি যেমন ছিল তেমনই আছে।'))->warning()->send();

            return;
        }
        $this->text[$id] = $new;
        Notification::make()->title(__('টীকাটি নতুন করে লেখা হল; উপরের অপেক্ষার তালিকায় দেখে নিন'))->success()->send();
    }

    public function remove(int $id): void
    {
        WhyNote::approve(Post::published()->findOrFail($id), null);
        Notification::make()->title(__('টীকাটি সরানো হল'))->success()->send();
    }

    /** D466: the notes that all say the same thing ("…পড়ে থেমে গেলাম") are taken down and drafted again, another way. */
    public function redoWorn(): void
    {
        $n = WhyNote::redoWorn();
        $this->mount();
        Notification::make()->title($n ? \App\Support\Bn::num((string) $n).' '.__('টি টীকা নতুন করে লেখা হল, নিচে দেখে নিন') : __('নতুন করে লেখার মতো টীকা নেই, বা এআই বন্ধ আছে'))->success()->send();
    }

    public function wornCount(): int
    {
        return Post::published()->where(fn ($query) => $query->whereNotNull('why_note')->orWhere(fn ($query) => $query->whereNotNull('why_draft')->where('why_draft', '!=', '')))
            ->limit(200)->get(['id', 'why_note', 'why_draft'])->filter(fn (Post $p) => WhyNote::worn((string) ($p->why_note ?: $p->why_draft)))->count();
    }

    /** More drafts now (the morning job makes a few each day by itself). */
    public function more(): void
    {
        $n = WhyNote::daily(4);
        $this->mount();
        Notification::make()->title($n ? \App\Support\Bn::num((string) $n).' '.__('টি নতুন খসড়া এল') : __('নতুন খসড়া এল না: নতুন লেখা নেই, বা এআই বন্ধ আছে'))->send();
    }
}
