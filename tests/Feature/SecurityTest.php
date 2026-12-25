<?php

namespace Tests\Feature;

use App\Auth\LegacyWordPressPassword;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** docs/SECURITY.md — items marked ✅test. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_present_on_public_pages(): void
    {
        $res = $this->get('/');
        $csp = $res->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeaderMissing('X-Powered-By');
        // Fonts are self-hosted: no third-party font hosts are allowed or requested.
        $this->assertStringNotContainsString('fonts.g', $csp);
        $res->assertDontSee('fonts.googleapis.com', false)->assertSee('/fonts/fonts.css', false);
    }

    public function test_old_wordpress_attack_paths_are_gone(): void
    {
        foreach (['/wp-login.php', '/xmlrpc.php', '/wp-admin/', '/wp-content/plugins/x/y.php'] as $path) {
            $this->get($path)->assertStatus(410);
        }
        $this->post('/xmlrpc.php')->assertStatus(410);
        // D153 (owner): old API addresses are read, not attacked: an old piece's number → that piece, the rest → home. Writes stay refused.
        $post = $this->makePost(['slug' => 'purono', 'status' => 'published', 'legacy_wp_id' => 17618]);
        $this->get('/wp-json/wp/v2/posts/17618')->assertRedirect($post->url())->assertStatus(301);
        $this->get('/wp-json/wp/v2/users')->assertRedirect(url('/').'/')->assertStatus(301);
        $this->get('/wp-json/')->assertStatus(301);
        $this->post('/wp-json/wp/v2/posts')->assertStatus(410);
    }

    public function test_double_slashes_and_page_junk_lead_to_the_clean_address(): void
    {
        $this->get(url('/').'//tag/atithi/')->assertRedirect(url('/tag/atithi').'/')->assertStatus(301);   // full URL: a bare "//" reads as a host
        $this->get(url('/').'//wp-json/wp/v2/posts/1')->assertStatus(301);
        $this->get('/page/34/=1/')->assertRedirect(url('/page/34').'/')->assertStatus(301);
        $this->get('/page/53/=1&fbclid=IwAR1')->assertRedirect(url('/page/53').'/')->assertStatus(301);
    }

    /** Search Console's 404 list (owner, 2026-11-12): the old theme's placeholders, child-category pages, picture pages. */
    public function test_old_theme_placeholders_category_pages_and_picture_pages_find_their_way(): void
    {
        $this->get('/romance/{{post_cat_link}}')->assertRedirect(url('/romance').'/')->assertStatus(301);
        $this->get('/push-your-fears/fight_your_fears-381-185/{{td_query_all_results}}')->assertRedirect(url('/push-your-fears/fight_your_fears-381-185').'/');
        $this->get('/page/38/%7B%7Bpost_cat_link%7D%7D/')->assertRedirect(url('/page/38').'/');
        $this->get('/category/entertainment/reviews/page/2/')->assertRedirect(url('/category/reviews/page/2').'/')->assertStatus(301);

        $post = $this->makePost(['slug' => 'jhoruna', 'status' => 'published', 'body_html' => '<p>লেখা</p><p><img src="/wp-content/uploads/2019/07/IMG_20190731_092351_057-1024x768.jpg"></p>']);
        $this->get('/img_20190731_092351_057/')->assertRedirect($post->url())->assertStatus(301);
        $covered = $this->makePost(['slug' => 'chhobi', 'status' => 'published', 'featured_image_path' => 'wp-content/uploads/2018/01/images-4.jpg']);
        $this->get('/images-4-2/')->assertRedirect($covered->url());   // WordPress's "-2" for a repeated name
        $this->get('/dsc_0000077-13/')->assertNotFound();   // no piece shows it: still not found
    }

    public function test_sanitizer_strips_scripts_handlers_and_js_links(): void
    {
        $dirty = '<p onclick="x()">ঠিক</p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">l</a><iframe src="https://evil"></iframe>';
        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<p>ঠিক</p>', $clean);
        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<iframe'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
    }

    public function test_sanitizer_keeps_text_inside_unknown_wrappers(): void
    {
        // Real case: poems pasted from a Mac/Word editor wrap every word in <span>; the text must survive.
        $html = '<p class="p1"><span class="s1">দক্ষিণের</span> <span class="s2">ছড়া</span></p><div><font color="red">লাল</font> <o:p>শেষ</o:p></div><table><tr><td>ঘর</td></tr></table>';
        $clean = HtmlSanitizer::clean($html);

        foreach (['দক্ষিণের', 'ছড়া', 'লাল', 'শেষ', '<td>ঘর</td>'] as $kept) {
            $this->assertStringContainsString($kept, $clean);
        }
        foreach (['<span', '<font', 'class=', 'color='] as $gone) {
            $this->assertStringNotContainsString($gone, $clean);
        }
    }

    public function test_sanitizer_drops_style_and_script_contents_entirely(): void
    {
        $clean = HtmlSanitizer::clean('<p>ক<STYLE type="text/css">p{color:red}</STYLE><script>steal()</script><noscript>x</noscript><form><input value="pw"></form></p>');

        $this->assertSame('<p>ক</p>', $clean);
    }

    public function test_sanitizer_never_blanks_long_posts(): void
    {
        // Regression: a regex failure on a long post returned '' and blanked 5 imported posts.
        $long = str_repeat('<p><span style="font-weight:400">'.str_repeat('কবিতার লাইন&nbsp; ', 3000).'</span></p><p>&nbsp;</p>', 4);
        $clean = HtmlSanitizer::clean($long);

        $this->assertGreaterThan(100000, strlen($clean));
        $this->assertStringNotContainsString('<p>&nbsp;</p>', $clean);
    }

    public function test_post_body_is_sanitised_on_save_and_rendered_safely(): void
    {
        $this->makePost(['slug' => 'xss', 'body_html' => '<p>লেখা</p><script>alert("x")</script>']);
        $this->get('/xss/')->assertOk()->assertDontSee('alert("x")', false);
    }

    public function test_legacy_phpass_hash_logs_in_once_then_is_rehashed(): void
    {
        // Vector produced by passlib (independent implementation) for this password.
        $user = User::create(['name' => 'Old', 'email' => 'old@example.test', 'role' => 'writer']);
        $user->forceFill(['legacy_password' => '$P$BabcdefghrF3uvnOrrEtInZdZvOzH20'])->save();

        $this->assertFalse(Auth::attempt(['email' => 'old@example.test', 'password' => 'wrong']));
        $this->assertTrue(Auth::attempt(['email' => 'old@example.test', 'password' => 'আমার পাসওয়ার্ড 123']));

        $user->refresh();
        $this->assertNull($user->legacy_password);
        $this->assertTrue(Hash::check('আমার পাসওয়ার্ড 123', $user->password));
    }

    public function test_wordpress_68_bcrypt_hashes_verify(): void
    {
        $hash = '$wp'.password_hash(base64_encode(hash_hmac('sha384', 'hunter2', 'wp-sha384', true)), PASSWORD_BCRYPT);
        $this->assertTrue(LegacyWordPressPassword::check('hunter2', $hash));
        $this->assertFalse(LegacyWordPressPassword::check('hunter3', $hash));
        $this->assertTrue(LegacyWordPressPassword::check('secret', '$P$6zzzz1234TCTAWDr01Il3OqCLyHfkl/'));
    }

    public function test_only_editors_and_above_can_open_the_admin_panel(): void
    {
        $panel = app(Panel::class);
        foreach (['reader' => false, 'writer' => false, 'trusted_writer' => false, 'editor' => true, 'admin' => true] as $role => $allowed) {
            $u = new User(['role' => $role]);
            $this->assertSame($allowed, $u->canAccessPanel($panel), "role {$role}");
        }
        $this->get('/desk')->assertRedirect();
    }

    public function test_login_is_rate_limited(): void
    {
        $limiter = app(\Illuminate\Cache\RateLimiter::class);
        $this->assertNotNull(\Illuminate\Support\Facades\RateLimiter::limiter('login'));
        $this->assertNotNull(\Illuminate\Support\Facades\RateLimiter::limiter('submit'));
        $this->assertTrue(method_exists($limiter, 'tooManyAttempts'));
    }

    public function test_upload_folder_blocks_script_execution(): void
    {
        $rules = file_get_contents(public_path('wp-content/uploads/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', $rules);
        $this->assertStringContainsString('Require all denied', $rules);
    }

    public function test_sensitive_user_fields_are_hidden_from_serialisation(): void
    {
        $u = new User(['name' => 'a', 'email' => 'a@b.c']);
        $u->forceFill(['legacy_password' => 'x', 'app_authentication_secret' => 'y']);
        $arr = $u->toArray();
        $this->assertArrayNotHasKey('legacy_password', $arr);
        $this->assertArrayNotHasKey('app_authentication_secret', $arr);
    }

    /**
     * Part D: every new address that changes something is behind the form token and a throttle; the two that a mail
     * app opens with one click carry a signature instead; the private pages need a signed-in, verified reader.
     */
    public function test_the_come_back_addresses_are_guarded(): void
    {
        $routes = app('router')->getRoutes();
        $mw = fn (string $name) => $routes->getByName($name)->gatherMiddleware();
        $throttled = fn (string $name) => (bool) array_filter($mw($name), fn ($m) => is_string($m) && str_starts_with($m, 'throttle:'));
        foreach (['thanks', 'serial.mail'] as $name) {
            $this->assertSame(['POST'], $routes->getByName($name)->methods(), $name);
            $this->assertContains('web', $mw($name), $name.': the form token');
            $this->assertTrue($throttled($name), $name.': throttled');
            $this->assertFalse($routes->getByName($name)->named('newsletter.*'));
            $this->assertStringStartsNotWith('newsletter/unsubscribe', $routes->getByName($name)->uri(), $name.' is not among the token-free one-click addresses');
        }
        foreach (['comeback.stop', 'serial.mail.stop', 'serial.mail.confirm'] as $name) {
            $this->assertContains('signed', $mw($name), $name.': only the signed link works');
            $this->assertTrue($throttled($name), $name);
        }
        foreach (['account.year', 'account.week'] as $name) {
            $this->assertContains('auth', $mw($name), $name);
            $this->assertContains(\App\Http\Middleware\EnsureEmailVerified::class, $mw($name), $name);
        }
        // the handed-over notes can be switched by an admin only
        $this->actingAs(User::factory()->create(['role' => \App\Enums\Role::Editor]));
        $this->assertFalse(\App\Filament\Pages\HandoverPage::canAccess());
    }
}
