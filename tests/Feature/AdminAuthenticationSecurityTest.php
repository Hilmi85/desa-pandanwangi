<?php

namespace Tests\Feature;

use App\Http\Middleware\ApplySecurityHeaders;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_failed_logins_lock_the_account_for_fifteen_minutes(): void
    {
        $user = User::factory()->create(['password_hash' => 'CorrectPassword2026!']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $credentials = ['identity' => $user->username, 'password' => 'incorrect-password'];
            if ($attempt >= 4) {
                $this->get('/admin/login')->assertOk();
                $challenge = session('admin.login.challenge');
                $this->assertIsArray($challenge);
                $credentials['captcha_answer'] = $challenge['answer'];
            }

            $this->post('/admin/login', $credentials)
                ->assertRedirect()
                ->assertSessionHasErrors(['identity' => 'Username atau password salah.']);
        }

        $user->refresh();
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->locked_until->between(now()->addMinutes(14), now()->addMinutes(16)));
        $this->assertSame(0, $user->failed_login_count);
        $this->post('/admin/login', ['identity' => $user->username, 'password' => 'incorrect-password'])
            ->assertTooManyRequests();
    }

    public function test_first_login_requires_a_password_change_before_opening_admin_pages(): void
    {
        $user = User::factory()->create([
            'username' => 'first-login-admin',
            'password_hash' => 'TemporaryPassword2026!',
            'must_change_password' => true,
        ]);
        $oldSessionId = $this->app['session.store']->getId();

        $this->post('/admin/login', [
            'identity' => $user->username,
            'password' => 'TemporaryPassword2026!',
        ])->assertRedirect(route('admin.password.first.edit'));

        $this->assertNotSame($oldSessionId, $this->app['session.store']->getId());
        $this->get('/admin/pengaturan')->assertRedirect(route('admin.password.first.edit'));
    }

    public function test_admin_created_users_can_sign_in_without_being_forced_to_change_password(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Operator Baru',
            'username' => 'operator-baru',
            'email' => 'operator-baru@example.test',
            'role' => 'admin_konten',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('temporary_password');
        $created = User::query()->where('username', 'operator-baru')->firstOrFail();
        $this->assertFalse($created->must_change_password);
        $password = session('temporary_password')['password'];

        Auth::logout();

        $this->post('/admin/login', [
            'identity' => $created->email,
            'password' => $password,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($created);
    }

    public function test_super_admin_password_reset_lets_the_user_sign_in_immediately(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $target = User::factory()->create(['password_hash' => 'OldPassword2026!']);

        $response = $this->actingAs($superAdmin)->post(route('admin.users.password.reset', $target));

        $response->assertRedirect();
        $response->assertSessionHas('temporary_password');
        $this->assertFalse($target->refresh()->must_change_password);
        $newPassword = session('temporary_password')['password'];

        Auth::logout();

        $this->post('/admin/login', [
            'identity' => $target->email,
            'password' => $newPassword,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($target);
    }

    public function test_reset_request_response_does_not_reveal_whether_an_account_exists(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $expectedMessage = 'Jika alamat email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.';

        $registeredResponse = $this->from('/admin/lupa-password')->post('/admin/lupa-password', ['email' => $user->email]);
        $unknownResponse = $this->from('/admin/lupa-password')->post('/admin/lupa-password', ['email' => 'unknown@example.invalid']);

        $registeredResponse->assertRedirect('/admin/lupa-password')->assertSessionHas('status', $expectedMessage);
        $unknownResponse->assertRedirect('/admin/lupa-password')->assertSessionHas('status', $expectedMessage);
        $this->assertDatabaseHas('password_resets', ['email' => $user->email]);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) DB::table('password_resets')->where('email', $user->email)->value('token_hash'));
        $this->assertDatabaseMissing('password_resets', ['email' => 'unknown@example.invalid']);
    }

    public function test_password_reset_token_is_hashed_single_use_and_expires(): void
    {
        $user = User::factory()->create(['password_hash' => 'OldPassword2026!']);
        $token = 'one-time-reset-token-for-security-tests';
        DB::table('password_resets')->insert([
            'email' => $user->email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(60),
            'used_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request = [
            'email' => $user->email,
            'password' => 'NewSecurePassword2026!',
            'password_confirmation' => 'NewSecurePassword2026!',
        ];

        $this->post('/admin/reset-password/'.$token, $request)
            ->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('NewSecurePassword2026!', $user->refresh()->password_hash));
        $this->assertNotNull(DB::table('password_resets')->where('email', $user->email)->value('used_at'));
        $this->post('/admin/reset-password/'.$token, $request)->assertUnprocessable();

        $expiredUser = User::factory()->create();
        DB::table('password_resets')->insert([
            'email' => $expiredUser->email,
            'token_hash' => hash('sha256', 'expired-reset-token'),
            'expires_at' => now()->subMinute(),
            'used_at' => null,
            'created_at' => now()->subMinutes(61),
            'updated_at' => now()->subMinutes(61),
        ]);
        $this->post('/admin/reset-password/expired-reset-token', [
            'email' => $expiredUser->email,
            'password' => 'NewSecurePassword2026!',
            'password_confirmation' => 'NewSecurePassword2026!',
        ])->assertUnprocessable();
        $this->assertFalse(Hash::check('NewSecurePassword2026!', $expiredUser->refresh()->password_hash));
    }

    public function test_inactive_accounts_receive_the_same_login_failure_message(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/admin/login', ['identity' => $user->username, 'password' => 'incorrect-password'])
            ->assertRedirect()
            ->assertSessionHasErrors(['identity' => 'Username atau password salah.']);
    }

    public function test_session_cookie_flags_and_https_headers_follow_the_request_security(): void
    {
        $httpResponse = $this->get('/admin/login')->assertOk();
        $sessionCookieName = config('session.cookie');
        $httpCookie = collect($httpResponse->headers->getCookies())->first(fn ($cookie): bool => $cookie->getName() === $sessionCookieName);

        $this->assertNotNull($httpCookie);
        $this->assertTrue($httpCookie->isHttpOnly());
        $this->assertSame('lax', $httpCookie->getSameSite());
        $this->assertFalse($httpCookie->isSecure());
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');

        config()->set('session.secure', true);
        $httpsResponse = $this->withServerVariables(['HTTPS' => 'on'])->get('/admin/login')->assertOk();
        $httpsCookie = collect($httpsResponse->headers->getCookies())->first(fn ($cookie): bool => $cookie->getName() === $sessionCookieName);

        $this->assertNotNull($httpsCookie);
        $this->assertTrue($httpsCookie->isSecure());
    }

    public function test_secure_requests_receive_hsts(): void
    {
        $request = Request::create('https://desa-pandanwangi.test/admin/login');
        $response = app(ApplySecurityHeaders::class)
            ->handle($request, static fn () => response('secure'));

        $this->assertSame('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_idle_admin_session_is_invalidated_by_the_server(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession([
            'admin.last_activity_at' => now()->subMinutes(31)->timestamp,
            'private_form_draft' => 'session-only value',
        ])->get('/admin')
            ->assertRedirect('/admin/login');

        $this->assertGuest();
        $this->assertNull(session('private_form_draft'));
    }

    public function test_password_reset_endpoint_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/admin/lupa-password', ['email' => 'unknown-rate-limit@example.invalid'])
                ->assertRedirect();
        }

        $this->post('/admin/lupa-password', ['email' => 'unknown-rate-limit@example.invalid'])
            ->assertTooManyRequests();
    }
}
