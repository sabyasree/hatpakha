<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D420: লেখকের আড্ডা, the writers-only room: short posts with replies (one level), reports, and three things kept on the writer. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adda_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('adda_posts')->cascadeOnDelete();
            $t->string('topic', 20)->nullable();          // a thread's heading; null on a reply
            $t->text('body');
            $t->string('status', 12)->default('new');     // new (not read yet) · shown · held (waits for the editor) · removed
            $t->string('reason', 200)->nullable();        // why it waits
            $t->unsignedTinyInteger('reports')->default(0);
            $t->timestamp('reply_told_at')->nullable();
            $t->timestamp('last_at')->nullable();          // a thread's newest word, for the order
            $t->timestamps();
            $t->index(['parent_id', 'status']);
            $t->index(['status', 'last_at']);
        });
        Schema::create('adda_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('adda_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['adda_post_id', 'user_id']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('adda_blocked_at')->nullable();
            $t->boolean('adda_mail_off')->default(false);
            $t->timestamp('adda_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['adda_blocked_at', 'adda_mail_off', 'adda_seen_at']));
        Schema::dropIfExists('adda_reports');
        Schema::dropIfExists('adda_posts');
    }
};
