<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackPublicVisits
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        $date = now()->toDateString();
        $userAgent = (string) $request->userAgent();
        $salt = (string) (config('desa.visit_hash_salt') ?: config('app.key'));
        $visitorHash = hash_hmac('sha256', implode('|', [(string) $request->ip(), $userAgent, $date]), $salt);
        $expiresIn = max(1, (int) now()->diffInSeconds(now()->endOfDay()));
        $isUniqueVisitor = Cache::add("public-visitor:{$date}:{$visitorHash}", true, $expiresIn);
        $path = '/'.ltrim(mb_substr($request->path(), 0, 512), '/');
        $contentType = $request->attributes->get('public_content_type');
        $contentId = $request->attributes->get('public_content_id');
        $now = now();

        DB::transaction(function () use ($date, $path, $contentType, $contentId, $isUniqueVisitor, $now): void {
            DB::table('daily_visits')->insertOrIgnore([
                'date' => $date,
                'visits_count' => 0,
                'unique_visitors_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('daily_visits')->where('date', $date)->increment('visits_count', 1, ['updated_at' => $now]);

            if ($isUniqueVisitor) {
                DB::table('daily_visits')->where('date', $date)->increment('unique_visitors_count', 1, ['updated_at' => $now]);
            }

            DB::table('page_visits')->insertOrIgnore([
                'date' => $date,
                'path' => $path,
                'content_type' => $contentType,
                'content_id' => $contentId,
                'visits_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('page_visits')->where('date', $date)->where('path', $path)
                ->increment('visits_count', 1, ['updated_at' => $now]);
        });

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400 || Auth::check()) {
            return false;
        }

        if ($request->is('admin/*', 'admin', 'up', 'robots.txt', 'sitemap.xml') || $request->ajax()) {
            return false;
        }

        return ! preg_match('/bot|crawler|spider|slurp|preview|facebookexternalhit|headless/i', (string) $request->userAgent());
    }
}
