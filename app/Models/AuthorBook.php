<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A printed book the writer told us about (লেখকের ঘর, D337). Entered by the writer, shown only after an editor has
 * looked (light check: the details look real and the links open). Changing an approved book sends it back to wait.
 */
class AuthorBook extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['links' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function author(): BelongsTo { return $this->belongsTo(Author::class); }

    public function scopeApproved(Builder $query): Builder { return $query->where('status', 'approved'); }

    protected static function booted(): void
    {
        static::saving(function (self $b) {
            if ($b->exists && $b->status === 'approved' && $b->isDirty(['title', 'kind', 'publisher', 'place', 'year', 'isbn', 'cover_path', 'links'])) {
                $b->status = 'pending';
            }
        });
        static::saved(fn (self $b) => \App\Support\WriterHome::forget($b->author_id));
        static::deleted(fn (self $b) => \App\Support\WriterHome::forget($b->author_id));
    }
}
