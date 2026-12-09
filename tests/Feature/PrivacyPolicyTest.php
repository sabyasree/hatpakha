<?php

namespace Tests\Feature;

use App\Console\Commands\ImportWordPress;
use Tests\TestCase;

/** The privacy copy must describe what the site really does (D52, D54). */
class PrivacyPolicyTest extends TestCase
{
    public function test_privacy_copy_covers_counter_ai_and_chat(): void
    {
        $body = ImportWordPress::revisedPage('privacy-policy')['body'];
        foreach (['পাঠ-পরিসংখ্যান', 'কুকি লাগে না', 'সহায়ক চ্যাটে', 'শংসাপত্র', 'নিশ্চিত করার লিংক', 'লেখকদের চিঠি', 'তথ্য কতদিন রাখা হয়',
            'অভিযোগ আধিকারিক', 'Data Protection Board', 'Brevo'] as $must) {
            $this->assertStringContainsString($must, $body);
        }
        // D400 (owner, 2026-12-09) replaces D63's "no vendor names": the services that read the text are named.
        foreach (['Anthropic', 'OpenAI'] as $named) {
            $this->assertStringContainsString($named, $body);
        }
        // Lines the owner took out of the draft: no promise about consent in Europe, no model-training claim, no
        // promised complaint times beyond the law's, and not the word হালনাগাদ.
        foreach (['সুইজারল্যান্ড', 'শেখায় না', '৭ দিনের মধ্যে', 'হালনাগাদ'] as $never) {
            $this->assertStringNotContainsString($never, $body);
        }
    }
}
