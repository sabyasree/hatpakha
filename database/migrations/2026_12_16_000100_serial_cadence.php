<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D434 (owner, 2026-12-16: "Desk writing serials change to daily episode. User submitted serials, keep each Saturday").
 * A serial goes out weekly (its day, Saturday) or daily. The desk's own serials that are waiting or running become
 * daily; writers' serials and the detective series "পাকড়াশীর প্রুফ" stay weekly.
 * D437: a ready-written serial loaded from database/serials/{key} is known by that key, and an episode keeps the
 * scene its picture is painted from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('serials', function (Blueprint $t) {
            $t->string('cadence', 10)->default('weekly');
            $t->string('shelf_key', 40)->nullable()->unique();
        });
        Schema::table('posts', function (Blueprint $t) {
            $t->text('image_prompt')->nullable();
        });
        DB::table('serials')->whereNull('user_id')->where(fn ($q) => $q->whereNull('writer')->orWhere('writer', '!=', 'serial_detective'))
            ->whereIn('status', ['proposed', 'active', 'paused'])->update(['cadence' => 'daily']);
    }

    public function down(): void
    {
        Schema::table('serials', function (Blueprint $t) {
            $t->dropUnique(['shelf_key']);
            $t->dropColumn(['cadence', 'shelf_key']);
        });
        Schema::table('posts', function (Blueprint $t) {
            $t->dropColumn('image_prompt');
        });
    }
};
