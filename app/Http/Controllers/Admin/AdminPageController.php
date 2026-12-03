<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AdminPageController extends Controller
{
    public function login(): View
    {
        return view('admin.login');
    }

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'navigation' => $this->modules(),
        ]);
    }

    public function module(string $module): View
    {
        return view('admin.module', [
            'moduleKey' => $module,
            'module' => $this->getModule($module),
            'navigation' => $this->modules(),
        ]);
    }

    public function create(string $module): View
    {
        $definition = $this->getModule($module);

        abort_unless($definition['supportsForms'], 404);

        return view('admin.form', [
            'moduleKey' => $module,
            'module' => $definition,
            'mode' => 'Tambah',
            'item' => null,
            'navigation' => $this->modules(),
        ]);
    }

    public function edit(string $module, string $item): View
    {
        $definition = $this->getModule($module);

        abort_unless($definition['supportsForms'], 404);

        return view('admin.form', [
            'moduleKey' => $module,
            'module' => $definition,
            'mode' => 'Edit',
            'item' => $item,
            'navigation' => $this->modules(),
        ]);
    }

    private function getModule(string $module): array
    {
        $modules = $this->modules();

        abort_unless(array_key_exists($module, $modules), 404);

        return $modules[$module];
    }

    private function modules(): array
    {
        return [
            'berita' => [
                'title' => 'Berita',
                'description' => 'Kelola berita desa, kategori, tag, thumbnail, dan jadwal publikasi.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Judul', 'Ringkasan', 'Isi berita', 'Kategori', 'Tag', 'Thumbnail', 'Status publikasi'],
            ],
            'pengumuman' => [
                'title' => 'Pengumuman',
                'description' => 'Kelola pengumuman publik dan masa tayangnya.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Judul', 'Isi pengumuman', 'Kategori', 'Status publikasi'],
            ],
            'agenda' => [
                'title' => 'Agenda',
                'description' => 'Kelola jadwal kegiatan desa dan informasi acara.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Nama kegiatan', 'Deskripsi', 'Tanggal dan waktu', 'Lokasi', 'Status publikasi'],
            ],
            'galeri' => [
                'title' => 'Galeri',
                'description' => 'Kelola foto dan video kegiatan serta potensi desa.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Judul', 'Deskripsi', 'Foto atau video', 'Kategori'],
            ],
            'profil' => [
                'title' => 'Profil Desa',
                'description' => 'Kelola sejarah, visi misi, geografi, demografi agregat, dan struktur pemerintahan.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Bagian profil', 'Judul', 'Isi'],
            ],
            'transparansi' => [
                'title' => 'Transparansi',
                'description' => 'Kelola ringkasan APBDes, realisasi anggaran, dan dokumen publik per tahun.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Tahun anggaran', 'Pendapatan', 'Belanja', 'Pembiayaan', 'Realisasi', 'Dokumen pendukung'],
            ],
            'layanan' => [
                'title' => 'Informasi Layanan',
                'description' => 'Kelola informasi persyaratan dan prosedur; warga diarahkan ke kanal kontak desa.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Nama layanan', 'Persyaratan', 'Prosedur', 'Estimasi waktu', 'Biaya', 'Jam pelayanan'],
            ],
            'potensi' => [
                'title' => 'Potensi Desa',
                'description' => 'Kelola informasi UMKM, wisata, dan produk unggulan desa.',
                'supportsForms' => true,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => ['Nama', 'Kategori', 'Deskripsi', 'Foto', 'Lokasi', 'Kontak', 'Kisaran harga'],
            ],
            'statistik' => [
                'title' => 'Data Statistik',
                'description' => 'Tinjau rancangan statistik agregat tanpa data pribadi warga.',
                'supportsForms' => false,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => [],
            ],
            'pesan-masuk' => [
                'title' => 'Pesan Masuk',
                'description' => 'Modul opsional untuk pesan kontak, jika formulir kontak diaktifkan.',
                'supportsForms' => false,
                'roles' => ['Super Admin', 'Admin Konten'],
                'fields' => [],
            ],
            'pengguna' => [
                'title' => 'Pengguna Admin',
                'description' => 'Rancangan pengelolaan akun, penonaktifan pengguna, dan peran admin.',
                'supportsForms' => false,
                'roles' => ['Super Admin'],
                'fields' => [],
            ],
            'pengaturan' => [
                'title' => 'Pengaturan Umum',
                'description' => 'Rancangan pengaturan identitas, kontak, media sosial, banner, menu, dan SEO dasar.',
                'supportsForms' => false,
                'roles' => ['Super Admin'],
                'fields' => [],
            ],
        ];
    }
}
