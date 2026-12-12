<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D116: the Facebook page is linked from the site (footer, Organization sameAs); Meta's domain check tag on request. */
class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_links_the_facebook_page_in_the_footer_and_structured_data(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="https://www.facebook.com/Hatpakhaonline"', $html);
        $this->assertStringContainsString('"sameAs":["https://www.wikidata.org/wiki/Q142281102","https://www.facebook.com/Hatpakhaonline","https://www.instagram.com/hatpakha/","https://www.linkedin.com/company/hatpakha/","https://x.com/Hatpakha","https://t.me/hatpakhaonline","https://in.pinterest.com/hatpakha/","https://www.youtube.com/@Hatpakha","https://whatsapp.com/channel/0029VbA3b0DICVfp4sWcgb1F"]', $html);
        $this->assertStringContainsString('href="https://www.instagram.com/hatpakha/"', $html);
        $this->assertStringContainsString('href="https://www.linkedin.com/company/hatpakha/"', $html);
        // D357: the X profile, and @Hatpakha credited on cards shared on X
        $this->assertStringContainsString('href="https://x.com/Hatpakha"', $html);
        $this->assertStringContainsString('href="https://t.me/hatpakhaonline"', $html);   // D391
        $this->assertStringContainsString('href="https://in.pinterest.com/hatpakha/"', $html);   // D394
        $this->assertStringNotContainsString('p:domain_verify', $html);
        $this->assertStringContainsString('<meta name="twitter:site" content="@Hatpakha">', $html);
        $this->assertStringNotContainsString('facebook-domain-verification', $html);
    }

    public function test_domain_verification_tag_only_for_a_valid_code(): void
    {
        config(['services.social.pinterest_domain_verify' => '0123456789abcdef0123456789abcdef']);   // D394: claiming the site on Pinterest
        $this->get('/')->assertSee('<meta name="p:domain_verify" content="0123456789abcdef0123456789abcdef">', false);
        config(['services.social.pinterest_domain_verify' => '"><script>x</script>']);
        $this->get('/')->assertDontSee('p:domain_verify', false);

        config(['services.social.facebook_domain_verification' => 'abc123def456ghi789']);
        $this->get('/')->assertSee('<meta name="facebook-domain-verification" content="abc123def456ghi789">', false);

        config(['services.social.facebook_domain_verification' => '"><script>x</script>']);
        $this->get('/')->assertDontSee('facebook-domain-verification', false);

        $this->get('/')->assertDontSee('fb:app_id', false);
        config(['services.social.facebook_app_id' => '1234567890123']);
        $this->get('/')->assertSee('<meta property="fb:app_id" content="1234567890123">', false);
        config(['services.social.facebook_app_id' => '12"><script>']);
        $this->get('/')->assertDontSee('fb:app_id', false);
    }
}
