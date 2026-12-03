<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (session('admin.login.challenge') === null && (int) session('admin.login.failures', 0) >= 3) {
            $left = random_int(1, 9);
            $right = random_int(1, 9);
            session(['admin.login.challenge' => ['left' => $left, 'right' => $right, 'answer' => $left + $right]]);
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'identity' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'Masukkan nama pengguna atau email.',
            'password.required' => 'Masukkan kata sandi.',
        ]);

        $failures = (int) $request->session()->get('admin.login.failures', 0);
        $challenge = $request->session()->get('admin.login.challenge');
        if ($failures >= 3 && (! $challenge || (int) $request->input('captcha_answer', -1) !== (int) $challenge['answer'])) {
            return back()->withErrors(['identity' => 'Jawaban pemeriksaan tidak tepat. Coba lagi.'])->onlyInput('identity');
        }

        $identity = trim((string) $request->input('identity'));
        $user = User::query()->where(fn ($query) => $query->where('username', $identity)->orWhere('email', $identity))->first();
        if ($user && $user->locked_until?->isFuture()) {
            $minutes = max(1, now()->diffInMinutes($user->locked_until));

            return back()->withErrors(['identity' => "Akun terkunci. Coba kembali sekitar {$minutes} menit lagi."])->onlyInput('identity');
        }

        if (! $user || ! $user->is_active || ! Hash::check((string) $request->input('password'), $user->password_hash)) {
            if ($user && $user->is_active) {
                $user->failed_login_count++;
                if ($user->failed_login_count >= 5) {
                    $user->locked_until = now()->addMinutes(15);
                    $user->failed_login_count = 0;
                }
                $user->save();
            }

            $request->session()->put('admin.login.failures', $failures + 1);
            $request->session()->forget('admin.login.challenge');
            app(AuditTrail::class)->record('login_failed', User::class, 'Percobaan masuk gagal');

            return back()->withErrors(['identity' => 'Username atau password salah.'])->onlyInput('identity');
        }

        $user->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(['admin.login.failures', 'admin.login.challenge']);
        $request->session()->put('admin.last_activity_at', now()->timestamp);
        app(AuditTrail::class)->record('login', $user, 'Berhasil masuk ke panel admin');

        return redirect()->intended(route($user->must_change_password ? 'admin.password.first.edit' : 'admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($request->user()) {
            app(AuditTrail::class)->record('logout', $request->user(), 'Keluar dari panel admin');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Anda sudah keluar dengan aman.');
    }

    public function forgot(): View
    {
        return view('admin.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::query()->where('email', $request->string('email'))->where('is_active', true)->first();
        if ($user) {
            $token = Str::random(64);
            DB::table('password_resets')->updateOrInsert(
                ['email' => $user->email],
                ['token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(60), 'used_at' => null, 'created_at' => now(), 'updated_at' => now()],
            );
            $url = route('admin.password.reset.edit', ['token' => $token, 'email' => $user->email]);
            Mail::raw("Gunakan tautan ini untuk mengatur ulang kata sandi Anda. Tautan berlaku 60 menit dan hanya dapat digunakan sekali: {$url}", function ($message) use ($user): void {
                $message->to($user->email)->subject('Atur ulang kata sandi Panel Desa Pandanwangi');
            });
        }

        return back()->with('status', 'Jika alamat email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('admin.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ], ['password.min' => 'Kata sandi harus terdiri dari minimal 10 karakter.']);
        DB::transaction(function () use ($data, $token): void {
            $reset = DB::table('password_resets')
                ->where('email', $data['email'])
                ->whereNull('used_at')
                ->lockForUpdate()
                ->first();
            abort_unless($reset && now()->lt($reset->expires_at) && hash_equals($reset->token_hash, hash('sha256', $token)), 422, 'Tautan reset tidak berlaku atau sudah digunakan.');

            $user = User::query()->where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $this->assertPasswordDistinct($user, $data['password']);
            $updated = DB::table('password_resets')->where('id', $reset->id)->whereNull('used_at')
                ->update(['used_at' => now(), 'updated_at' => now()]);
            abort_unless($updated === 1, 422, 'Tautan reset tidak berlaku atau sudah digunakan.');

            $user->forceFill(['password_hash' => $data['password'], 'must_change_password' => false, 'failed_login_count' => 0, 'locked_until' => null])->save();
            app(AuditTrail::class)->record('password_reset', $user, 'Kata sandi diatur ulang');
        });

        return redirect()->route('admin.login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }

    public function firstPasswordForm(): View
    {
        return view('admin.change-password', ['firstLogin' => true]);
    }

    public function firstPassword(Request $request): RedirectResponse
    {
        return $this->updatePassword($request, true);
    }

    public function updatePassword(Request $request, bool $firstLogin = false): RedirectResponse
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()]];
        if (! $firstLogin) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        $data = $request->validate($rules, [
            'current_password.current_password' => 'Kata sandi lama tidak sesuai.',
            'password.min' => 'Kata sandi baru harus terdiri dari minimal 10 karakter.',
        ]);
        $this->assertPasswordDistinct($user, $data['password']);
        $user->forceFill(['password_hash' => $data['password'], 'must_change_password' => false])->save();
        app(AuditTrail::class)->record('password_changed', $user, 'Mengganti kata sandi');

        return redirect()->route('admin.dashboard')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function assertPasswordDistinct(User $user, string $password): void
    {
        abort_if(mb_strtolower($password) === mb_strtolower($user->username) || mb_strtolower($password) === mb_strtolower($user->email), 422, 'Kata sandi tidak boleh sama dengan nama pengguna atau email.');
    }
}
