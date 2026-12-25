<?php

namespace App\Models;

use App\Support\BodyFormatter;
use App\Support\HtmlSanitizer;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use SoftDeletes;

    /** True while a change writes its own entry in the piece's history (D210), so the desk-edit entry is not added twice. */
    public static bool $ownHistory = false;

    public const STATUSES = ['draft', 'pending', 'changes', 'confirm', 'scheduled', 'published', 'rejected', 'archived'];

    protected $guarded = ['id'];

    /** The small corrections put into this submission at the last decision, one "ভুল → ঠিক" per line (D160). */
    public function fixesText(): string
    {
        return collect((array) $this->review_fixes)->map(fn ($e) => ($e['original'] ?? '').' → '.($e['replacement'] ?? ''))->implode("\n");
    }

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'content_modified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'noindex' => 'boolean',
            'audit_reasons' => 'array',
            'audit_decided_at' => 'datetime',
            'edited_in_desk_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'desk_opened_at' => 'datetime',   // first time an editor opened the sent piece in the desk
            'originality_confirmed_at' => 'datetime',
            'pending_edits' => 'array',
            'auto_publish_at' => 'datetime', 'auto_stopped' => 'boolean',   // D208
            'review_fixes' => 'array',
            'ai_drafted_at' => 'datetime',
            'glossary' => 'array',
            'audio_ai' => 'boolean',
            'relaunch_answered_at' => 'datetime',
            'relaunch_elsewhere' => 'boolean',
            'relaunch_worth_by_owner' => 'boolean',
            'no_ads' => 'boolean',
            'image_is_ai' => 'boolean',
            'related_ids' => 'array',
            'seo_proposal' => 'array',
            'seo_done_at' => 'datetime',
            'proof' => 'array',
            'proof_at' => 'datetime',
            'plagiarism' => 'array',
            'own_match' => 'array',   // D248
            'plagiarism_at' => 'datetime',
            'topics' => 'array',   // D293: topic pages (App\Support\Topics)
        ];
    }

    /** Only the WordPress import may move an old submission straight to published (D104). */
    public static bool $allowLegacyPublish = false;

    /** An old WordPress submission (before the relaunch) that nobody answered. */
    public function isLegacyPending(): bool
    {
        return $this->getOriginal('status') === 'pending' && $this->submitted_by === null && $this->legacy_wp_id !== null;
    }

    protected static function booted(): void
    {
        // Never break an old URL (CLAUDE.md §2): a published piece moved to the trash answers 410 Gone, not 404;
        // bringing it back removes that. An existing redirect for the same path (e.g. a merge 301) is left alone.
        static::deleted(function (self $post) {
            if ($post->status === 'published' && filled($post->slug)) {
                Redirect::firstOrCreate(['from_path' => '/'.$post->slug.'/'], ['to_path' => null, 'status_code' => 410]);
            }
        });
        // D171 (owner: "I made changes and saved; no change history"): an editor's change to the words in /desk is kept,
        // with the text from just before the first one. Writers' own rounds are kept when they send (SubmissionController).
        static::updated(function (self $post) {
            if (self::$ownHistory || ! $post->wasChanged(['title', 'body_html']) || ! auth()->user()?->hasRole(\App\Enums\Role::Editor)) {
                return;
            }
            $oldTitle = (string) $post->getOriginal('title');
            $oldBody = (string) $post->getOriginal('body_html');
            if (\App\Support\TextDiff::compare($oldBody, (string) $post->body_html, $oldTitle, (string) $post->title)['same']) {
                return;   // tidying only, no word changed
            }
            rescue(function () use ($post, $oldTitle, $oldBody) {
                if (! PostVersion::where('post_id', $post->id)->exists()) {
                    PostVersion::create(['post_id' => $post->id, 'kind' => 'before', 'title' => $oldTitle, 'body_html' => $oldBody,
                        'user_id' => $post->submitted_by, 'created_at' => $post->submitted_at ?? $post->created_at ?? now()]);
                }
                PostVersion::snap($post, 'desk_edit', null, auth()->id());
            }, null, false);
        });
        // Spelling-forgiving search (2026-11-12): keep the folded keys fresh whenever a piece is saved.
        static::saved(function (self $post) {
            // D337: the writer's জীবনপথ and list follow their pieces (a piece going live, its title or issue changing)
            if ($post->wasChanged(['title', 'status', 'published_at', 'issue_id', 'readers_choice']) || $post->wasRecentlyCreated) {
                rescue(fn () => $post->authors()->pluck('authors.id')->each(fn ($id) => \App\Support\WriterHome::forget((int) $id)), null, false);
            }
            if ($post->wasChanged(['title', 'body_html', 'excerpt', 'status']) || $post->wasRecentlyCreated) {
                rescue(fn () => \App\Support\BnSearch::index($post), null, false);
            }
            if ($post->wasChanged('body_html') || $post->wasRecentlyCreated) {   // D248: the fingerprint follows the text
                rescue(fn () => \App\Support\TextPrints::store($post), null, false);
            }
            if ($post->wasChanged('status')) {   // writers' counts follow publishing from anywhere
                rescue(fn () => $post->authors()->get()->each->refreshCount(), null, false);
            }
        });
                static::restored(function (self $post) {
            if (filled($post->slug)) {
                Redirect::where('from_path', '/'.$post->slug.'/')->where('status_code', 410)->whereNull('to_path')->delete();
            }
        });
        static::saving(function (self $post) {
            // D376: a tool page owns its address; a piece may not take it (the route would win and hide the piece)
            if ($post->slug && in_array($post->slug, [...\App\Support\Tools::reservedSlugs(), ...\App\Support\Printables::reservedSlugs(), ...\App\Support\ActivityPacks::reservedSlugs(), ...\App\Support\DotsAndDays::reservedSlugs(), ...\App\Support\KidsLearning::reservedSlugs(), ...\App\Support\KidsPlay::reservedSlugs(), ...\App\Support\TracingSheets::reservedSlugs(), ...\App\Support\ColoringPages::reservedSlugs(), ...\App\Support\ChartMakers::reservedSlugs(), ...\App\Support\KidsHub::reservedSlugs(), ...\App\Support\Genres::reservedSlugs(), \App\Support\Gitanjali::RESERVED, 'aaj', 'poribar', 'english', 'explore', trim(\App\Support\KidsDoor::TERMS, '/'), 'lekhoker-pata', 'author-profile', 'protisruti'], true)) {   // and the Gitanjali pages' /tagore/
                $post->slug .= '-2';
            }
            // SEO audit, 2026-11-30 (D347): "last changed" for Google means the words changed, not any save
            if ($post->exists && $post->isDirty(['title', 'body_html', 'excerpt'])) {
                $post->content_modified_at = now();
            }
            // D293: topics chosen in the desk are the desk's; the archivist never changes them. Saving a piece that was
            // never sorted, with no topic ticked, leaves it for the archivist.
            if ($post->isDirty('topics') && ! $post->isDirty('topics_by')) {
                $was = $post->getOriginal('topics');
                if ($was === null && empty($post->topics)) {
                    $post->topics = null;
                } else {
                    $post->topics_by = 'desk';
                    \App\Support\Topics::forget();
                }
            }
            // D272 (audit): the status follows the date. "Published" for a later date waits as "scheduled" (it showed as
            // live and linked writers to a missing page); "scheduled" whose time has come is "published".
            if ($post->published_at && $post->status === 'published' && $post->published_at->isFuture()) {
                $post->status = 'scheduled';
            } elseif ($post->published_at && $post->status === 'scheduled' && ! $post->published_at->isFuture()) {
                $post->status = 'published';
            }
            // D104 (owner): the old unanswered submissions are never published unless their writer said yes to the apology letter.
            if ($post->exists && $post->isDirty('status') && in_array($post->status, ['published', 'scheduled'], true)
                && $post->isLegacyPending() && $post->relaunch_status !== 'yes' && ! self::$allowLegacyPublish) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => 'এটি পুরনো জমা লেখা। লেখক চিঠির উত্তরে রাজি না হলে প্রকাশ করা যাবে না।',
                ]);
            }
            // Security: body is sanitised on every save, whatever the source (docs/SECURITY.md §4).
            if ($post->isDirty('body_html')) {
                // Then tidy structure only (never words): docs/DECISIONS.md D23.
                $post->body_html = BodyFormatter::format(HtmlSanitizer::clean($post->body_html), $post->format ?: 'prose', $post->title);
                $post->reading_minutes = self::estimateMinutes($post->body_html);
            }
            if ($post->isDirty('slug')) {
                $post->slug = Slug::normalize($post->slug);
            }
        });
        // Never break an old URL (CLAUDE.md §2): renaming a live post leaves a 301 behind.
        static::updated(function (self $post) {
            // D108: publishing the first episode of a proposed serial starts the serial.
            if ($post->wasChanged('status') && in_array($post->status, ['published', 'scheduled'], true) && $post->serial_id && $post->serial?->status === 'proposed') {
                $post->serial->activate();
            }
            if ($post->wasChanged('slug') && $post->getOriginal('status') === 'published' && filled($post->getOriginal('slug'))) {
                $from = '/'.$post->getOriginal('slug').'/';
                $to = '/'.$post->slug.'/';
                Redirect::where('from_path', $to)->delete();
                Redirect::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
                AuditLog::record('post.slug_changed', $post, ['from' => $from, 'to' => $to]);
            }
        });
    }

    public static function estimateMinutes(string $html): int
    {
        $words = count(preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY));

        return max(1, (int) round($words / 180));
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)->withPivot('position')->orderByPivot('position');
    }

    public function aiReviews(): HasMany { return $this->hasMany(AiReview::class)->latest(); }

    /** D171: the piece as sent in and sent back, oldest first. */
    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PostVersion::class)->orderBy('id'); }

    public function latestAiReview(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(AiReview::class)->whereNull('blind_run')->latestOfMany(); }

    public function submittedBy(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function section(): BelongsTo { return $this->belongsTo(Section::class); }

    public function issue(): BelongsTo { return $this->belongsTo(Issue::class); }

    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class); }

    public function moods(): BelongsToMany { return $this->belongsToMany(Mood::class); }

    public function comments(): HasMany { return $this->hasMany(Comment::class); }

    /** Same rule as scopePublished, for one loaded post. */
    /** D270: live, scheduled (approved, waiting for its day) or draft. A scheduled piece is never called a draft. */
    public function publishState(): string
    {
        return $this->isLive() ? 'live' : (in_array($this->status, ['published', 'scheduled'], true) && $this->published_at ? 'scheduled' : 'draft');
    }

    /** "প্রকাশ হবে ২৭ ডিসেম্বর ২০২৬, সকাল ১০:০০" for a scheduled piece (India time). */
    public function goesOutText(): string
    {
        $at = $this->published_at?->copy()->setTimezone('Asia/Kolkata');

        return $at ? 'প্রকাশ হবে '.\App\Support\Bn::date($at).', '.($at->hour < 12 ? 'সকাল' : ($at->hour < 17 ? 'দুপুর' : 'সন্ধ্যা')).' '.\App\Support\Bn::num($at->format('g:i')) : '';
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true) && $this->published_at !== null && $this->published_at->lte(now());
    }

    /** Live for readers: published, or scheduled whose time has come (no cron needed; 3c). */
    /**
     * Pieces that get a publication certificate (owner, 2026-11-12: "no certificate if written by the Hatpakha desk"):
     * a writer's own work. Not what the desk made itself (classics, desk drafts, AI drafts: they carry ai_drafted_at),
     * not the desk byline, not editorials.
     */
    public function scopeCertifiable(Builder $q): Builder
    {
        return $q->whereNull('ai_drafted_at')
            ->whereDoesntHave('section', fn ($s) => $s->where('slug', 'editorial'))
            ->whereHas('authors', fn ($a) => $a->where('is_desk', false));
    }

    public function isCertifiable(): bool
    {
        return static::whereKey($this->id)->certifiable()->exists();
    }

    /**
     * D220: a piece given a future date kept the word "scheduled" after its day had come, so the desk and the writer's
     * account went on calling a piece that was out "selected, date fixed". Its status now becomes "published" when the
     * time comes. Returns how many changed.
     */
    public static function goLive(): int
    {
        return self::where('status', 'scheduled')->whereNotNull('published_at')->where('published_at', '<=', now())->update(['status' => 'published']);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereIn('status', ['published', 'scheduled'])->where('published_at', '<=', now());
    }

    public function isPoem(): bool { return $this->format === 'poem'; }

    /** "কবিতা", "গল্প" or "লেখা", for labels such as "আজকের …" (owner, 2026-11-09). */
    public function kindLabel(): string
    {
        return $this->isPoem() ? 'কবিতা' : (['short-stories' => 'গল্প', 'anugolpo' => 'অণুগল্প'][$this->section?->slug] ?? 'লেখা');
    }

    public function serial(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Serial::class); }

    /** D108: the episode before / after this one (published only). */
    public function episodeSibling(int $step): ?self
    {
        return $this->serial_id ? self::published()->where('serial_id', $this->serial_id)->where('episode_no', $this->episode_no + $step)->first() : null;
    }

    /** "পর্ব ৩: ভাঙা আয়না" from the stored "Serial (পর্ব ৩): ভাঙা আয়না". */
    public function episodeLabel(): string
    {
        $own = \App\Ai\SerialWriter::ownTitle((string) $this->title, (string) $this->serial?->title);

        return 'পর্ব '.\App\Support\Bn::num((string) $this->episode_no).($own !== '' ? ': '.$own : '');
    }

    public function isLastEpisode(): bool
    {
        return $this->serial && ($this->serial->status === 'finished' && $this->episode_no >= (int) $this->serial->episodes()->max('episode_no'));
    }

    /** D101: a piece in ছোটদের হাতপাখা (no comments, no ads, age badge, glossary). */
    public function isKids(): bool { return $this->section?->slug === \App\Models\Section::KIDS; }

    public function ageLabel(): ?string { return \App\Ai\KidsTeacher::AGES[$this->age_band] ?? null; }

    /** Glossary rows that are complete (word plus at least one meaning). */
    public function glossaryRows(): array
    {
        return array_values(array_filter((array) $this->glossary, fn ($g) => is_array($g) && filled($g['word'] ?? null) && (filled($g['bn'] ?? null) || filled($g['en'] ?? null))));
    }

    public function url(): string { return \App\Support\Url::to('/'.Slug::encode($this->slug)); }

    /** Cards show the photo only for large images; otherwise the title itself is the card (title-card). */
    /**
     * Imported poems often have one <p> per LINE, which the poem style spaces like stanzas. When most paragraphs
     * are single lines, the page uses tight spacing (mobile UX review).
     */
    public function poemLinesAreParagraphs(): bool
    {
        $html = (string) $this->body_html;
        $p = substr_count(strtolower($html), '<p');
        $br = preg_match_all('~<br\s*/?>~i', $html);

        return $p >= 4 && $br < $p / 3;
    }

    public function hasCardImage(): bool
    {
        return $this->featured_image_path && ($this->featured_image_width ?? 0) >= 600;   // cards are ~300px wide: sharp at 2x
    }

    /**
     * D348 (SEO crawl): a piece that is only a picture (some 2013 pieces) has nothing a search engine can read; it stays
     * on the site but out of Google until an editor adds its text or a description.
     */
    public function isTextless(): bool
    {
        $words = preg_split('/\s+/u', trim(html_entity_decode(strip_tags((string) $this->body_html), ENT_QUOTES | ENT_HTML5)), -1, PREG_SPLIT_NO_EMPTY);

        return count($words) < 3 && blank($this->excerpt);
    }

    /** D347: when the words last changed, for the sitemap and structured data (not every save of the row). */
    public function contentDate(): ?\Illuminate\Support\Carbon
    {
        $changed = $this->content_modified_at ? \Illuminate\Support\Carbon::parse($this->content_modified_at) : null;

        return $changed && $this->published_at && $changed->gt($this->published_at) ? $changed : ($this->published_at ?? $changed ?? $this->updated_at);
    }

    public function metaTitle(): string
    {
        return self::withoutOldBrand((string) ($this->seo_title ?: $this->title)) ?: $this->title;
    }

    /**
     * D346 (competitor study, 2026-11-30): what a piece's page is called in search results says what it is and whose
     * it is, as the sites that rank do: "ঢেউ — কবিতা, সন্দীপ মিত্র". The writer is left out when the title already
     * names them, for the desk's bylines, and for English pieces (their own title).
     */
    public function searchTitle(): string
    {
        $base = $this->metaTitle();
        if ($this->language === 'en') {
            return $base;
        }
        if ($this->isEpisode() && blank($this->seo_title)) {
            return \App\Support\SerialSeo::episodeTitle($this);   // D436: serial, episode number, its own name, genre
        }
        $kind = $this->kindLabel() !== 'লেখা' ? $this->kindLabel() : ($this->section?->name_bn ?? '');
        $writer = $this->authors->first(fn ($a) => ! $a->is_desk)?->publicName() ?? '';
        // a search title written for the piece (by the editor or the SEO expert) already says what it needs: the writer is
        // not added again (live check: "তিন দেশের গল্প | ড. গৌতম ভট্টাচার্য — গৌতম ভট্টাচার্য্য")
        if ($writer !== '' && (mb_stripos($base, $writer) !== false || filled($this->seo_title))) {
            $writer = '';
        }
        $more = implode(', ', array_filter([$kind !== '' && mb_stripos($base, $kind) === false ? $kind : '', $writer]));

        return $more === '' ? $base : $base.' — '.$more;
    }

    /**
     * D291: ~440 titles kept from the old site end in "| Hatpakha - An online Bengali English magazine" (or one of a dozen
     * spellings), so Google showed the brand twice. The page adds " | হাতপাখা" itself; the old ending is dropped.
     */
    public static function withoutOldBrand(string $title): string
    {
        do {   // "X | HATPAKHA | An online magazine" has two old endings
            $title = trim((string) preg_replace('/\s*[|\-–—]\s*(?:hatpakha[^|]*|an\s+(?:online|bengali)[^|]*magazine[^|]*|an\s+bengali\s*-\s*english\s+online[^|]*|online\s+magazine[^|]*)$/iu', '', $before = $title));
        } while ($title !== $before);

        return $title;
    }

    /** D436: an episode of a serial readers can see (its page is titled and described as one). */
    public function isEpisode(): bool
    {
        return $this->serial_id && $this->episode_no && $this->serial?->isPublic();
    }

    public function metaDescription(): string
    {
        if ($this->isEpisode()) {
            return \App\Support\SerialSeo::episodeDescription($this);   // D436: from the episode itself, never the serial's logline again
        }
        $d = $this->describe();
        // an editor's own description, and the picture-only one, are kept as written; D419: but not an old one of a word
        // or two ("গুজি", "Probashi Bangali": the old site's field often held just the title)
        if (mb_strlen($d) >= 70 || (filled($this->seo_description) && mb_strlen($d) >= 50) || str_ends_with($d, ', হাতপাখা')) {
            return $d;
        }
        // D409 (Bing: "meta descriptions on many of your pages are too short"): a short one also names the piece,
        // its writer and its section, within Google's width.
        $by = $this->authors->reject(fn ($a) => $a->is_desk)->map(fn ($a) => $a->publicName())->filter()->implode(', ');
        $more = trim(implode(' · ', array_filter([str_contains($d, $this->title) ? $by : '“'.$this->title.'”'.($by ? ', '.$by : ''), $this->section?->name_bn, 'হাতপাখা'])));

        return rtrim(mb_substr(\App\Support\Bn::rtrim($d, ' ।.').($d !== '' ? '। ' : '').$more, 0, 155));
    }

    private function describe(): string
    {
        if ($this->seo_description ?: $this->excerpt) {
            // an old description cut in the middle of a letter ends in the "broken letter" mark: never shown
            return trim(str_replace("\u{FFFD}", '', (string) ($this->seo_description ?: $this->excerpt)));
        }
        // Lines of a poem stay apart ("… কাজে / সারাটা দিন …"), never glued together (D88).
        $html = preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h[1-6]|blockquote)>~i'], [' / ', ' '], (string) $this->body_html);
        $text = trim(preg_replace(['/\s+/u', '~(\s*/\s*)+~u'], [' ', ' / '], html_entity_decode(strip_tags($html))), " /\t\n");

        if ($text === '') {
            // A piece that is only a picture (an early scanned page, a painting) still gets a real description.
            $by = $this->authors->reject(fn ($a) => $a->is_desk)->map(fn ($a) => $a->publicName())->filter()->implode(', ');

            return '“'.$this->title.'”'.($by ? ', '.$by : '').' · '.($this->section?->name_bn ?? 'লেখা').', হাতপাখা';
        }

        return mb_strlen($text) > 155 ? \App\Support\Bn::rtrim(mb_substr($text, 0, 154), ' /,।').'…' : $text;
    }

    /** Title for social previews: the piece and its writer, as on the page (D88). */
    public function shareTitle(): string
    {
        $title = $this->metaTitle();
        $by = $this->authors->reject(fn ($a) => $a->is_desk)->map(fn ($a) => $a->publicName())->filter()->implode(', ');

        // A search title that already names the writer ("লেখা | লেখক") is used as it is.
        return $by && ! str_contains($title, '|') && ! str_contains($title, $by) ? $title.' | '.$by : $title;
    }

    /** Share/og image rule (docs/SEO.md §2): a cover at least 600px wide (Facebook's large-preview minimum) is cropped into the share card. */
    public function hasLargeImage(): bool
    {
        return $this->featured_image_path && ($this->featured_image_width ?? 0) >= 600;
    }

    /**
     * D447 (owner's search report, 2026-12-19: the English Vidyasagar piece is shown 44,000 times; the Bengali one should
     * stand beside it): the live piece on the same subject in the other language, named on either of the two in /desk.
     */
    public function twin(): ?self
    {
        $t = $this->twin_post_id ? self::published()->find($this->twin_post_id) : null;
        $t ??= $this->exists ? self::published()->where('twin_post_id', $this->id)->oldest('id')->first() : null;

        return $t && $t->id !== $this->id && $t->language !== $this->language ? $t : null;
    }
}
