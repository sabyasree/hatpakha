<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part D of the redesign (writers and readers feel at home and come back):
 *  - post_thanks: a reader's one-tap thanks to the writer of a piece (one of a fixed set; no free text).
 *  - come_back_notes: every note the "come back" jobs sent or decided not to send, so nothing goes twice.
 *  - serial_mail_follows: a guest follows a serial by e-mail (confirmed by a link before anything is sent).
 *  - visit_days and users.seen_at / seen_before_at: the days a signed-in reader came, for "since your last visit"
 *    and for the desk's count of readers who return. A day and a time, nothing about what was opened.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_thanks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->char('device', 64)->nullable();   // a guest: a one-way hash of the random id their phone keeps
            $t->char('net', 64)->nullable();      // a guest: a one-way hash of the network and the day (a cap, not a person)
            $t->string('kind', 16);
            $t->timestamp('created_at')->nullable();
            $t->unique(['post_id', 'user_id']);
            $t->unique(['post_id', 'device']);
            $t->index(['post_id', 'net']);
        });
        Schema::create('come_back_notes', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 24);
            $t->unsignedBigInteger('user_id')->default(0);
            $t->string('ref', 64);
            $t->json('meta')->nullable();
            $t->timestamp('sent_at')->nullable();   // null: recorded only (a mark passed before the switch was on)
            $t->timestamp('created_at')->nullable();
            $t->unique(['kind', 'user_id', 'ref']);
            $t->index(['user_id', 'kind', 'created_at']);
        });
        Schema::create('serial_mail_follows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('serial_id')->constrained()->cascadeOnDelete();
            $t->string('email', 190);
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamps();
            $t->unique(['serial_id', 'email']);
        });
        Schema::create('visit_days', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->primary(['user_id', 'day']);
            $t->index('day');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('seen_at')->nullable();
            $t->timestamp('seen_before_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['seen_at', 'seen_before_at']));
        Schema::dropIfExists('visit_days');
        Schema::dropIfExists('serial_mail_follows');
        Schema::dropIfExists('come_back_notes');
        Schema::dropIfExists('post_thanks');
    }
};
