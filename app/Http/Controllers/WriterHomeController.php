<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\AuthorBook;
use App\Models\AuthorElsewhere;
use App\Models\Post;
use App\Support\ProfileImage;
use App\Support\Url;
use App\Support\WriterHome;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * লেখকের ঘর (D337), the writer's side: choosing their own line (word for word from their own published piece), the
 * look, the Bengali calendar for dates, and their books and pieces published elsewhere (shown once an editor has
 * looked). Everything a writer types is plain text; links are https only and never ours.
 */
class WriterHomeController extends Controller
{
    public const MAX_BOOKS = 30;

    public const MAX_ELSEWHERE = 50;

    /** At most this many waiting for the editor at once, per writer. */
    public const MAX_WAITING = 5;

    private function author(Request $request): Author
    {
        $author = Author::where('user_id', $request->user()->id)->where('is_desk', false)->first();
        abort_unless($author, 403);

        return $author;
    }

    private function ownPiece(Author $author, int $id): ?Post
    {
        return Post::published()->whereKey($id)->whereHas('authors', fn ($q) => $q->whereKey($author->id))->first();
    }

    /** The lines of one of the writer's own published pieces, to tap one (JSON; ?q= narrows them). */
    public function lines(Request $request, int $post)
    {
        $piece = $this->ownPiece($this->author($request), $post);
        abort_unless($piece, 404);

        return response()->json(['lines' => WriterHome::lines($piece, mb_substr((string) $request->query('q', ''), 0, 60))]);
    }

    public function update(Request $request)
    {
        $author = $this->author($request);
        $data = $request->validate([
            'home_line_post_id' => ['nullable', 'integer'],
            'home_line' => ['nullable', 'string', 'max:'.WriterHome::LINE_MAX],
            'home_line_own' => ['nullable', 'string', 'max:'.WriterHome::LINE_MAX],
            'home_look' => ['nullable', Rule::in(array_keys(WriterHome::LOOKS))],
            'bangla_date' => ['nullable', Rule::in(['bd', 'wb', 'none'])],
            'clear_line' => ['nullable', 'boolean'],
        ], ['home_line.max' => __('লাইনটা একটু ছোট হোক (২০০ অক্ষরের মধ্যে)।'), 'home_line_own.max' => __('লাইনটা একটু ছোট হোক (২০০ অক্ষরের মধ্যে)।')]);

        // the line and the look are saved from separate steps of the page: change only what this form sent
        $changes = [];
        if ($request->has('home_look')) {
            $changes['home_look'] = $data['home_look'] === 'night' ? 'night' : null;
        }
        if ($request->has('bangla_date')) {
            $changes['bangla_date'] = in_array($data['bangla_date'], ['bd', 'wb'], true) ? $data['bangla_date'] : null;
        }
        // a line tapped from the list, or typed in ("__own"); "__none" takes the line away
        $line = ($data['home_line'] ?? null) === '__own' ? ($data['home_line_own'] ?? null) : ($data['home_line'] ?? null);
        if ($request->boolean('clear_line') || $line === '__none') {
            $changes += ['home_line' => null, 'home_line_post_id' => null];
        } elseif (filled($line)) {
            $data['home_line'] = $line;
            $piece = $this->ownPiece($author, (int) ($data['home_line_post_id'] ?? 0));
            if (! $piece) {
                throw ValidationException::withMessages(['home_line' => __('আগে নিজের একটা প্রকাশিত লেখা বাছুন।')]);
            }
            if (! WriterHome::lineFits($piece, (string) $data['home_line'])) {
                throw ValidationException::withMessages(['home_line' => __('লাইনটা “:title” লেখায় হুবহু পাওয়া গেল না। লেখা থেকে লাইনটা বেছে নিন।', ['title' => $piece->title])]);
            }
            $changes += ['home_line' => WriterHome::norm(strip_tags((string) $data['home_line'])), 'home_line_post_id' => $piece->id];
        }
        $author->forceFill($changes)->save();

        return redirect(Url::to('/account/profile').($request->has('home_look') ? '#ghor-look' : '#ghor-line'))->with('status', __('সেভ হয়েছে। আপনার ঘরে গিয়ে দেখুন; সবার কাছে পৌঁছতে কয়েক মিনিট লাগতে পারে।'));
    }

