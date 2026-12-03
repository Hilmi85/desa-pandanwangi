<?php

use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\CheckPublicMaintenanceMode;
use App\Http\Middleware\EnforceAdminSecurityHeaders;
use App\Http\Middleware\EnforcePasswordChange;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\TrackAdminSession;
use App\Http\Middleware\TrackPublicVisits;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands()
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('content:publish-scheduled')->everyMinute()->withoutOverlapping();
        $schedule->command('backup:create')->dailyAt('02:00')->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->web(append: [ApplySecurityHeaders::class, CheckPublicMaintenanceMode::class, TrackPublicVisits::class]);
        $middleware->alias([
            'admin.permission' => EnsureAdminPermission::class,
            'admin.headers' => EnforceAdminSecurityHeaders::class,
            'admin.password' => EnforcePasswordChange::class,
            'admin.session' => TrackAdminSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : ($exception instanceof AuthorizationException ? 403 : null);

            if ($status !== 403 || $request->expectsJson()) {
                return null;
            }

            $response = response()->view('errors.403', [], 403);
            if ($request->is('admin') || $request->is('admin/*')) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
