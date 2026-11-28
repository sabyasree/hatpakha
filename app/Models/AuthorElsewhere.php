<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A piece the writer published in another magazine, paper or anthology (লেখকের ঘর, D337). Writer-entered, shown as
 * "লেখকের দেওয়া তথ্য" only after an editor has looked; changing an approved one sends it back to wait.
 */
class AuthorElsewhere extends Model
{
    protected $table = 'author_elsewhere';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function author(): BelongsTo { return $this->belongsTo(Author::class); }

    public function scopeApproved(Builder $query): Builder { return $query->where('status', 'approved'); }

    protected static function booted(): void
    {
        static::saving(function (self $e) {
            if ($e->exists && $e->status === 'approved' && $e->isDirty(['title', 'magazine', 'place', 'year', 'link'])) {
                $e->status = 'pending';
            }
        });
        static::saved(fn (self $e) => \App\Support\WriterHome::forget($e->author_id));
        static::deleted(fn (self $e) => \App\Support\WriterHome::forget($e->author_id));
    }
}
