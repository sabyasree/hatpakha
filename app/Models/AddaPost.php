<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** D420: a post in লেখকের আড্ডা (the writers-only room), or a reply under one. Plain text only. */
class AddaPost extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reply_told_at' => 'datetime', 'last_at' => 'datetime', 'pinned_until' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** D453: the piece a desk post is about, and the week of পাঠকের কলম a talk is about. */
    public function piece(): BelongsTo { return $this->belongsTo(Post::class, 'post_id'); }

    public function prompt(): BelongsTo { return $this->belongsTo(ReaderPrompt::class, 'reader_prompt_id'); }

    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }

    public function replies(): HasMany { return $this->hasMany(self::class, 'parent_id'); }

    /** The thread this belongs to (itself, when it starts one). */
    public function thread(): self { return $this->parent_id ? $this->parent : $this; }

    public function url(): string
    {
        return \App\Support\Url::to('/adda/'.($this->parent_id ?: $this->id)).($this->parent_id ? '#kotha-'.$this->id : '');
    }
}
