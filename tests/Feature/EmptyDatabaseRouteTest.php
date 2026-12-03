<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EmptyDatabaseRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_and_admin_login_do_not_error_without_content(): void
    {
        $routes = [
            '/', '/profil', '/profil/sejarah', '/profil/visi-misi', '/profil/geografis', '/profil/demografi',
            '/profil/pemerintahan', '/profil/dusun', '/berita', '/pengumuman', '/agenda', '/galeri',
            '/transparansi', '/transparansi/apbdes', '/transparansi/dokumen', '/layanan', '/potensi',
            '/statistik', '/statistik.csv', '/kontak', '/cari?q=pandanwangi', '/cari/saran?q=pandanwangi',
            '/peta-situs', '/sitemap.xml', '/robots.txt', '/kebijakan-privasi', '/styleguide',
            '/admin/login', '/admin/lupa-password',
        ];
        $serverErrors = [];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            if ($response->getStatusCode() >= 500) {
                $serverErrors[] = $uri.' returned '.$response->getStatusCode();
            }
        }

        $this->assertSame([], $serverErrors, implode("\n", $serverErrors));
    }

    public function test_every_registered_get_route_avoids_server_errors_without_seed_data(): void
    {
        $routeParameters = [
            'section' => 'sejarah',
            'slug' => 'task6-route-smoke-missing',
            'year' => '2026',
            'module' => 'berita',
            'category' => '1',
            'gallery' => '1',
            'galleryItem' => '999999',
            'item' => '999999',
            'user' => '999999',
            'message' => '999999',
            'media' => '999999',
            'menuItem' => '999999',
            'backup' => '999999',
            'token' => 'invalid-task6-token',
        ];
        $serverErrors = [];

        foreach (Route::getRoutes() as $registeredRoute) {
            if (! in_array('GET', $registeredRoute->methods(), true)) {
                continue;
            }

            $path = preg_replace_callback(
                '/\{([^}?]+)(?:\?)?\}/',
                fn (array $match): string => rawurlencode($routeParameters[$match[1]] ?? '1'),
                $registeredRoute->uri(),
            );
            $uri = '/'.ltrim((string) $path, '/');
            if ($registeredRoute->getName() === 'admin.audit.export') {
                $date = now()->format('Y-m-d');
                $uri .= '?from_date='.$date.'&to_date='.$date;
            }

            $response = $this->get($uri);
            if ($response->getStatusCode() >= 500) {
                $serverErrors[] = $uri.' returned '.$response->getStatusCode();
            }
        }

        $this->assertSame([], $serverErrors, implode("\n", $serverErrors));
    }
}
