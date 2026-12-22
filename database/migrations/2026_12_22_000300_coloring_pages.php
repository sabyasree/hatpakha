<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Illustrated coloring pages (/coloring-pages/, App\Support\ColoringPages): one row per picture. A row starts as
 * "planned" (resources/coloring/plan.php). Our own line art (an SVG file in resources/coloring/art, checked before it is
 * committed) is published when the plan is loaded; a picture drawn by the image model (switched off by default) is
 * public only once a person in /desk has approved it (D42). Addresses and titles are plain English (ASCII), so no special collation is needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coloring_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('title', 160);
            $t->string('category', 60)->index();
            $t->string('subject', 400);                 // what to draw, in one line
            $t->string('age_band', 8);                  // 2-4, 4-6, 6-8, 8-10
            $t->string('status', 12)->default('planned')->index();   // planned, drawn, approved, rejected
            $t->string('source', 8)->nullable();        // art = our own SVG line art (resources/coloring/art); ai = drawn by the image model
            $t->string('image_path', 200)->nullable();  // the picture under public/: media/coloring/x.svg (art) or x.png (ai)
            $t->string('version', 12)->nullable();      // changes when the picture changes, for the address (?v=)
            $t->unsignedSmallInteger('width')->nullable();
            $t->unsignedSmallInteger('height')->nullable();
            $t->decimal('cost_usd', 8, 4)->default(0);  // what this row's drawings have cost so far
            $t->unsignedTinyInteger('attempts')->default(0);   // paid or failed tries
            $t->string('note', 200)->nullable();        // why the check turned it down, or why a try failed
            $t->timestamp('queued_at')->nullable();     // asked for from /desk; the scheduler draws it
            $t->timestamp('drawn_at')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coloring_pages');
    }
};
