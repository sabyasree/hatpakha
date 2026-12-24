<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * D476: a monthly supporter (a Razorpay subscription); the name is shown only if they ticked it. D477: kind "adfree" is the
 * monthly ad-free subscription of an account; a supporter at ₹29 or more also reads without ads while the support runs.
 */
class Supporter extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    public const STATUS = ['created' => 'শুরু হয়নি', 'active' => 'চলছে', 'halted' => 'টাকা কাটা যাচ্ছে না', 'cancelled' => 'বন্ধ'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['show_name' => 'boolean', 'amount_paise' => 'integer', 'started_at' => 'datetime', 'last_charged_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }
}
