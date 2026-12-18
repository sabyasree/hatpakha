<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D447: a piece may name the same subject's piece in the other language (English ↔ Bengali); each page then links to the other. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->unsignedBigInteger('twin_post_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->dropIndex(['twin_post_id']);
            $t->dropColumn('twin_post_id');
        });
    }
};