    /** Add or change a book. */
    public function book(Request $request, ?AuthorBook $book = null)
    {
        $author = $this->author($request);
        abort_if($book && $book->author_id !== $author->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'kind' => ['nullable', 'string', 'max:40'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'place' => ['nullable', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'isbn' => ['nullable', 'string', 'max:17'],
            'links' => ['nullable', 'array', 'max:4'],
            'links.*.label' => ['nullable', 'string', 'max:40'],
            'links.*.url' => ['nullable', 'string', 'max:200'],
            'cover' => ['nullable', 'file', 'max:8192', 'mimetypes:image/jpeg,image/png,image/webp'],
        ], [
            'title.required' => __('বইয়ের নাম লিখুন।'),
            'year.min' => __('সালটা ঠিক লিখুন (যেমন ২০২৪ বা 2024)।'), 'year.max' => __('সালটা ঠিক লিখুন (যেমন ২০২৪ বা 2024)।'),
            'cover.max' => __('ছবিটি খুব বড়। ফোনের অন্য একটা ছবি দিন।'), 'cover.mimetypes' => __('এই ফাইলটি ছবি নয়। ফোনের গ্যালারি থেকে একটা ছবি বেছে নিন।'),
        ]);
        if (! WriterHome::okIsbn($data['isbn'] ?? null)) {
            throw ValidationException::withMessages(['isbn' => __('ISBN নম্বরটা মিলছে না। বইয়ের পেছনের নম্বরটা আবার দেখে লিখুন, বা ফাঁকা রাখুন।')]);
        }
        $links = [];
        foreach ((array) ($data['links'] ?? []) as $l) {
            $url = trim((string) ($l['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            if (! WriterHome::okLink($url)) {
                throw ValidationException::withMessages(['links' => __('লিংক https:// দিয়ে শুরু হবে, আর পুরো ঠিকানাটা দিন (ছোট-করা লিংক নয়)।')]);
            }
            $links[] = ['label' => trim(strip_tags((string) ($l['label'] ?? ''))) ?: (string) parse_url($url, PHP_URL_HOST), 'url' => $url];
        }
        if (! $book) {
            abort_if($author->books()->count() >= self::MAX_BOOKS, 422, __('বইয়ের তালিকা ভরে গেছে।'));
            $this->roomToWait($author);
        }
        $book ??= new AuthorBook(['author_id' => $author->id]);
        $book->fill([
            'title' => trim(strip_tags($data['title'])), 'kind' => trim(strip_tags((string) ($data['kind'] ?? ''))) ?: null,
            'publisher' => trim(strip_tags((string) ($data['publisher'] ?? ''))) ?: null, 'place' => trim(strip_tags((string) ($data['place'] ?? ''))) ?: null,
            'year' => $data['year'] ?? null, 'isbn' => filled($data['isbn'] ?? null) ? strtoupper((string) preg_replace('/[\s-]/', '', $data['isbn'])) : null,
            'links' => $links ?: null,
        ]);
        if ($request->hasFile('cover')) {
            $new = ProfileImage::store($request->file('cover'), 'book');
            ProfileImage::remove($book->cover_path);
            $book->cover_path = $new;
        }
        $book->save();

        return redirect(Url::to('/account/profile').'#boi')->with('status', __('বইটি রাখা হল। সম্পাদক লিংক মিলিয়ে দেখলেই আপনার ঘরে দেখাবে।'));
    }

    public function deleteBook(Request $request, AuthorBook $book)
    {
        abort_if($book->author_id !== $this->author($request)->id, 404);
        ProfileImage::remove($book->cover_path);
        $book->delete();

        return redirect(Url::to('/account/profile').'#boi')->with('status', __('বইটি সরানো হল।'));
    }

    /** Add or change a piece published elsewhere. */
    public function elsewhere(Request $request, ?AuthorElsewhere $item = null)
    {
        $author = $this->author($request);
        abort_if($item && $item->author_id !== $author->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'magazine' => ['required', 'string', 'max:120'],
            'place' => ['nullable', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'link' => ['nullable', 'string', 'max:200'],
        ], ['title.required' => __('লেখার নাম লিখুন।'), 'magazine.required' => __('কোন পত্রিকা, কাগজ বা সংকলনে বেরিয়েছিল, লিখুন।'),
            'year.min' => __('সালটা ঠিক লিখুন (যেমন ২০২৪ বা 2024)।'), 'year.max' => __('সালটা ঠিক লিখুন (যেমন ২০২৪ বা 2024)।')]);
        if (! WriterHome::okLink($data['link'] ?? null)) {
            throw ValidationException::withMessages(['link' => __('লিংক https:// দিয়ে শুরু হবে, আর পুরো ঠিকানাটা দিন (ছোট-করা লিংক নয়)।')]);
        }
        if (! $item) {
            abort_if($author->elsewhere()->count() >= self::MAX_ELSEWHERE, 422, __('তালিকা ভরে গেছে।'));
            $this->roomToWait($author);
        }
        $item ??= new AuthorElsewhere(['author_id' => $author->id]);
        $item->fill([
            'title' => trim(strip_tags($data['title'])), 'magazine' => trim(strip_tags($data['magazine'])),
            'place' => trim(strip_tags((string) ($data['place'] ?? ''))) ?: null, 'year' => $data['year'] ?? null,
            'link' => filled($data['link'] ?? null) ? trim($data['link']) : null,
        ])->save();

        return redirect(Url::to('/account/profile').'#onyotro')->with('status', __('রাখা হল। সম্পাদক লিংক মিলিয়ে দেখলেই আপনার ঘরে দেখাবে।'));
    }

    public function deleteElsewhere(Request $request, AuthorElsewhere $item)
    {
        abort_if($item->author_id !== $this->author($request)->id, 404);
        $item->delete();

        return redirect(Url::to('/account/profile').'#onyotro')->with('status', __('সরানো হল।'));
    }

    private function roomToWait(Author $author): void
    {
        $waiting = $author->books()->where('status', 'pending')->count() + $author->elsewhere()->where('status', 'pending')->count();
        if ($waiting >= self::MAX_WAITING) {
            throw ValidationException::withMessages(['title' => __('আগের কয়েকটা এখনও দেখা বাকি। সেগুলো দেখা হলে আবার যোগ করুন।')]);
        }
    }
}
