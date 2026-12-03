<?php

namespace Tests\Feature;

use App\Models\BudgetYear;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\StatisticCategory;
use App\Models\User;
use App\UserRole;
use Database\Seeders\VillageWebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('desa.super_admin', [
            'name' => 'Task 6 Smoke Admin',
            'email' => 'task6-smoke@example.invalid',
            'username' => 'task6-smoke-admin',
            'password' => 'Task6SmokeTestOnly-2026!',
        ]);
        config()->set('desa.seed_demo', true);
        $this->seed(VillageWebsiteSeeder::class);
    }

    public function test_seeded_public_get_routes_do_not_return_server_errors(): void
    {
        $routes = [
            '/', '/profil', '/profil/sejarah', '/profil/visi-misi', '/profil/geografis', '/profil/demografi',
            '/profil/pemerintahan', '/profil/dusun', '/berita', '/berita/task6-missing', '/pengumuman',
            '/pengumuman/task6-missing', '/agenda', '/agenda/task6-missing', '/agenda/task6-missing/kalender.ics',
            '/galeri', '/galeri/task6-missing', '/transparansi', '/transparansi/apbdes', '/transparansi/apbdes/2026',
            '/transparansi/2026', '/transparansi/dokumen', '/transparansi/dokumen/task6-missing',
            '/transparansi/dokumen/task6-missing/lihat', '/transparansi/dokumen/task6-missing/unduh',
            '/layanan', '/layanan/task6-missing', '/potensi', '/potensi/task6-missing', '/statistik',
            '/statistik.csv', '/kontak', '/cari?q=pandanwangi', '/cari/saran?q=pandanwangi', '/peta-situs',
            '/sitemap.xml', '/robots.txt', '/kebijakan-privasi', '/halaman/task6-missing', '/styleguide',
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

    public function test_super_admin_get_routes_and_module_forms_do_not_return_server_errors(): void
    {
        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $superAdmin->forceFill(['must_change_password' => false])->save();
        $year = BudgetYear::query()->firstOrFail()->year;
        $category = StatisticCategory::query()->firstOrFail();
        $gallery = Gallery::query()->firstOrFail();
        $date = now()->format('Y-m-d');
        $routes = [
            '/admin', '/admin/login', '/admin/lupa-password', '/admin/reset-password/task6-invalid-token',
            '/admin/ganti-password-awal', '/admin/ganti-kata-sandi', '/admin/profil-saya', '/admin/profil-desa',
            '/admin/pengaturan', '/admin/menu', '/admin/media', '/admin/pesan', '/admin/pengguna', '/admin/log',
            '/admin/log/ekspor?from_date='.$date.'&to_date='.$date, '/admin/sistem', '/admin/panduan',
            '/admin/apbdes/template.csv', '/admin/apbdes/'.$year, '/admin/statistik/template.csv',
            '/admin/statistik/'.$category->id.'/data', '/admin/galeri/'.$gallery->id.'/kelola',
            '/admin/sistem/backup/999999', '/admin/berita/999999/ubah', '/admin/berita/sampah',
        ];
        foreach (config('admin.modules') as $module => $definition) {
            $routes[] = '/admin/'.$module;
            $routes[] = '/admin/'.$module.'/buat';

            $record = $definition['model']::query()
                ->when($definition['scope'] ?? [], function ($query, array $scope): void {
                    foreach ($scope as $column => $value) {
                        $query->where($column, $value);
                    }
                })
                ->first();

            if ($record !== null) {
                $routes[] = '/admin/'.$module.'/'.$record->getKey().'/ubah';
            }
        }
        $serverErrors = [];

        $this->actingAs($superAdmin);
        foreach ($routes as $uri) {
            $response = $this->get($uri);
            if ($response->getStatusCode() >= 500) {
                $serverErrors[] = $uri.' returned '.$response->getStatusCode();
            }
        }

        $this->assertSame([], $serverErrors, implode("\n", $serverErrors));
    }

    public function test_search_and_autocomplete_return_published_content_only(): void
    {
        Post::query()->create([
            'type' => 'news',
            'title' => 'Pandanwangi melayani warga',
            'slug' => 'pandanwangi-melayani-warga',
            'excerpt' => 'Informasi Pandanwangi untuk warga.',
            'content' => '<p>Informasi layanan yang telah diterbitkan.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Post::query()->create([
            'type' => 'news',
            'title' => 'Pandanwangi draf internal rahasia',
            'slug' => 'pandanwangi-draf-internal-rahasia',
            'excerpt' => 'Isi draf internal.',
            'content' => '<p>Jangan tampilkan draf ini.</p>',
            'status' => 'draft',
        ]);

        $this->get('/cari?q=Pandanwangi')
            ->assertOk()
            ->assertSee('Pandanwangi melayani warga')
            ->assertDontSee('Pandanwangi draf internal rahasia');

        $this->getJson('/cari/saran?q=Pandanwangi')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Pandanwangi melayani warga'])
            ->assertJsonMissing(['title' => 'Pandanwangi draf internal rahasia']);
    }

    public function test_public_search_treats_full_text_operators_as_plain_separators(): void
    {
        Post::query()->create([
            'type' => 'news',
            'title' => 'Gotong Royong Warga',
            'slug' => 'gotong-royong-warga',
            'excerpt' => 'Kegiatan gotong royong desa.',
            'content' => '<p>Warga membersihkan lingkungan bersama.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/cari?q=%2BGotong%20-Royong')
            ->assertOk()
            ->assertSee('Gotong Royong Warga');

        $this->get('/cari?q=%25_%25')->assertOk()->assertDontSee('Gotong Royong Warga');
        $this->getJson('/cari/saran?q=%25_%25')->assertOk()->assertJsonCount(0);
    }

    public function test_public_search_rejects_non_scalar_and_oversized_query_parameters(): void
    {
        $this->get('/cari?q%5Bkata%5D=berita')
            ->assertRedirect()
            ->assertSessionHasErrors(['q' => 'Kata pencarian harus berupa teks.']);

        $this->getJson('/cari/saran?q='.str_repeat('a', 121))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_public_listing_filters_reject_non_scalar_values(): void
    {
        $this->get('/berita?q%5Bkata%5D=berita')->assertRedirect()->assertSessionHasErrors(['q']);
        $this->get('/agenda?bulan%5B%5D=2026-12')->assertRedirect()->assertSessionHasErrors(['bulan']);
        $this->get('/galeri?tahun%5B%5D=2026')->assertRedirect()->assertSessionHasErrors(['tahun']);
        $this->get('/transparansi/dokumen?tahun%5B%5D=2026')->assertRedirect()->assertSessionHasErrors(['tahun']);
        $this->get('/statistik?tahun%5B%5D=2026')->assertRedirect()->assertSessionHasErrors(['tahun']);
    }

    public function test_seeded_privacy_policy_describes_current_contact_and_visit_data_practices(): void
    {
        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Statistik kunjungan dicatat secara agregat.')
            ->assertSee('website belum menyediakan formulir kontak.')
            ->assertDontSee('Jika formulir kontak diaktifkan di kemudian hari');
    }

    public function test_every_registered_get_route_avoids_server_errors(): void
    {
        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $superAdmin->forceFill(['must_change_password' => false])->save();
        $routeParameters = [
            'section' => 'sejarah',
            'slug' => 'task6-route-smoke-missing',
            'year' => (string) BudgetYear::query()->firstOrFail()->year,
            'module' => 'berita',
            'category' => (string) StatisticCategory::query()->firstOrFail()->id,
            'gallery' => (string) Gallery::query()->firstOrFail()->id,
            'galleryItem' => '999999',
            'item' => '999999',
            'user' => (string) $superAdmin->id,
            'message' => '999999',
            'media' => '999999',
            'menuItem' => '999999',
            'backup' => '999999',
            'token' => 'invalid-task6-token',
        ];
        $serverErrors = [];
        $this->actingAs($superAdmin);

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
