## KONTEKS PROYEK
Bangun website informatif resmi untuk Desa Pandanwangi. Fokus website adalah penyampaian informasi, BUKAN sistem transaksi/layanan online. Website berfungsi sebagai:
1. Media informasi publik (profil, berita, agenda, pengumuman)
2. Media transparansi (APBDes, laporan, dokumen publik)
3. Media informasi layanan (syarat & prosedur layanan, lalu diarahkan ke kontak desa)
4. Media promosi potensi desa (wisata, UMKM, produk unggulan)

Website dikelola perangkat desa lewat panel admin. Pengunjung tidak perlu registrasi atau login.

PENTING: Tidak ada fitur pengajuan surat online, pengaduan online, tracking, atau data kependudukan individual. Layanan dan aduan warga diarahkan ke halaman Kontak (WhatsApp, telepon, email, alamat kantor, jam pelayanan).

## AKTOR
1. Pengunjung/Warga (publik, tanpa login)
2. Super Admin (kepala desa/IT desa): akses penuh, kelola user & pengaturan
3. Admin Konten (operator/sekdes): kelola berita, pengumuman, agenda, galeri, profil, dokumen, potensi desa

## PETA MODUL
- Beranda
- Profil Desa (sejarah, visi misi, geografis, demografi, struktur pemerintahan)
- Berita & Pengumuman
- Agenda Kegiatan
- Galeri (foto & video)
- Transparansi (APBDes, realisasi, dokumen publik/Perdes)
- Informasi Layanan (daftar layanan, syarat, prosedur, biaya bila ada, jam pelayanan, tombol "Hubungi Kantor Desa")
- Potensi Desa (UMKM, wisata, produk unggulan)
- Data Statistik Desa (agregat saja: penduduk, pekerjaan, pendidikan, dll.)
- Kontak & Peta Lokasi (termasuk kanal aduan/aspirasi via WhatsApp/telepon/email)
- Pencarian
- Panel Admin

## ALUR 1: PENGUNJUNG MENGAKSES INFORMASI
1. Pengunjung membuka website, lalu beranda memuat: hero, sambutan kepala desa, berita terbaru, agenda terdekat, statistik ringkas, layanan cepat, galeri, potensi desa, banner kontak.
2. Pengunjung memilih menu, lalu sistem menampilkan halaman daftar (pagination, pencarian, filter kategori).
3. Pengunjung membuka halaman detail, lalu sistem menambah counter views dan menampilkan konten terkait.
4. Pengunjung dapat membagikan konten ke WhatsApp/Facebook (tombol share).

## ALUR 2: INFORMASI LAYANAN -> KONTAK
1. Warga membuka menu Informasi Layanan dan melihat daftar jenis layanan (mis. surat domisili, SKTM, surat usaha, pengantar KTP/KK).
2. Warga membuka detail layanan: deskripsi, syarat dokumen, prosedur langkah demi langkah, estimasi waktu, biaya (bila ada), dan jam pelayanan.
3. Di setiap detail layanan tersedia tombol "Hubungi Kantor Desa" (WhatsApp dengan pesan template otomatis, misal: "Halo, saya ingin bertanya tentang layanan [nama layanan]") dan link ke halaman Kontak.
4. Opsional: tombol unduh formulir/template dokumen (PDF) yang bisa dicetak warga.

## ALUR 3: KONTAK & ASPIRASI (TANPA SISTEM TIKET)
1. Halaman Kontak menampilkan alamat, peta lokasi (embed), jam pelayanan, nomor telepon, WhatsApp, email, dan media sosial.
2. Tersedia tombol cepat WhatsApp dan telepon (click-to-call) yang tampil jelas di mobile (termasuk floating button).
3. Opsional: formulir kontak sederhana (nama, kontak, pesan) yang masuk ke email desa dan tersimpan di admin sebagai "Pesan Masuk" (read-only, bisa ditandai sudah dibaca). Proteksi spam: captcha + rate limiting.
4. Tidak ada status, tracking, atau tanggapan di dalam sistem.

## ALUR 4: PUBLIKASI KONTEN (BERITA/PENGUMUMAN/AGENDA/GALERI)
1. Admin Konten login, membuka modul terkait, memilih "Tambah".
2. Mengisi judul, isi (rich text editor), kategori, thumbnail, tag.
3. Pilihan status: Draft, Dijadwalkan (publish otomatis), atau Terbit.
4. Sistem membuat slug otomatis dan meta SEO, lalu konten tampil di sisi publik.
5. Konten dapat diedit, diarsipkan, atau dihapus (soft delete).

## ALUR 5: TRANSPARANSI ANGGARAN
1. Admin mengisi/mengunggah data APBDes per tahun (pendapatan, belanja, pembiayaan) dan realisasi.
2. Admin mengunggah dokumen pendukung (PDF Perdes, laporan).
3. Sisi publik menampilkan grafik (pie/bar) dan tabel, serta tombol unduh dokumen.
4. Filter berdasarkan tahun anggaran.

## ALUR 6: AUTENTIKASI & OTORISASI ADMIN
1. Admin membuka /admin/login, memasukkan email/username + password (+ captcha).
2. Sistem memverifikasi, membuat sesi aman, mengarahkan ke dashboard sesuai role.
3. Setiap halaman dan aksi dicek berdasarkan role (RBAC: Super Admin, Admin Konten).
4. Gagal login berulang membuat akun terkunci sementara.
5. Fitur: lupa password (reset via email), ganti password, logout, auto-logout saat idle.
6. Super Admin dapat membuat, menonaktifkan, dan mengatur role user.
7. Aksi penting dicatat di audit log (siapa, apa, kapan, IP).

## ALUR 7: DATA POTENSI DESA (UMKM/WISATA)
1. Admin menambah data (nama, kategori, deskripsi, foto, lokasi peta, kontak, harga/kisaran harga).
2. Publik melihat katalog dengan filter, detail, peta lokasi, dan tombol "Hubungi via WhatsApp".

## ALUR 8: PENGATURAN UMUM
Super Admin mengelola: identitas desa, logo, kontak (WhatsApp, telepon, email, alamat, jam pelayanan), media sosial, banner/hero, menu, teks sambutan, dan SEO dasar. Perubahan langsung tercermin di sisi publik.

## ALUR 9: SISTEM PENDUKUNG
- Notifikasi dashboard admin untuk pesan masuk (jika formulir kontak diaktifkan).
- Pencarian global (berita, pengumuman, dokumen, layanan, potensi desa).
- Statistik pengunjung (halaman populer, jumlah kunjungan).
- Backup database terjadwal.

## ATURAN LINTAS ALUR
- Form (login admin, kontak): validasi sisi klien dan server, proteksi CSRF, sanitasi input.
- Tidak menyimpan data pribadi warga (NIK dll.). Statistik hanya agregat.
- Upload file: batasi tipe & ukuran, simpan aman, rename otomatis, kompres gambar otomatis (bandwidth desa terbatas).
- Responsif mobile-first (mayoritas warga mengakses via HP).
- Halaman error ramah (404/500) dan loading state.
- Pesan dan antarmuka dalam Bahasa Indonesia.

## OUTPUT YANG DIHARAPKAN DARI TASK INI
Buat struktur routing/halaman (publik & admin) dan kerangka alur navigasi sesuai di atas. Belum perlu implementasi database penuh dan styling final.