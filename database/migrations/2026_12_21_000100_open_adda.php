<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D453: হাতপাখা আড্ডা, the public room at /adda/. The writers' room (D420) keeps its posts under room "lekhok"; the open
 * room is "khola". The desk's own posts have no user and say what kind they are; a post can point at a piece or at a
 * week of পাঠকের কলম. "ভালো লাগল" for a post or a picked kolom entry, once a person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adda_posts', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->nullable()->change();
        });
        Schema::table('adda_posts', function (Blueprint $t) {
            $t->string('room', 10)->default('lekhok');
            $t->string('desk', 12)->nullable();               // morning · answer · welcome · kolom · hour: a post by the desk itself
            $t->foreignId('post_id')->nullable()->constrained()->nullOnDelete();              // the piece a desk post is about
            $t->foreignId('reader_prompt_id')->nullable()->constrained()->nullOnDelete();     // the kolom week a talk is about
            $t->unsignedInteger('likes')->default(0);
            $t->timestamp('pinned_until')->nullable();
            $t->index(['room', 'status', 'last_at']);
        });
        Schema::create('adda_likes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('adda_post_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('reader_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'adda_post_id']);
            $t->unique(['user_id', 'reader_entry_id']);
        });
        Schema::table('reader_entries', function (Blueprint $t) {
            $t->unsignedInteger('likes')->default(0);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('adda_agreed_at')->nullable();      // said "18 or older, and I keep the rules" once
        });
        // পাঠকের কলম now closes on Friday 9pm and is published on Saturday morning: the week that is open says so.
        foreach (\Illuminate\Support\Facades\DB::table('reader_prompts')->where('status', 'open')->whereNotNull('closes_at')->get() as $p) {
            $at = \Illuminate\Support\Carbon::parse($p->closes_at, 'UTC')->setTimezone('Asia/Kolkata');
            if ($at->isSaturday() && $at->isFuture()) {
                \Illuminate\Support\Facades\DB::table('reader_prompts')->where('id', $p->id)->update(['closes_at' => $at->subDay()->setTime(21, 0)->utc()->toDateTimeString()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('adda_agreed_at'));
        Schema::table('reader_entries', fn (Blueprint $t) => $t->dropColumn('likes'));
        Schema::dropIfExists('adda_likes');
        Schema::table('adda_posts', function (Blueprint $t) {
            $t->dropIndex(['room', 'status', 'last_at']);
            $t->dropConstrainedForeignId('post_id');
            $t->dropConstrainedForeignId('reader_prompt_id');
            $t->dropColumn(['room', 'desk', 'likes', 'pinned_until']);
        });
    }
};
