<?php

use App\Console\Commands\ImportWordPress;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D374: the writer's share kit. Visits through a writer's counted link (/l/{post}/{w|f|i|l}/) are kept as daily
 * totals per piece and place, nothing about the visitor. The privacy page says so (skipped when edited in /desk).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->char('via', 1);
            $t->date('day');
            $t->unsignedInteger('visits')->default(0);
            $t->unique(['post_id', 'via', 'day']);
        });

        $page = Page::where('slug', 'privacy-policy')->first();
        $revised = ImportWordPress::revisedPage('privacy-policy');
        if ($page && $revised && ! $page->edited_in_desk_at) {
            $page->update(['body_html' => $revised['body']]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('share_visits');
    }
};
