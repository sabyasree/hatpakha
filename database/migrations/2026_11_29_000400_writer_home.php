<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * লেখকের ঘর (D337): the writer's own page.
 *  - authors: the line the writer chose from their own published piece (checked word for word on save), the look
 *    (day / night), the Bengali calendar for dates (bd / wb / none) and the drawn link-preview picture.
 *  - author_books and author_elsewhere: entered by the writer, shown only after an editor has looked (light check).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authors', function (Blueprint $t) {
            $t->string('home_line', 300)->nullable();
            $t->foreignId('home_line_post_id')->nullable()->constrained('posts')->nullOnDelete();
            $t->string('home_look', 8)->nullable();        // day | night (null = day)
            $t->string('bangla_date', 4)->nullable();      // bd | wb | null (not shown)
            $t->string('home_og_path', 200)->nullable();   // the link preview, drawn by the studio job
            $t->string('home_og_for', 64)->nullable();     // what it was drawn for (a hash), so a change asks again
        });
        Schema::create('author_books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('author_id')->constrained()->cascadeOnDelete();
            $t->string('title', 150);
            $t->string('kind', 40)->nullable();            // কবিতা, গল্প… as the writer says
            $t->string('publisher', 120)->nullable();
            $t->string('place', 60)->nullable();
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('isbn', 17)->nullable();
            $t->string('cover_path', 200)->nullable();
            $t->json('links')->nullable();                 // [{label, url}], at most four
            $t->string('status', 12)->default('pending');  // pending | approved | rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['author_id', 'status']);
        });
        Schema::create('author_elsewhere', function (Blueprint $t) {
            $t->id();
            $t->foreignId('author_id')->constrained()->cascadeOnDelete();
            $t->string('title', 150);
            $t->string('magazine', 120);
            $t->string('place', 60)->nullable();
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('link', 200)->nullable();
            $t->string('status', 12)->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['author_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_elsewhere');
        Schema::dropIfExists('author_books');
        Schema::table('authors', function (Blueprint $t) {
            $t->dropConstrainedForeignId('home_line_post_id');
            $t->dropColumn(['home_line', 'home_look', 'bangla_date', 'home_og_path', 'home_og_for']);
        });
    }
};
