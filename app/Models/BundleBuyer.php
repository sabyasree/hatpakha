<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** D475: the key of a buyer's own page of printable bundles. One per address; never the marketing list. */
class BundleBuyer extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }
}
