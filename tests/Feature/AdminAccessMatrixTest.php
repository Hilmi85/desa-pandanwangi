<?php

namespace Tests\Feature;

use App\Admin\DatabaseBackupDumper;
use App\Models\AuditLog;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\StatisticCategory;
use App\Models\Tag;
use App\Models\User;
use App\Models\VillageOfficial;
use App\PublicSiteData;
use App\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessMatrixTest extends TestCase
{
    use LazilyRefreshDatabase;

    /** @return array<string, array{string}> */
    public static function superAdminRoutes(): array
    {
        return [
            'users' => ['/admin/pengguna'],
            'site settings' => ['/admin/pengaturan'],
            'navigation menu' => ['/admin/menu'],
            'audit log' => ['/admin/log'],
            'system maintenance' => ['/admin/sistem'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function adminKontenDeniedPermissions(): array
    {
        return [
            'user management' => ['users.manage'],
            'site settings' => ['settings.manage'],
            'navigation menu' => ['menus.manage'],
            'audit log' => ['audit.view'],
            'system maintenance' => ['backup.manage'],
            'permanent deletion' => ['posts.force_delete'],
            'message deletion' => ['messages.delete'],
        ];
    }

    #[DataProvider('superAdminRoutes')]
    public function test_admin_konten_receives_a_friendly_403_for_super_admin_routes(string $uri): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $response = $this->actingAs($adminKonten)->get($uri);

        $response->assertForbidden()
            ->assertSee('Anda tidak memiliki akses ke halaman ini')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_super_admin_can_create_and_download_a_private_backup(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->instance(DatabaseBackupDumper::class, new class implements DatabaseBackupDumper
        {
            public function dump(string $destination): void
            {
                file_put_contents($destination, '-- test database dump');
            }
        });
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('media/contoh.txt', 'contoh unggahan');

        $this->actingAs($superAdmin)->post(route('admin.system.backups.create'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Backup database dan berkas unggahan berhasil dibuat.');

        $backup = DB::table('backups_log')->sole();
        $this->assertSame('succeeded', $backup->status);
        $archivePath = Storage::disk('local')->path('backups/'.$backup->file_name);
        $this->assertFileExists($archivePath);

        $archive = new \ZipArchive;
        $this->assertTrue($archive->open($archivePath));
        $this->assertNotFalse($archive->locateName('database.sql'));
        $this->assertNotFalse($archive->locateName('uploads/media/contoh.txt'));
        $archive->close();

        $this->actingAs($superAdmin)->get(route('admin.system.backups.download', $backup->id))
            ->assertOk()
            ->assertDownload($backup->file_name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_downloaded']);
    }

    public function test_failed_backup_is_logged_without_exposing_process_errors(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->instance(DatabaseBackupDumper::class, new class implements DatabaseBackupDumper
        {
            public function dump(string $destination): void
            {
                throw new \RuntimeException('sensitive command output');
            }
        });
        Storage::fake('local');
        Storage::fake('public');

        $this->actingAs($superAdmin)->post(route('admin.system.backups.create'))
            ->assertRedirect()
            ->assertSessionHasErrors(['backup' => 'Backup gagal dibuat. Periksa konfigurasi dan coba lagi.']);

        $this->assertDatabaseHas('backups_log', [
            'status' => 'failed',
            'error_message' => 'Backup gagal. Periksa konfigurasi database dan ruang penyimpanan.',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_failed']);
        $this->assertStringNotContainsString('sensitive command output', session('errors')->first('backup'));
    }

    #[DataProvider('superAdminRoutes')]
    public function test_super_admin_can_open_super_admin_routes(string $uri): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($superAdmin)->get($uri)->assertOk();
    }

    public function test_system_dashboard_widgets_are_only_shown_to_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $this->actingAs($superAdmin)->get('/admin')->assertOk()->assertSee('Status sistem')->assertSee('Login gagal 24 jam terakhir');
        $this->actingAs($adminKonten)->get('/admin')->assertOk()->assertDontSee('Status sistem')->assertDontSee('Login gagal 24 jam terakhir');
    }

    public function test_super_admin_can_filter_view_diffs_and_export_audit_logs(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        AuditLog::query()->create([
            'user_id' => $superAdmin->id,
            'action' => 'post_updated',
            'entity_type' => 'Post',
            'entity_id' => 42,
            'description' => 'Berita diperbarui',
            'old_values' => ['title' => 'Judul lama'],
            'new_values' => ['title' => 'Judul baru'],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $date = now()->format('Y-m-d');

        $this->actingAs($superAdmin)->get('/admin/log?from_date='.$date.'&to_date='.$date.'&module=Post')
            ->assertOk()
            ->assertSee('Berita diperbarui')
            ->assertSee('Judul lama')
            ->assertSee('Judul baru');

        $this->actingAs($superAdmin)->get(route('admin.audit.export', ['from_date' => $date, 'to_date' => $date]))
            ->assertOk()
            ->assertDownload('log-aktivitas-'.$date.'-'.$date.'.csv');

        $this->actingAs($superAdmin)->get(route('admin.audit.export', ['from_date' => '2026-01-01', 'to_date' => '2026-04-02']))
            ->assertRedirect()
            ->assertSessionHasErrors('to_date');
    }

    #[DataProvider('adminKontenDeniedPermissions')]
    public function test_admin_konten_does_not_have_restricted_permissions(string $permission): void
    {
        $adminKonten = User::factory()->make(['role' => UserRole::AdminKonten]);

        $this->assertFalse($adminKonten->hasPermission($permission));
    }

    public function test_super_admin_has_every_configured_permission(): void
    {
        $superAdmin = User::factory()->make(['role' => UserRole::SuperAdmin]);

        foreach (array_keys(config('admin.permissions')) as $permission) {
            $this->assertTrue($superAdmin->hasPermission($permission), $permission);
        }
    }

    public function test_content_admin_can_manage_statistics_categories_tags_but_cannot_delete_used_items(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $unusedCategory = Category::query()->create(['type' => 'post', 'name' => 'Kategori kosong', 'slug' => 'kategori-kosong']);
        $usedCategory = Category::query()->create(['type' => 'post', 'name' => 'Kategori dipakai', 'slug' => 'kategori-dipakai']);
        $unusedTag = Tag::query()->create(['name' => 'Tag kosong', 'slug' => 'tag-kosong']);
        $usedTag = Tag::query()->create(['name' => 'Tag dipakai', 'slug' => 'tag-dipakai']);
        $post = Post::query()->create([
            'type' => 'news', 'title' => 'Berita berlabel', 'slug' => 'berita-berlabel',
            'content' => 'Isi berita.', 'status' => 'draft', 'category_id' => $usedCategory->id,
        ]);
        $post->tags()->attach($usedTag->id);

        $this->assertTrue($adminKonten->hasPermission('statistics.create'));
        $this->assertTrue($adminKonten->hasPermission('statistics.delete'));
        $this->actingAs($adminKonten)->delete('/admin/kategori/'.$unusedCategory->id)->assertRedirect();
        $this->actingAs($adminKonten)->delete('/admin/tag/'.$unusedTag->id)->assertRedirect();
        $this->actingAs($adminKonten)->delete('/admin/kategori/'.$usedCategory->id)->assertUnprocessable();
        $this->actingAs($adminKonten)->delete('/admin/tag/'.$usedTag->id)->assertUnprocessable();

        $this->assertDatabaseMissing('categories', ['id' => $unusedCategory->id]);
        $this->assertModelExists($usedCategory);
        $this->assertDatabaseMissing('tags', ['id' => $unusedTag->id]);
        $this->assertModelExists($usedTag);
    }

    public function test_content_admin_can_edit_statistic_grid_and_copy_a_year(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $category = StatisticCategory::query()->create(['name' => 'Jumlah Penduduk', 'slug' => 'jumlah-penduduk', 'chart_type' => 'bar', 'is_active' => true]);

        $this->actingAs($adminKonten)->get('/admin/statistik/'.$category->id.'/data')
            ->assertOk()
            ->assertSee('Jumlah Penduduk')
            ->assertSee('Tambah baris');

        $this->actingAs($adminKonten)->put('/admin/statistik/'.$category->id.'/data', [
            'year' => 2025,
            'items' => [
                ['label' => 'Laki-laki', 'value' => '120'],
                ['label' => 'Perempuan', 'value' => '130'],
            ],
        ])->assertRedirect(route('admin.statistics.data', ['category' => $category->id, 'year' => 2025]));

        $this->assertDatabaseHas('statistic_items', ['statistic_category_id' => $category->id, 'year' => 2025, 'label' => 'Laki-laki', 'value' => 120]);
        $this->actingAs($adminKonten)->post('/admin/statistik/'.$category->id.'/salin', [
            'source_year' => 2025,
            'target_year' => 2026,
        ])->assertRedirect(route('admin.statistics.data', ['category' => $category->id, 'year' => 2026]));

        $this->assertDatabaseCount('statistic_items', 4);
        $this->assertDatabaseHas('statistic_items', ['statistic_category_id' => $category->id, 'year' => 2026, 'label' => 'Perempuan', 'value' => 130]);
    }

    public function test_statistics_csv_import_requires_a_clean_preview_and_saves_all_rows(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $category = StatisticCategory::query()->create(['name' => 'Pendidikan', 'slug' => 'pendidikan', 'chart_type' => 'bar', 'is_active' => true]);
        $file = UploadedFile::fake()->createWithContent('pendidikan.csv', "label,value\nSD,250\nSMP,130\n");

        $this->actingAs($adminKonten)->post('/admin/statistik/'.$category->id.'/impor/pratinjau', [
            'year' => 2026,
            'file' => $file,
        ])->assertOk()->assertSee('2 baris siap disimpan');

        $this->actingAs($adminKonten)->post('/admin/statistik/'.$category->id.'/impor/simpan')
            ->assertRedirect(route('admin.statistics.data', ['category' => $category->id, 'year' => 2026]));
        $this->assertDatabaseCount('statistic_items', 2);

        $invalidFile = UploadedFile::fake()->createWithContent('salah.csv', "label,value\nSD,250\nSD,300\n");
        $this->actingAs($adminKonten)->post('/admin/statistik/'.$category->id.'/impor/pratinjau', [
            'year' => 2026,
            'file' => $invalidFile,
        ])->assertOk()->assertSee('nama data berulang');
        $this->actingAs($adminKonten)->post('/admin/statistik/'.$category->id.'/impor/simpan')->assertUnprocessable();
        $this->assertDatabaseCount('statistic_items', 2);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_konten_can_view_news_and_category_lists(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $this->actingAs($adminKonten)->get('/admin/berita')->assertOk()->assertSee('Berita');
    }

    public function test_trash_route_lists_trashed_posts(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $post = Post::query()->create([
            'type' => 'news',
            'title' => 'Berita yang sudah dihapus',
            'slug' => 'berita-yang-sudah-dihapus',
            'content' => 'Isi berita.',
            'status' => 'draft',
        ]);
        $post->delete();

        $response = $this->actingAs($adminKonten)->get('/admin/berita/sampah');

        $response->assertOk()->assertSee('Berita yang sudah dihapus');
    }

    public function test_super_admin_cannot_delete_a_category_that_is_in_use(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $category = Category::query()->create(['type' => 'post', 'name' => 'Kegiatan', 'slug' => 'kegiatan']);
        Post::query()->create([
            'type' => 'news',
            'title' => 'Gotong Royong',
            'slug' => 'gotong-royong',
            'content' => 'Isi berita.',
            'category_id' => $category->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($superAdmin)->delete('/admin/kategori/'.$category->id);

        $response->assertStatus(422)->assertSee('Kategori masih digunakan');
        $this->assertModelExists($category);
    }

    public function test_news_form_reports_required_fields_in_indonesian(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $response = $this->actingAs($adminKonten)->post('/admin/berita');

        $response->assertSessionHasErrors([
            'title' => 'Judul berita wajib diisi.',
            'content' => 'Isi berita wajib diisi.',
        ]);
    }

    public function test_village_profile_route_saves_village_information(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $response = $this->actingAs($adminKonten)->put('/admin/profil-desa', [
            'tab' => 'history',
            'history' => 'Desa Pandanwangi berdiri dari kerja bersama warga.',
        ]);

        $response->assertRedirect('/admin/profil-desa?tab=history');
        $this->assertDatabaseHas('village_profiles', [
            'singleton_key' => 'main',
            'history' => 'Desa Pandanwangi berdiri dari kerja bersama warga.',
        ]);
    }

    public function test_scheduler_publishes_due_static_pages(): void
    {
        $page = Page::query()->create([
            'title' => 'Informasi baru',
            'slug' => 'informasi-baru',
            'content' => 'Isi halaman.',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
        ]);

        Artisan::call('content:publish-scheduled');

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'status' => 'published']);
    }

    public function test_media_upload_stores_a_sanitized_image_and_webp_variants(): void
    {
        Storage::fake('public');
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $image = UploadedFile::fake()->image('warga.jpg', 240, 160);

        $response = $this->actingAs($adminKonten)->post('/admin/media', [
            'files' => [$image],
            'alt_text' => [0 => 'Warga mengikuti kegiatan desa'],
        ]);

        $response->assertRedirect();
        $media = Media::query()->sole();
        $this->assertSame('Warga mengikuti kegiatan desa', $media->alt_text);
        $this->assertNotEmpty($media->variants['thumbnail'] ?? null);
        $this->assertNotEmpty($media->variants['medium'] ?? null);
        Storage::disk('public')->assertExists($media->path);
        Storage::disk('public')->assertExists($media->variants['thumbnail']);
        Storage::disk('public')->assertExists($media->variants['medium']);
        Storage::disk('public')->assertExists($media->variants['webp']);
    }

    public function test_media_upload_rejects_an_image_without_alt_text(): void
    {
        Storage::fake('public');
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $image = UploadedFile::fake()->image('warga.jpg', 240, 160);

        $response = $this->actingAs($adminKonten)->post('/admin/media', ['files' => [$image]]);

        $response->assertSessionHasErrors(['alt_text.0' => 'Teks alternatif wajib diisi untuk setiap gambar.']);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_media_upload_rejects_double_extensions_and_removes_payloads_from_valid_images(): void
    {
        Storage::fake('public');
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $maliciousFile = UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php echo "not an image";');

        $this->actingAs($adminKonten)->post('/admin/media', [
            'files' => [$maliciousFile],
            'alt_text' => [0 => 'Berkas uji'],
        ])->assertSessionHasErrors(['files.0']);

        $spoofedPdf = UploadedFile::fake()->createWithContent('surat-palsu.pdf', '<?php echo "not a PDF";');
        $this->actingAs($adminKonten)->post('/admin/media', [
            'files' => [$spoofedPdf],
        ])->assertSessionHasErrors(['files.0']);

        $image = UploadedFile::fake()->image('foto-payload.jpg', 80, 60);
        file_put_contents($image->getPathname(), file_get_contents($image->getPathname()).'<?php echo "payload"; ?> GPSLatitude');
        $this->actingAs($adminKonten)->post('/admin/media', [
            'files' => [$image],
            'alt_text' => [0 => 'Foto aman setelah diproses'],
        ])->assertRedirect();

        $media = Media::query()->sole();
        $storedContents = Storage::disk('public')->get($media->path);
        $this->assertStringNotContainsString('<?php', $storedContents);
        $this->assertStringNotContainsString('GPSLatitude', $storedContents);
    }

    public function test_media_upload_rejects_images_with_excessive_pixel_dimensions_before_decoding(): void
    {
        Storage::fake('public');
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $image = UploadedFile::fake()->image('gambar-besar.png', 20, 20);
        $contents = file_get_contents($image->getPathname());
        $contents = substr_replace($contents, pack('N', 20_000), 16, 4);
        $contents = substr_replace($contents, pack('N', 20_000), 20, 4);
        file_put_contents($image->getPathname(), $contents);

        $this->actingAs($adminKonten)->post('/admin/media', [
            'files' => [$image],
            'alt_text' => [0 => 'Gambar dengan resolusi terlalu besar'],
        ])->assertSessionHasErrors([
            'files.0' => 'Resolusi gambar terlalu besar. Gunakan gambar maksimal 6.000 piksel per sisi dan 8 megapiksel.',
        ]);

        $this->assertDatabaseCount('media', 0);
    }

    public function test_admin_module_filters_reject_arrays_and_unlisted_sort_columns(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $this->actingAs($adminKonten)->get('/admin/berita?sort=title%20desc')
            ->assertRedirect()
            ->assertSessionHasErrors(['sort' => 'Kolom pengurutan tidak tersedia.']);

        $this->actingAs($adminKonten)->get('/admin/berita?category_id%5B%5D=1')
            ->assertRedirect()
            ->assertSessionHasErrors(['category_id']);
    }

    public function test_admin_budget_and_profile_tabs_reject_non_scalar_filters(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $budgetYear = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026', 'status' => 'draft']);

        $this->actingAs($adminKonten)->get('/admin/apbdes/'.$budgetYear->year.'?type%5B%5D=income')
            ->assertRedirect()
            ->assertSessionHasErrors(['type' => 'Jenis rincian APBDes tidak tersedia.']);

        $this->actingAs($adminKonten)->get('/admin/profil-desa?tab%5B%5D=history')
            ->assertRedirect()
            ->assertSessionHasErrors(['tab']);
    }

    public function test_content_admin_cannot_delete_media_uploaded_by_another_admin(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => UserRole::AdminKonten]);
        $otherAdmin = User::factory()->create(['role' => UserRole::AdminKonten]);
        $media = Media::query()->create([
            'original_name' => 'dokumen.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1200,
            'uploaded_by' => $owner->id,
        ]);
        Storage::disk('public')->put($media->path, 'PDF berkas uji');

        $mediaIndex = $this->actingAs($otherAdmin)->get('/admin/media')
            ->assertOk()
            ->assertSee('Hanya pengunggah atau Super Admin yang dapat mengubah berkas ini.')
            ->getContent();
        $this->assertStringNotContainsString(route('admin.media.update', $media), $mediaIndex);
        $this->assertStringNotContainsString(route('admin.media.destroy', $media), $mediaIndex);
        $this->actingAs($otherAdmin)->delete('/admin/media/'.$media->id)->assertForbidden();

        $this->assertModelExists($media);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_super_admin_can_change_another_users_role_and_the_change_is_audited(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $response = $this->actingAs($superAdmin)->patch('/admin/pengguna/'.$adminKonten->id.'/peran', ['role' => 'super_admin']);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $adminKonten->id, 'role' => 'super_admin']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user_role_changed', 'entity_id' => $adminKonten->id]);
    }

    public function test_super_admin_cannot_change_their_own_role(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($superAdmin)->patch('/admin/pengguna/'.$superAdmin->id.'/peran', ['role' => 'admin_konten']);

        $response->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id, 'role' => 'super_admin']);
    }

    public function test_budget_parent_totals_are_calculated_from_child_items(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $budgetYear = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $parent = BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'name' => 'Pendapatan Desa',
            'budget_amount' => 0,
            'realization_amount' => 0,
        ]);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/rincian', [
            'type' => 'income',
            'parent_id' => $parent->id,
            'name' => 'Pendapatan Asli Desa',
            'budget_amount' => 1250000,
            'realization_amount' => 1200000,
        ])->assertRedirect('/admin/apbdes/2026?type=income');

        $this->actingAs($adminKonten)->get('/admin/apbdes/2026?type=income')
            ->assertOk()
            ->assertSee('Rp1.250.000');
    }

    public function test_budget_structure_is_limited_to_three_levels(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $budgetYear = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $parent = BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'name' => 'Bagian utama',
            'budget_amount' => 0,
        ]);
        $child = BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'parent_id' => $parent->id,
            'name' => 'Sub-bagian',
            'budget_amount' => 0,
        ]);
        $grandchild = BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'parent_id' => $child->id,
            'name' => 'Uraian',
            'budget_amount' => 0,
        ]);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/rincian', [
            'type' => 'income',
            'parent_id' => $grandchild->id,
            'name' => 'Tingkat keempat',
            'budget_amount' => 1,
        ])->assertSessionHasErrors('parent_id');

        $this->assertDatabaseCount('budget_items', 3);
    }

    public function test_budget_structure_copy_resets_amounts_and_preserves_parent_relationships(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $source = BudgetYear::query()->create(['year' => 2025, 'title' => 'APBDes 2025']);
        $destination = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $parent = BudgetItem::query()->create([
            'budget_year_id' => $source->id,
            'type' => 'expense',
            'code' => '5',
            'name' => 'Belanja Desa',
            'budget_amount' => 5000000,
            'realization_amount' => 2500000,
        ]);
        BudgetItem::query()->create([
            'budget_year_id' => $source->id,
            'type' => 'expense',
            'parent_id' => $parent->id,
            'code' => '5.1',
            'name' => 'Belanja Pegawai',
            'budget_amount' => 3000000,
            'realization_amount' => 1000000,
        ]);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/salin-struktur', [
            'source_year_id' => $source->id,
        ])->assertRedirect('/admin/apbdes/2026');

        $copiedParent = BudgetYear::query()->findOrFail($destination->id)->items()->whereNull('parent_id')->sole();
        $copiedChild = $destination->items()->whereNotNull('parent_id')->sole();
        $this->assertSame('5', $copiedParent->code);
        $this->assertSame('5.1', $copiedChild->code);
        $this->assertSame($copiedParent->id, $copiedChild->parent_id);
        $this->assertSame('0.00', $copiedParent->budget_amount);
        $this->assertSame('0.00', $copiedChild->realization_amount);
    }

    public function test_budget_year_cannot_be_published_until_it_has_an_item(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->actingAs($superAdmin)->post('/admin/apbdes', [
            'year' => 2026,
            'title' => 'APBDes 2026',
            'intent' => 'draft',
        ])->assertRedirect('/admin/apbdes/2026');
        $budgetYear = BudgetYear::query()->where('year', 2026)->firstOrFail();

        $this->actingAs($superAdmin)->put('/admin/apbdes/'.$budgetYear->id, [
            'year' => 2026,
            'title' => 'APBDes 2026',
            'intent' => 'publish',
        ])->assertUnprocessable();

        BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'name' => 'Pendapatan desa',
            'budget_amount' => 100000,
        ]);

        $this->actingAs($superAdmin)->put('/admin/apbdes/'.$budgetYear->id, [
            'year' => 2026,
            'title' => 'APBDes 2026',
            'intent' => 'publish',
        ])->assertRedirect('/admin/apbdes/2026');

        $this->assertDatabaseHas('budget_years', ['id' => $budgetYear->id, 'status' => 'published']);
    }

    public function test_budget_item_urls_are_scoped_to_the_requested_year(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $firstYear = BudgetYear::query()->create(['year' => 2025, 'title' => 'APBDes 2025']);
        $secondYear = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $item = BudgetItem::query()->create([
            'budget_year_id' => $firstYear->id,
            'type' => 'income',
            'name' => 'Pendapatan desa',
            'budget_amount' => 100000,
        ]);

        $this->actingAs($adminKonten)->put('/admin/apbdes/2026/rincian/'.$item->id, [
            'type' => 'income',
            'name' => 'Ubah lintas tahun',
            'budget_amount' => 500000,
        ])->assertNotFound();

        $this->assertDatabaseHas('budget_items', ['id' => $item->id, 'budget_year_id' => $firstYear->id, 'name' => 'Pendapatan desa']);
        $this->assertModelExists($secondYear);
    }

    public function test_budget_csv_import_previews_then_saves_all_parented_rows(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $budgetYear = BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $csv = "type,parent_code,code,name,budget_amount,realization_amount\nincome,,4,PENDAPATAN,0,0\nincome,4,4.1,Pendapatan Asli Desa,1250000,1000000\n";
        $file = UploadedFile::fake()->createWithContent('rincian.csv', $csv);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/impor', ['file' => $file])
            ->assertOk()
            ->assertSee('Pratinjau impor APBDes 2026')
            ->assertSee('Rp1.250.000');
        $this->assertDatabaseCount('budget_items', 0);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/impor/simpan')
            ->assertRedirect('/admin/apbdes/2026');

        $this->assertDatabaseCount('budget_items', 2);
        $child = $budgetYear->items()->whereNotNull('parent_id')->sole();
        $this->assertSame('4.1', $child->code);
        $this->assertSame('PENDAPATAN', $child->parent->name);
    }

    public function test_budget_csv_import_does_not_save_partial_rows_when_a_row_has_an_error(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        BudgetYear::query()->create(['year' => 2026, 'title' => 'APBDes 2026']);
        $csv = "type,parent_code,code,name,budget_amount,realization_amount\nincome,,4,PENDAPATAN,0,0\nincome,9,4.1,Anak tanpa induk,100,0\n";
        $file = UploadedFile::fake()->createWithContent('rincian.csv', $csv);

        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/impor', ['file' => $file])
            ->assertOk()
            ->assertSee('Kode induk 9 tidak ditemukan di berkas.');

        $this->assertDatabaseCount('budget_items', 0);
        $this->actingAs($adminKonten)->post('/admin/apbdes/2026/impor/simpan')->assertUnprocessable();
        $this->assertDatabaseCount('budget_items', 0);
    }

    public function test_super_admin_can_save_menu_order_without_overwriting_ids(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $first = MenuItem::query()->create(['label' => 'Beranda', 'url' => '/', 'location' => 'header', 'sort_order' => 1]);
        $second = MenuItem::query()->create(['label' => 'Berita', 'url' => '/berita', 'location' => 'header', 'sort_order' => 2]);

        $this->actingAs($superAdmin)->post('/admin/menu/urutan', [
            'sort_order' => [$first->id => 2, $second->id => 1],
        ])->assertRedirect();

        $this->assertDatabaseHas('menu_items', ['id' => $first->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('menu_items', ['id' => $second->id, 'sort_order' => 1]);
    }

    public function test_menu_builder_links_published_pages_and_enforces_two_levels(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $parent = MenuItem::query()->create(['label' => 'Informasi', 'url' => '/profil', 'location' => 'header']);
        $page = Page::query()->create([
            'title' => 'Kebijakan Privasi',
            'slug' => 'kebijakan-privasi',
            'content' => 'Keterangan privasi.',
            'status' => 'published',
            'published_at' => now(),
            'show_in_menu' => true,
            'author_id' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin)->post('/admin/menu', [
            'label' => 'Kebijakan Privasi',
            'location' => 'header',
            'parent_id' => $parent->id,
            'destination_type' => 'page',
            'page_id' => $page->id,
            'target' => '_self',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHas('status', 'Menu berhasil ditambahkan.');

        $child = MenuItem::query()->where('label', 'Kebijakan Privasi')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('/halaman/kebijakan-privasi', $child->publicUrl());

        $this->actingAs($superAdmin)->post('/admin/menu', [
            'label' => 'Submenu terlalu dalam',
            'location' => 'header',
            'parent_id' => $child->id,
            'destination_type' => 'route',
            'route_name' => 'home',
            'target' => '_self',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('menu_items', 2);
    }

    public function test_restoring_default_menu_disables_custom_items_without_deleting_them(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $customMenu = MenuItem::query()->create(['label' => 'Layanan khusus', 'url' => '/khusus', 'location' => 'footer']);

        $this->actingAs($superAdmin)->post('/admin/menu/pulihkan-bawaan')
            ->assertRedirect()
            ->assertSessionHas('status', 'Menu bawaan dipulihkan. Menu tambahan tetap tersimpan dalam keadaan nonaktif.');

        $this->assertDatabaseHas('menu_items', ['id' => $customMenu->id, 'is_active' => false]);
        $this->assertDatabaseHas('menu_items', ['label' => 'Beranda', 'location' => 'header', 'is_active' => true]);
    }

    public function test_super_admin_can_update_validated_site_settings_and_service_hours(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $whatsapp = SiteSetting::query()->create(['group' => 'contact', 'key' => 'whatsapp', 'value' => '', 'type' => 'text']);
        $serviceHours = SiteSetting::query()->create(['group' => 'contact', 'key' => 'service_hours', 'value' => '{}', 'type' => 'json']);

        $this->assertSame('', app(PublicSiteData::class)->layoutData()['settings']['whatsapp']);
        $hours = array_fill_keys(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'], [
            'closed' => '1', 'open' => '', 'close' => '',
        ]);
        $hours['monday'] = ['closed' => '0', 'open' => '08:00', 'close' => '15:00'];

        $this->actingAs($superAdmin)->put('/admin/pengaturan', [
            'settings' => [
                $whatsapp->id => '0812 3456 7890',
                $serviceHours->id => $hours,
            ],
        ])->assertRedirect()->assertSessionHas('status', 'Pengaturan situs berhasil disimpan.');

        $this->assertDatabaseHas('site_settings', ['id' => $whatsapp->id, 'value' => '6281234567890']);
        $storedHours = json_decode((string) $serviceHours->fresh()->value, true);
        $this->assertSame(['closed' => false, 'open' => '08:00', 'close' => '15:00'], $storedHours['monday']);
        $this->assertSame(['closed' => true, 'open' => null, 'close' => null], $storedHours['sunday']);
        $this->assertSame('6281234567890', app(PublicSiteData::class)->layoutData()['settings']['whatsapp']);

        $this->actingAs($superAdmin)->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Kontak dan jam pelayanan')
            ->assertSee('Jam pelayanan setiap hari');
    }

    public function test_site_settings_reject_invalid_email_without_saving_other_values(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $email = SiteSetting::query()->create(['group' => 'contact', 'key' => 'email', 'value' => 'desa@example.test', 'type' => 'text']);

        $this->actingAs($superAdmin)->put('/admin/pengaturan', [
            'settings' => [$email->id => 'bukan-email'],
        ])->assertSessionHasErrors(['settings.'.$email->id => 'Isi Alamat email dengan alamat email yang benar.']);

        $this->assertDatabaseHas('site_settings', ['id' => $email->id, 'value' => 'desa@example.test']);
    }

    public function test_maintenance_mode_hides_public_pages_while_admin_stays_available(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        SiteSetting::query()->firstOrCreate(
            ['group' => 'appearance', 'key' => 'maintenance_mode'],
            ['value' => 'false', 'type' => 'bool'],
        );

        $this->actingAs($superAdmin)->post('/admin/sistem/pemeliharaan')
            ->assertRedirect()
            ->assertSessionHas('status', 'Mode pemeliharaan aktif. Website publik menampilkan pemberitahuan perbaikan.');

        $response = $this->get('/');
        $response->assertStatus(503)->assertSee('Sedang dalam perbaikan')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringStartsWith('<!doctype html>', $response->getContent());
        $this->get('/admin/login')->assertRedirect('/admin');

        $this->post('/admin/sistem/pemeliharaan')->assertRedirect();
        $this->get('/')->assertOk();
    }

    public function test_content_admin_cannot_edit_announcement_through_news_module_route(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $announcement = Post::query()->create([
            'type' => 'announcement',
            'title' => 'Pengumuman warga',
            'slug' => 'pengumuman-warga',
            'content' => 'Isi pengumuman.',
            'status' => 'draft',
        ]);

        $this->actingAs($adminKonten)->get('/admin/berita/'.$announcement->id.'/ubah')->assertNotFound();
        $this->actingAs($adminKonten)->delete('/admin/berita/'.$announcement->id)->assertNotFound();
        $this->assertModelExists($announcement);
    }

    public function test_official_cannot_become_their_own_manager(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $official = VillageOfficial::query()->create(['name' => 'Ani', 'position' => 'Kepala Seksi']);

        $this->actingAs($adminKonten)->put('/admin/perangkat-desa/'.$official->id, [
            'name' => 'Ani',
            'position' => 'Kepala Seksi',
            'parent_id' => $official->id,
        ])->assertSessionHasErrors(['parent_id' => 'Perangkat desa tidak dapat menjadi atasannya sendiri.']);

        $this->assertDatabaseHas('village_officials', ['id' => $official->id, 'parent_id' => null]);
    }

    public function test_event_end_time_cannot_precede_start_time(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $this->actingAs($adminKonten)->post('/admin/agenda', [
            'title' => 'Musyawarah desa',
            'description' => 'Pembahasan rencana kegiatan desa.',
            'start_at' => '2026-12-10T10:00',
            'end_at' => '2026-12-10T09:00',
            'intent' => 'draft',
        ])->assertSessionHasErrors(['end_at' => 'Waktu selesai tidak boleh lebih awal daripada waktu mulai.']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_news_cannot_exceed_three_published_featured_items(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        for ($index = 1; $index <= 3; $index++) {
            Post::query()->create([
                'type' => 'news',
                'title' => 'Berita unggulan '.$index,
                'slug' => 'berita-unggulan-'.$index,
                'content' => 'Isi berita.',
                'status' => 'published',
                'is_featured' => true,
            ]);
        }

        $this->actingAs($adminKonten)->post('/admin/berita', [
            'title' => 'Berita unggulan baru',
            'slug' => 'berita-unggulan-baru',
            'content' => 'Isi berita unggulan yang baru.',
            'is_featured' => '1',
            'intent' => 'publish',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('posts', 3);
    }

    public function test_public_document_requires_a_pdf_media_file(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $image = Media::query()->create([
            'original_name' => 'lambang.jpg',
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1500,
            'uploaded_by' => $adminKonten->id,
        ]);

        $this->actingAs($adminKonten)->post('/admin/dokumen', [
            'title' => 'Peraturan desa',
            'year' => 2026,
            'file_media_id' => $image->id,
            'intent' => 'draft',
        ])->assertSessionHasErrors(['file_media_id']);

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_rich_text_content_is_sanitized_and_only_youtube_nocookie_embeds_survive(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $content = '<p onclick="alert(1)">Isi aman</p><script>alert(2)</script><img src="x" onerror="alert(3)"><img src="https://evil.example/foto.jpg"><a href="javascript:alert(4)" onmouseover="alert(5)">tautan</a><svg onload="alert(6)"><script>alert(7)</script></svg><style>body{display:none}</style><iframe src="https://evil.example/embed/abcdefghijk"></iframe><iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk"></iframe>';

        $this->actingAs($adminKonten)->post('/admin/berita', [
            'title' => 'Berita sanitasi',
            'content' => $content,
            'intent' => 'draft',
        ])->assertRedirect();

        $savedContent = Post::query()->where('slug', 'berita-sanitasi')->value('content');
        $this->assertStringContainsString('Isi aman', $savedContent);
        $this->assertStringNotContainsString('<script', $savedContent);
        $this->assertStringNotContainsString('onclick', $savedContent);
        $this->assertStringNotContainsString('onerror', $savedContent);
        $this->assertStringNotContainsString('onmouseover', $savedContent);
        $this->assertStringNotContainsString('javascript:', $savedContent);
        $this->assertStringNotContainsString('<svg', $savedContent);
        $this->assertStringNotContainsString('<style', $savedContent);
        $this->assertStringNotContainsString('evil.example/foto.jpg', $savedContent);
        $this->assertStringNotContainsString('evil.example', $savedContent);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/abcdefghijk', $savedContent);
    }

    public function test_gallery_can_add_multiple_media_items_and_select_a_photo_cover(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $gallery = Gallery::query()->create(['title' => 'Kegiatan Warga', 'slug' => 'kegiatan-warga']);
        $firstPhoto = Media::query()->create([
            'original_name' => 'kerja-bakti-1.jpg', 'extension' => 'jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1200,
            'alt_text' => 'Warga membersihkan jalan', 'uploaded_by' => $adminKonten->id,
        ]);
        $secondPhoto = Media::query()->create([
            'original_name' => 'kerja-bakti-2.jpg', 'extension' => 'jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1300,
            'alt_text' => 'Warga menanam pohon', 'uploaded_by' => $adminKonten->id,
        ]);

        $this->actingAs($adminKonten)->post('/admin/galeri/'.$gallery->id.'/foto', [
            'media_ids' => [$firstPhoto->id, $secondPhoto->id],
            'captions' => [$firstPhoto->id => 'Membersihkan jalan', $secondPhoto->id => 'Menanam pohon'],
        ])->assertRedirect();

        $this->assertDatabaseCount('gallery_items', 2);
        $photo = GalleryItem::query()->where('media_id', $secondPhoto->id)->sole();
        $this->actingAs($adminKonten)->post('/admin/galeri/'.$gallery->id.'/sampul/'.$photo->id)->assertRedirect();

        $this->assertDatabaseHas('galleries', ['id' => $gallery->id, 'cover_media_id' => $secondPhoto->id]);
        $this->actingAs($adminKonten)->get('/admin/galeri/'.$gallery->id.'/kelola')->assertOk()->assertSee('Menanam pohon');
    }

    public function test_gallery_video_accepts_only_supported_youtube_links(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $gallery = Gallery::query()->create(['title' => 'Rapat Desa', 'slug' => 'rapat-desa']);

        $this->actingAs($adminKonten)->post('/admin/galeri/'.$gallery->id.'/video', [
            'video_url' => 'https://youtu.be/abcdefghijk',
            'caption' => 'Sambutan kepala desa',
        ])->assertRedirect();

        $this->assertDatabaseHas('gallery_items', [
            'gallery_id' => $gallery->id,
            'type' => 'video',
            'video_url' => 'https://youtu.be/abcdefghijk',
        ]);
        $this->actingAs($adminKonten)->post('/admin/galeri/'.$gallery->id.'/video', [
            'video_url' => 'https://example.com/video/abcdefghijk',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('gallery_items', 1);
    }

    public function test_gallery_item_endpoints_are_scoped_to_the_album(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);
        $firstGallery = Gallery::query()->create(['title' => 'Album Satu', 'slug' => 'album-satu']);
        $secondGallery = Gallery::query()->create(['title' => 'Album Dua', 'slug' => 'album-dua']);
        $item = $firstGallery->items()->create(['type' => 'video', 'video_url' => 'https://youtu.be/abcdefghijk']);

        $this->actingAs($adminKonten)->delete('/admin/galeri/'.$secondGallery->id.'/isi/'.$item->id)->assertNotFound();
        $this->assertModelExists($item);
    }

    public function test_service_form_saves_ordered_requirements_and_steps(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $response = $this->actingAs($adminKonten)->post('/admin/layanan', [
            'name' => 'Surat Keterangan Domisili',
            'short_description' => 'Pengurusan surat domisili.',
            'whatsapp_template' => 'Saya ingin mengurus {service_name}.',
            'requirements' => [
                ['requirement' => 'Kartu keluarga', 'is_required' => '1'],
                ['requirement' => 'Surat pengantar RT'],
            ],
            'steps' => [
                ['title' => 'Minta surat pengantar', 'description' => 'Hubungi ketua RT.'],
                ['title' => 'Datang ke kantor desa', 'description' => 'Bawa persyaratan.'],
            ],
            'intent' => 'draft',
        ]);

        $response->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Data berhasil disimpan.');

        $this->assertDatabaseHas('services', ['name' => 'Surat Keterangan Domisili']);

        $service = Service::query()->where('name', 'Surat Keterangan Domisili')->firstOrFail();
        $this->assertSame(['Kartu keluarga', 'Surat pengantar RT'], $service->requirements()->pluck('requirement')->all());
        $this->assertSame([1, 2], $service->steps()->pluck('step_number')->all());
        $this->assertSame(['Minta surat pengantar', 'Datang ke kantor desa'], $service->steps()->pluck('title')->all());

        $this->actingAs($adminKonten)->get('/admin/layanan/'.$service->id.'/ubah')
            ->assertOk()
            ->assertSee('data-service-repeater')
            ->assertSee('data-whatsapp-preview');
    }

    public function test_service_repeater_rejects_an_incomplete_used_row(): void
    {
        $adminKonten = User::factory()->create(['role' => UserRole::AdminKonten]);

        $this->actingAs($adminKonten)->post('/admin/layanan', [
            'name' => 'Surat Keterangan',
            'steps' => [['title' => '', 'description' => 'Isi langkah tanpa judul']],
            'intent' => 'draft',
        ])->assertSessionHasErrors(['steps.0.title' => 'Judul langkah wajib diisi bila baris ini digunakan.']);

        $this->assertDatabaseCount('services', 0);
    }
}
