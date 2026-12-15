<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Marketing;
use App\Models\User;
use App\Support\MarketingPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** D431: the Facebook Page's broadcast channel gets a ready-to-copy message, as the WhatsApp Channel does (D236). */
class FacebookChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_marketing_page_offers_the_channel_message_and_its_button_once_the_link_is_set(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->makePost(['slug' => 'channel-piece', 'title' => 'চ্যানেলের লেখা', 'published_at' => '2026-12-14 08:00:00']);
        $text = MarketingPlan::whatsapp('facebook_channel');
        $this->assertStringContainsString('চ্যানেলের লেখা', $text);
        $this->assertStringContainsString('utm_source=facebook_channel', $text);
        $this->assertStringContainsString('utm_source=whatsapp', MarketingPlan::whatsapp(), 'the WhatsApp message keeps its own label');

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        config(['services.social.facebook_channel' => null]);
        Livewire::test(Marketing::class)->assertSee('আজকের ফেসবুক চ্যানেলের বার্তা')->assertSee('FACEBOOK_CHANNEL_URL');
        config(['services.social.facebook_channel' => 'https://m.me/j/example/']);
        Livewire::test(Marketing::class)->assertSeeHtml('href="https://m.me/j/example/"')->assertDontSee('FACEBOOK_CHANNEL_URL');
    }
}
