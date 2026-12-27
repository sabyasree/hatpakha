<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D523 (owner: "Issue cover need to have the logo, as we get the trademark"; then "which is already published, ignore
 * the covers for logo. keep them as is"): whether an issue's cover carries the Hatpakha logo with its ™. New issues do;
 * every issue readers can already see when this runs keeps its cover exactly as it is, for good (a stored "no", so no later
 * change to how covers are drawn can add the logo to it).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->boolean('cover_logo')->default(true)->after('cover_style');
        });
        $this->keepPublishedCovers();
    }

    /** The covers readers can see today stay without the logo (an issue approved for a later day is not out yet: it gets the logo). */
    public function keepPublishedCovers(): int
    {
        return DB::table('issues')->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->update(['cover_logo' => false]);
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropColumn('cover_logo');
        });
    }
};
