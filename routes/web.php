<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBudgetController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminGalleryController;
use App\Http\Controllers\Admin\AdminModuleController;
use App\Http\Controllers\Admin\AdminStatisticsController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Admin\AdminUtilityController;
use App\Http\Controllers\Admin\AdminVillageProfileController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PotentialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TransparencyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

if (app()->environment(['local', 'testing'])) {
    Route::view('/styleguide', 'public.halaman.styleguide')->name('styleguide');
}

Route::prefix('profil')->name('profile.')->group(function (): void {
    Route::get('/', [ProfileController::class, 'index'])->defaults('section', 'overview')->name('index');
    Route::get('/dusun/{slug}', [ProfileController::class, 'dusun'])->name('hamlet.show');
    Route::get('/{section}', [ProfileController::class, 'index'])
        ->where('section', 'sejarah|visi-misi|geografis|demografi|pemerintahan|dusun')
        ->name('section');
});

Route::get('/berita', [NewsController::class, 'index'])->name('news.index');
Route::get('/berita/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/pengumuman/{slug}', [AnnouncementController::class, 'show'])->name('announcements.show');
Route::get('/agenda', [EventController::class, 'index'])->name('agenda.index');
Route::get('/agenda/{slug}/kalender.ics', [EventController::class, 'calendar'])->name('agenda.calendar');
Route::get('/agenda/{slug}', [EventController::class, 'show'])->name('agenda.show');
Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
Route::get('/layanan/{slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/potensi', [PotentialController::class, 'index'])->name('potentials.index');
Route::get('/potensi/{slug}', [PotentialController::class, 'show'])->name('potentials.show');

Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/galeri/{slug}', [GalleryController::class, 'show'])->name('gallery.show');

Route::get('/transparansi', [TransparencyController::class, 'index'])->name('transparency.index');
Route::get('/transparansi/apbdes', [TransparencyController::class, 'apbdes'])->name('budget.index');
Route::get('/transparansi/apbdes/{year}', [TransparencyController::class, 'apbdes'])
    ->where('year', '20\d{2}')
    ->name('budget.year');
Route::get('/transparansi/apbdes/{year}/csv', [TransparencyController::class, 'csv'])
    ->where('year', '20\d{2}')
    ->name('budget.csv');
Route::get('/transparansi/dokumen', [DocumentController::class, 'index'])->name('documents.index');
Route::get('/transparansi/dokumen/{slug}', [DocumentController::class, 'show'])->name('documents.show');
Route::get('/transparansi/dokumen/{slug}/unduh', [DocumentController::class, 'download'])->name('documents.download');
Route::get('/transparansi/dokumen/{slug}/lihat', [DocumentController::class, 'preview'])->name('documents.preview');
Route::get('/transparansi/{year}', [TransparencyController::class, 'apbdes'])
    ->where('year', '20\d{2}')
    ->name('transparency.year');

