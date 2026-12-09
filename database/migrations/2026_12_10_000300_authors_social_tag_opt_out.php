<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D401: a writer who does not want to be tagged in Hatpakha's social posts says so here (tagging is on by default). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authors', fn (Blueprint $table) => $table->boolean('social_tag_opt_out')->default(false));
    }

    public function down(): void
    {
        Schema::table('authors', fn (Blueprint $table) => $table->dropColumn('social_tag_opt_out'));
    }
};
