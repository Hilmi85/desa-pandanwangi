<?php

namespace App\Http\Middleware;

use App\Admin\AdminModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission = ''): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        if ($permission === 'module') {
            $module = app(AdminModuleRegistry::class)->get((string) $request->route('module'));
            $ability = match ($request->route()?->getActionMethod()) {
                'create', 'store' => 'create',
                'edit', 'update' => 'update',
                'destroy', 'bulkDestroy' => 'delete',
                'restore' => 'restore',
                'forceDestroy' => 'force_delete',
                default => 'view',
            };
            $permission = $module['permission'].'.'.$ability;
        }

        abort_unless($permission !== '' && $user->hasPermission($permission), 403);

        return $next($request);
    }
}