Route::get('/statistik', [StatisticsController::class, 'index'])->name('statistics');
Route::get('/statistik.csv', [StatisticsController::class, 'csv'])->name('statistics.csv');
Route::get('/kontak', [ContactController::class, 'index'])->name('contact');
Route::post('/kontak', [ContactController::class, 'submit'])->middleware('throttle:5,1')->name('contact.submit');
Route::get('/cari/saran', [SearchController::class, 'suggestions'])->middleware('throttle:60,1')->name('search.suggestions');
Route::get('/cari', [SearchController::class, 'index'])->middleware('throttle:30,1')->name('search');
Route::get('/peta-situs', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap.xml', [SitemapController::class, 'xml'])->name('sitemap.xml');
Route::get('/robots.txt', static fn () => response("User-agent: *\nAllow: /\nSitemap: ".route('sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');
Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
Route::get('/halaman/{slug}', [PageController::class, 'show'])->name('pages.show');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('admin.headers')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
        Route::get('/lupa-password', [AdminAuthController::class, 'forgot'])->name('password.forgot');
        Route::post('/lupa-password', [AdminAuthController::class, 'sendResetLink'])->middleware('throttle:admin-password-reset')->name('password.email');
        Route::get('/reset-password/{token}', [AdminAuthController::class, 'resetForm'])->name('password.reset.edit');
        Route::post('/reset-password/{token}', [AdminAuthController::class, 'reset'])->middleware('throttle:admin-password-reset')->name('password.reset.update');

        Route::middleware(['auth', 'admin.session'])->group(function (): void {
            Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
            Route::post('/sesi/lanjutkan', static fn () => response()->noContent())->name('session.extend');
            Route::get('/ganti-password-awal', [AdminAuthController::class, 'firstPasswordForm'])->name('password.first.edit');
            Route::put('/ganti-password-awal', [AdminAuthController::class, 'firstPassword'])->name('password.first.update');

            Route::middleware('admin.password')->group(function (): void {
                Route::get('/', AdminDashboardController::class)->middleware('admin.permission:dashboard.view')->name('dashboard');
                Route::get('/profil-saya', [AdminAccountController::class, 'edit'])->middleware('admin.permission:account.view')->name('profile.edit');
                Route::put('/profil-saya', [AdminAccountController::class, 'update'])->middleware('admin.permission:account.update')->name('profile.update');
                Route::get('/profil-desa', [AdminVillageProfileController::class, 'edit'])->middleware('admin.permission:profile.view')->name('village-profile.edit');
                Route::put('/profil-desa', [AdminVillageProfileController::class, 'update'])->middleware('admin.permission:profile.update')->name('village-profile.update');
                Route::get('/ganti-kata-sandi', fn () => view('admin.change-password', ['firstLogin' => false]))->middleware('admin.permission:account.view')->name('password.edit');
                Route::put('/ganti-kata-sandi', [AdminAuthController::class, 'updatePassword'])->middleware('admin.permission:account.update')->name('password.update');

                Route::get('/pengaturan', [AdminUtilityController::class, 'settings'])->middleware('admin.permission:settings.manage')->name('settings.edit');
                Route::put('/pengaturan', [AdminUtilityController::class, 'saveSettings'])->middleware('admin.permission:settings.manage')->name('settings.update');
                Route::get('/menu', [AdminUtilityController::class, 'menu'])->middleware('admin.permission:menus.manage')->name('menu.index');
                Route::post('/menu/urutan', [AdminUtilityController::class, 'saveMenu'])->middleware('admin.permission:menus.manage')->name('menu.update');
                Route::post('/menu', [AdminUtilityController::class, 'createMenuItem'])->middleware('admin.permission:menus.manage')->name('menu.items.store');
                Route::put('/menu/{menuItem}', [AdminUtilityController::class, 'updateMenuItem'])->middleware('admin.permission:menus.manage')->whereNumber('menuItem')->name('menu.items.update');
                Route::delete('/menu/{menuItem}', [AdminUtilityController::class, 'deleteMenuItem'])->middleware('admin.permission:menus.manage')->whereNumber('menuItem')->name('menu.items.destroy');
                Route::post('/menu/pulihkan-bawaan', [AdminUtilityController::class, 'restoreDefaultMenu'])->middleware('admin.permission:menus.manage')->name('menu.restore-default');
                Route::get('/media', [AdminUtilityController::class, 'media'])->middleware(['admin.permission:media.view', 'throttle:60,1'])->name('media.index');
                Route::post('/media', [AdminUtilityController::class, 'uploadMedia'])->middleware(['admin.permission:media.create', 'throttle:30,1'])->name('media.store');
                Route::patch('/media/{media}', [AdminUtilityController::class, 'updateMedia'])->middleware('admin.permission:media.update')->name('media.update');
                Route::delete('/media/{media}', [AdminUtilityController::class, 'deleteMedia'])->middleware('admin.permission:media.delete')->name('media.destroy');
                Route::get('/pesan', [AdminUtilityController::class, 'messages'])->middleware('admin.permission:messages.view')->name('messages.index');
                Route::post('/pesan/{message}/dibaca', [AdminUtilityController::class, 'readMessage'])->middleware('admin.permission:messages.update')->name('messages.read');
                Route::get('/pengguna', [AdminUtilityController::class, 'users'])->middleware('admin.permission:users.manage')->name('users.index');
                Route::post('/pengguna', [AdminUtilityController::class, 'createUser'])->middleware('admin.permission:users.manage')->name('users.store');
                Route::patch('/pengguna/{user}/peran', [AdminUtilityController::class, 'changeUserRole'])->middleware('admin.permission:users.manage')->name('users.role');
                Route::patch('/pengguna/{user}/status', [AdminUtilityController::class, 'toggleUser'])->middleware('admin.permission:users.manage')->name('users.status');
                Route::post('/pengguna/{user}/buka-kunci', [AdminUtilityController::class, 'unlockUser'])->middleware('admin.permission:users.manage')->name('users.unlock');
                Route::post('/pengguna/{user}/reset-password', [AdminUtilityController::class, 'resetUserPassword'])->middleware('admin.permission:users.manage')->name('users.password.reset');
                Route::delete('/pengguna/{user}', [AdminUtilityController::class, 'deleteUser'])->middleware('admin.permission:users.manage')->name('users.destroy');
                Route::get('/log/ekspor', [AdminUtilityController::class, 'exportAudit'])->middleware(['admin.permission:audit.view', 'throttle:10,1'])->name('audit.export');
                Route::get('/log', [AdminUtilityController::class, 'audit'])->middleware(['admin.permission:audit.view', 'throttle:60,1'])->name('audit.index');
                Route::get('/sistem', [AdminSystemController::class, 'index'])->middleware('admin.permission:backup.manage')->name('system.index');
                Route::post('/sistem/backup', [AdminSystemController::class, 'create'])->middleware(['admin.permission:backup.manage', 'throttle:5,1'])->name('system.backups.create');
                Route::get('/sistem/backup/{backup}', [AdminSystemController::class, 'download'])->middleware('admin.permission:backup.manage')->whereNumber('backup')->name('system.backups.download');
                Route::post('/sistem/cache', [AdminSystemController::class, 'clearCache'])->middleware('admin.permission:backup.manage')->name('system.cache');
                Route::post('/sistem/pemeliharaan', [AdminSystemController::class, 'toggleMaintenanceMode'])->middleware('admin.permission:backup.manage')->name('system.maintenance');
                Route::get('/panduan', [AdminUtilityController::class, 'guide'])->middleware('admin.permission:guide.view')->name('guide');

                Route::get('/statistik/template.csv', [AdminStatisticsController::class, 'csvTemplate'])->middleware('admin.permission:statistics.view')->name('statistics.template');
                Route::get('/statistik/{category}/data', [AdminStatisticsController::class, 'show'])->middleware('admin.permission:statistics.view')->whereNumber('category')->name('statistics.data');
                Route::put('/statistik/{category}/data', [AdminStatisticsController::class, 'update'])->middleware('admin.permission:statistics.update')->whereNumber('category')->name('statistics.data.update');
                Route::post('/statistik/{category}/salin', [AdminStatisticsController::class, 'copyPreviousYear'])->middleware('admin.permission:statistics.update')->whereNumber('category')->name('statistics.data.copy');
                Route::post('/statistik/{category}/impor/pratinjau', [AdminStatisticsController::class, 'previewImport'])->middleware(['admin.permission:statistics.update', 'throttle:10,1'])->whereNumber('category')->name('statistics.data.import.preview');
                Route::post('/statistik/{category}/impor/simpan', [AdminStatisticsController::class, 'saveImport'])->middleware(['admin.permission:statistics.update', 'throttle:10,1'])->whereNumber('category')->name('statistics.data.import.save');

                Route::get('/galeri/{gallery}/kelola', [AdminGalleryController::class, 'show'])->middleware('admin.permission:galleries.update')->where('gallery', '[0-9]+')->name('gallery.manage');
                Route::post('/galeri/{gallery}/foto', [AdminGalleryController::class, 'storePhotos'])->middleware('admin.permission:galleries.update')->where('gallery', '[0-9]+')->name('gallery.photos.store');
                Route::post('/galeri/{gallery}/video', [AdminGalleryController::class, 'storeVideo'])->middleware('admin.permission:galleries.update')->where('gallery', '[0-9]+')->name('gallery.videos.store');
                Route::patch('/galeri/{gallery}/isi/{galleryItem}', [AdminGalleryController::class, 'updateItem'])->middleware('admin.permission:galleries.update')->where(['gallery' => '[0-9]+', 'galleryItem' => '[0-9]+'])->name('gallery.items.update');
                Route::post('/galeri/{gallery}/urutan', [AdminGalleryController::class, 'reorder'])->middleware('admin.permission:galleries.update')->where('gallery', '[0-9]+')->name('gallery.reorder');
                Route::post('/galeri/{gallery}/sampul/{galleryItem}', [AdminGalleryController::class, 'setCover'])->middleware('admin.permission:galleries.update')->where(['gallery' => '[0-9]+', 'galleryItem' => '[0-9]+'])->name('gallery.cover');
                Route::delete('/galeri/{gallery}/isi/{galleryItem}', [AdminGalleryController::class, 'destroyItem'])->middleware('admin.permission:galleries.delete')->where(['gallery' => '[0-9]+', 'galleryItem' => '[0-9]+'])->name('gallery.items.destroy');
                Route::delete('/galeri/{gallery}/isi', [AdminGalleryController::class, 'destroySelected'])->middleware('admin.permission:galleries.delete')->where('gallery', '[0-9]+')->name('gallery.items.destroy-selected');

                Route::get('/apbdes/template.csv', [AdminBudgetController::class, 'csvTemplate'])->middleware('admin.permission:budget_years.view')->name('budget.template');
                Route::get('/apbdes/{year}', [AdminBudgetController::class, 'show'])->middleware('admin.permission:budget_years.view')->where('year', '20\d{2}')->name('budget.show');
                Route::post('/apbdes/{year}/impor', [AdminBudgetController::class, 'previewImport'])->middleware(['admin.permission:budget_years.create', 'throttle:10,1'])->where('year', '20\d{2}')->name('budget.import.preview');
                Route::post('/apbdes/{year}/impor/simpan', [AdminBudgetController::class, 'saveImport'])->middleware(['admin.permission:budget_years.create', 'throttle:10,1'])->where('year', '20\d{2}')->name('budget.import.save');
                Route::post('/apbdes/{year}/rincian', [AdminBudgetController::class, 'storeItem'])->middleware('admin.permission:budget_years.create')->where('year', '20\d{2}')->name('budget.items.store');
                Route::put('/apbdes/{year}/rincian/{item}', [AdminBudgetController::class, 'updateItem'])->middleware('admin.permission:budget_years.update')->where(['year' => '20\d{2}', 'item' => '[0-9]+'])->name('budget.items.update');
                Route::delete('/apbdes/{year}/rincian/{item}', [AdminBudgetController::class, 'destroyItem'])->middleware('admin.permission:budget_years.delete')->where(['year' => '20\d{2}', 'item' => '[0-9]+'])->name('budget.items.destroy');
                Route::post('/apbdes/{year}/salin-struktur', [AdminBudgetController::class, 'copyStructure'])->middleware('admin.permission:budget_years.create')->where('year', '20\d{2}')->name('budget.copy-structure');

                $modules = implode('|', array_map(fn (string $key): string => preg_quote($key, '/'), array_keys(config('admin.modules', []))));
                Route::get('/{module}/sampah', [AdminModuleController::class, 'index'])->middleware(['admin.permission:module', 'throttle:60,1'])->where('module', $modules)->name('modules.trash');
                Route::post('/{module}/{item}/pulihkan', [AdminModuleController::class, 'restore'])->middleware('admin.permission:module')->where(['module' => $modules, 'item' => '[0-9]+'])->name('modules.restore');
                Route::delete('/{module}/{item}/permanen', [AdminModuleController::class, 'forceDestroy'])->middleware('admin.permission:module')->where(['module' => $modules, 'item' => '[0-9]+'])->name('modules.force-delete');
                Route::get('/{module}', [AdminModuleController::class, 'index'])->middleware(['admin.permission:module', 'throttle:60,1'])->where('module', $modules)->name('modules.index');
                Route::get('/{module}/buat', [AdminModuleController::class, 'create'])->middleware('admin.permission:module')->where('module', $modules)->name('modules.create');
                Route::post('/{module}', [AdminModuleController::class, 'store'])->middleware('admin.permission:module')->where('module', $modules)->name('modules.store');
                Route::get('/{module}/{item}/ubah', [AdminModuleController::class, 'edit'])->middleware('admin.permission:module')->where(['module' => $modules, 'item' => '[0-9]+'])->name('modules.edit');
                Route::put('/{module}/{item}', [AdminModuleController::class, 'update'])->middleware('admin.permission:module')->where(['module' => $modules, 'item' => '[0-9]+'])->name('modules.update');
                Route::delete('/{module}/{item}', [AdminModuleController::class, 'destroy'])->middleware('admin.permission:module')->where(['module' => $modules, 'item' => '[0-9]+'])->name('modules.destroy');
            });
        });
    });
});
