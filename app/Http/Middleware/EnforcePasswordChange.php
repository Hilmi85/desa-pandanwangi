<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePasswordChange
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $allowed = ['admin.password.first.edit', 'admin.password.first.update', 'admin.logout'];

        if ($user?->must_change_password && ! in_array($request->route()?->getName(), $allowed, true)) {
            return redirect()->route('admin.password.first.edit');
        }

        return $next($request);
    }
}
