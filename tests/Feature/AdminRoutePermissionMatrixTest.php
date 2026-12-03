<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminRoutePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private ?int $menuItemId = null;

    public function test_admin_konten_is_forbidden_from_every_registered_restricted_admin_endpoint(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $this->menuItemId = MenuItem::query()->create([
            'label' => 'Menu uji',
            'url' => '/berita',
            'target' => '_self',
            'sort_order' => 1,
            'is_active' => true,
            'location' => 'header',
        ])->id;
        $deniedEndpoints = [];
        $checkedEndpoints = 0;
        $this->actingAs($adminKonten);

        foreach (Route::getRoutes() as $route) {
            if (! $this->isAdminRoute($route)) {
                continue;
            }

            $permissionMiddleware = collect($route->gatherMiddleware())
                ->first(fn (string $middleware): bool => str_starts_with($middleware, 'admin.permission:'));
            if (! is_string($permissionMiddleware)) {
                continue;
            }

            $permission = substr($permissionMiddleware, strlen('admin.permission:'));
            $modules = $permission === 'module' ? array_keys(config('admin.modules', [])) : [null];

            foreach ($modules as $module) {
                $requiredPermission = $permission === 'module'
                    ? $this->modulePermission($route, (string) $module)
                    : $permission;
                if ($requiredPermission === null || $adminKonten->hasPermission($requiredPermission)) {
                    continue;
                }

                $uri = $this->routeUri($route, $adminKonten, $module);
                $method = $this->requestMethod($route);
                $response = $this->call($method, $uri);
                $checkedEndpoints++;

                if ($response->getStatusCode() !== 403) {
                    $deniedEndpoints[] = $method.' '.$uri.' expected 403, got '.$response->getStatusCode();
                }
            }
        }

        $this->assertGreaterThan(10, $checkedEndpoints, 'The test must exercise the restricted route matrix.');
        $this->assertSame([], $deniedEndpoints, implode("\n", $deniedEndpoints));
    }

    public function test_get_route_permissions_match_super_admin_and_admin_konten_for_every_endpoint(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin, 'must_change_password' => false]);
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten, 'must_change_password' => false]);
        $unexpectedResponses = [];
        $checkedEndpoints = 0;

        foreach (Route::getRoutes() as $route) {
            if (! $this->isAdminRoute($route) || ! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $permissionMiddleware = collect($route->gatherMiddleware())
                ->first(fn (string $middleware): bool => str_starts_with($middleware, 'admin.permission:'));
            if (! is_string($permissionMiddleware)) {
                continue;
            }

            $permission = substr($permissionMiddleware, strlen('admin.permission:'));
            $modules = $permission === 'module' ? array_keys(config('admin.modules', [])) : [null];

            foreach ($modules as $module) {
                $requiredPermission = $permission === 'module'
                    ? $this->modulePermission($route, (string) $module)
                    : $permission;
                if ($requiredPermission === null) {
                    continue;
                }

                $uri = $this->routeUri($route, $adminKonten, $module);
                $adminResponse = $this->actingAs($adminKonten)->get($uri);
                $adminShouldBeForbidden = ! $adminKonten->hasPermission($requiredPermission);
                if (($adminResponse->getStatusCode() === 403) !== $adminShouldBeForbidden) {
                    $unexpectedResponses[] = 'admin_konten GET '.$uri.' expected '.($adminShouldBeForbidden ? '403' : 'non-403').', got '.$adminResponse->getStatusCode();
                }

                $superResponse = $this->actingAs($superAdmin)->get($uri);
                if ($superResponse->getStatusCode() === 403) {
                    $unexpectedResponses[] = 'super_admin GET '.$uri.' expected non-403, got 403';
                }

                $checkedEndpoints++;
            }
        }

        $this->assertGreaterThan(80, $checkedEndpoints, 'The test must exercise every permission-protected GET endpoint and module.');
        $this->assertSame([], $unexpectedResponses, implode("\n", $unexpectedResponses));
    }

    public function test_guest_is_redirected_from_every_authenticated_admin_endpoint(): void
    {
        $unexpectedResponses = [];
        $checkedEndpoints = 0;

        foreach (Route::getRoutes() as $route) {
            if (! $this->isAdminRoute($route) || ! in_array('auth', $route->gatherMiddleware(), true)) {
                continue;
            }

            $uri = $this->routeUri($route, null, null);
            $method = $this->requestMethod($route);
            $response = $this->call($method, $uri);
            $checkedEndpoints++;

            if ($response->getStatusCode() !== 302 || parse_url((string) $response->headers->get('Location'), PHP_URL_PATH) !== '/admin/login') {
                $unexpectedResponses[] = $method.' '.$uri.' expected redirect to /admin/login, got '.$response->getStatusCode();
            }
        }

        $this->assertGreaterThan(50, $checkedEndpoints, 'The test must exercise every authenticated admin route.');
        $this->assertSame([], $unexpectedResponses, implode("\n", $unexpectedResponses));
    }

    private function isAdminRoute(RoutingRoute $route): bool
    {
        return $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/');
    }

    private function modulePermission(RoutingRoute $route, string $module): ?string
    {
        $definition = config("admin.modules.{$module}");
        if (! is_array($definition)) {
            return null;
        }

        $ability = match ($route->getActionMethod()) {
            'create', 'store' => 'create',
            'edit', 'update' => 'update',
            'destroy', 'bulkDestroy' => 'delete',
            'restore' => 'restore',
            'forceDestroy' => 'force_delete',
            default => 'view',
        };

        return $definition['permission'].'.'.$ability;
    }

    private function routeUri(RoutingRoute $route, ?User $user, ?string $module): string
    {
        $parameters = [
            'section' => 'sejarah',
            'slug' => 'missing-admin-record',
            'year' => '2026',
            'module' => $module ?? 'berita',
            'category' => '999999',
            'gallery' => '999999',
            'galleryItem' => '999999',
            'item' => '999999',
            'user' => (string) ($user?->id ?? 1),
            'message' => '999999',
            'media' => '999999',
            'menuItem' => (string) ($this->menuItemId ?? 999999),
            'backup' => '999999',
            'token' => 'invalid-task6-token',
        ];

        $path = preg_replace_callback(
            '/\{([^}?]+)(?:\?)?\}/',
            fn (array $match): string => rawurlencode($parameters[$match[1]] ?? '1'),
            $route->uri(),
        );

        return '/'.ltrim((string) $path, '/');
    }

    private function requestMethod(RoutingRoute $route): string
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            if (in_array($method, $route->methods(), true)) {
                return $method;
            }
        }

        return 'GET';
    }
}
