<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAdminSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'admin.last_activity_at';
        $lastActivity = (int) $request->session()->get($key, now()->timestamp);

        if (! $request->user()?->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('status', 'Akun tidak aktif. Hubungi Super Admin untuk bantuan.');
        }

        if (now()->timestamp - $lastActivity >= 30 * 60) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('status', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
        }

        $request->session()->put($key, now()->timestamp);

        return $next($request);
    }
}
