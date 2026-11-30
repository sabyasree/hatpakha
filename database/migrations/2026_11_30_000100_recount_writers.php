<?php

use App\Models\Author;
use Illuminate\Database\Migrations\Migration;

// D344: writers whose pieces were scheduled and went live by themselves kept a count of 0 (or too few). Count every
// writer once again; from now on routes/console.php keeps them right every ten minutes.
return new class extends Migration
{
    public function up(): void
    {
        Author::query()->select(['id', 'published_count'])->chunkById(200, fn ($authors) => $authors->each->refreshCount());
    }

    public function down(): void
    {
        // nothing to undo: the counts are only made right
    }
};
