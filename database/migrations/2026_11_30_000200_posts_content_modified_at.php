<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D347 (SEO audit): when a piece's words last changed. A bulk job on 29 Nov 2026 touched every piece's updated_at, so the
// sitemap said all 1,351 pieces changed that minute and Google learns to ignore such dates. Unknown history starts
// empty: the date shown is then the publishing date.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->timestamp('content_modified_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('content_modified_at'));
    }
};
