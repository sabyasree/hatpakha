<?php

use App\Models\Post;
use Illuminate\Database\Migrations\Migration;

/**
 * D410 (owner, 2026-12-11: "add the Bengali names to the Durga 108 names page"). The Bengali list is on the page since
 * D293, but Google's title and description were English only, so a reader searching "দুর্গার ১০৮ নাম" or
 * "durga 108 names in bengali" could not see it there. Changed only while they still read as the desk set them.
 */
return new class extends Migration
{
    public const OLD_TITLE = 'Maa Durga 108 Names: Meaning of Each Name';

    public const TITLE = 'Maa Durga 108 Names in Bengali & English, with Meaning';

    public const DESCRIPTION = 'মা দুর্গার ১০৮ নাম বাংলায় (সতী, সাধ্বী, ভবানী, দুর্গা…) আর ইংরেজিতে, প্রতিটি নামের অর্থ সহ। The 108 names of Maa Durga in Bengali and English.';

    public function up(): void
    {
        $post = Post::where('slug', 'maa-durga-108-names')->first();
        if (! $post || ! in_array((string) $post->seo_title, ['', self::OLD_TITLE], true)) {
            return;
        }
        $post->seo_title = self::TITLE;
        if (blank($post->seo_description) || str_starts_with((string) $post->seo_description, 'The 108 names of Maa Durga, each with its English meaning')) {
            $post->seo_description = self::DESCRIPTION;
        }
        $post->save();
    }

    public function down(): void {}
};
