<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D399 (owner: "add a checkbox ... to agree to privacy policy. All existing accounts need to do yes automatically."). */
class TermsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 10:00:00');
        config(['services.google.client_id' => 'cid.apps.googleusercontent.com', 'services.google.client_secret' => 'sec']);
    }

    private function google(string $sub, string $email)
    {
        $to = $this->get('/login/google/')->headers->get('Location');
        parse_str((string) parse_url($to, PHP_URL_QUERY), $q);
        $b64 = fn (array $a) => rtrim(strtr(base64_encode(json_encode($a)), '+/', '-_'), '=');
        $claims = ['iss' => 'https://accounts.google.com', 'aud' => 'cid.apps.googleusercontent.com', 'exp' => time() + 600, 'nonce' => $q['nonce'],
            'sub' => $sub, 'email' => $email, 'email_verified' => true, 'name' => 'রিনা বসু'];
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['id_token' => $b64(['alg' => 'RS256']).'.'.$b64($claims).'.sig'])]);

        return $this->get('/login/google/callback/?code=abc&state='.$q['state']);
    }

    private function signUp(array $extra = [])
    {
        return $this->post('/register/', $extra + ['name' => 'মিতা', 'email' => 'mita@example.com', 'password' => 'a-good-long-password-77',
            'started' => \Illuminate\Support\Facades\Crypt::encryptString((string) (now()->timestamp - 30))]);
    }

    public function test_the_sign_up_form_asks_for_the_tick_and_keeps_when_it_was_given(): void
    {
        $this->get('/register/')->assertOk()->assertSee('name="terms"', false)->assertSee('প্রাইভেসি পলিসি')
            ->assertSee('আমার বয়স ১৮ বা তার বেশি, নয়তো বাবা-মা বা অভিভাবকের সম্মতি আছে।');
        $this->signUp()->assertSessionHasErrors('terms');
        $this->assertSame(0, User::count());

        $this->signUp(['terms' => '1'])->assertRedirect();
        $this->assertSame('2026-12-10 10:00:00', User::where('email', 'mita@example.com')->firstOrFail()->terms_accepted_at->toDateTimeString());
    }

    public function test_a_new_google_account_is_made_only_after_the_tick(): void
    {
        $this->google('g-1', 'rina@gmail.com')->assertRedirect(url('/login/google/agree').'/');
        $this->assertSame(0, User::count());
        $this->assertGuest();
        $this->get('/login/google/agree/')->assertOk()->assertSee('rina@gmail.com')->assertSee('name="terms"', false);

        $this->post('/login/google/agree/', [])->assertSessionHasErrors('terms');
        $this->assertSame(0, User::count());

        $this->post('/login/google/agree/', ['terms' => '1'])->assertRedirect(url('/account').'/');
        $user = User::where('email', 'rina@gmail.com')->firstOrFail();
        $this->assertSame(['g-1', '2026-12-10 10:00:00'], [$user->google_id, $user->terms_accepted_at->toDateTimeString()]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->google('g-1', 'rina@gmail.com')->assertRedirect(url('/account').'/');   // known now: straight in, no second tick
        $this->assertSame(1, User::count());
    }

    public function test_the_step_cannot_be_used_without_a_fresh_answer_from_google(): void
    {
        $this->get('/login/google/agree/')->assertRedirect(url('/login').'/');
        $this->post('/login/google/agree/', ['terms' => '1'])->assertRedirect(url('/login').'/');

        $this->google('g-2', 'late@gmail.com')->assertRedirect(url('/login/google/agree').'/');
        Carbon::setTestNow('2026-12-10 10:31:00');
        $this->post('/login/google/agree/', ['terms' => '1'])->assertRedirect(url('/login').'/')->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_every_account_that_already_exists_is_marked_yes(): void
    {
        $migration = require database_path('migrations/2026_12_10_000100_users_terms_accepted.php');
        $migration->down();
        DB::table('users')->insert(['name' => 'পুরনো', 'email' => 'old@example.com', 'password' => 'x', 'created_at' => '2015-03-01 00:00:00', 'updated_at' => '2015-03-01 00:00:00']);
        $migration->up();
        $this->assertSame('2026-12-10 10:00:00', User::where('email', 'old@example.com')->firstOrFail()->terms_accepted_at->toDateTimeString());
    }
}
