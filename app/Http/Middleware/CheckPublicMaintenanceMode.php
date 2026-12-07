<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use App\PublicPageCache;
use App\SettingGroup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPublicMaintenanceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'up', 'robots.txt', 'sitemap.xml')) {
            return $next($request);
        }

        $isMaintenanceEnabled = PublicPageCache::remember('maintenance-mode', 60, static fn (): bool => SiteSetting::query()
            ->where('group', SettingGroup::Appearance->value)
            ->where('key', 'maintenance_mode')
            ->value('value') === 'true'
        );

        if (! $isMaintenanceEnabled) {
            return $next($request);
        }

        return response()
            ->view('public.halaman.maintenance', ['title' => 'Sedang dalam perbaikan'])
            ->setStatusCode(503)
            ->header('Retry-After', '3600')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
