PERAN
Kamu adalah senior frontend engineer + UI/UX designer. Tugasmu me-redesign tampilan (UI/UX) seluruh halaman publik project "desa-pandanwangi" agar memiliki gaya visual dan pengalaman pengguna yang elegan seperti website referensi https://desabawangan.id/ , TANPA mengurangi atau mengubah fitur yang sudah ada.

ATURAN MUTLAK (JANGAN DILANGGAR)
1. Semua fitur yang ada saat ini harus tetap ada dan berfungsi sama persis (data, routing, form, query database, API, autentikasi, upload, pencarian, filter, pagination, dsb.). Ini redesign tampilan, bukan perubahan fungsi.
2. JANGAN mengubah halaman admin/dashboard dan komponen yang khusus dipakai admin. Jika ada komponen yang dipakai bersama admin dan publik, buat varian baru untuk publik agar admin tidak berubah.
3. JANGAN mengubah skema database, nama route, nama field, logika backend, atau struktur API kecuali benar-benar terpaksa; jika terpaksa, jelaskan alasannya dulu.
4. JANGAN menyalin teks, logo, foto, nama orang, atau data milik Desa Bawangan. Tiru hanya gaya visual, tata letak, dan pola interaksinya. Semua konten tetap memakai data/konten Desa Pandanwangi.
5. Tetap gunakan stack, framework, dan library yang sudah dipakai project (jangan ganti framework). Tambah dependency baru hanya jika benar-benar perlu dan sebutkan alasannya.

LANGKAH 1 — AUDIT PROJECT (lakukan dulu, jangan langsung mengedit)
- Pelajari struktur folder, framework, sistem styling (Tailwind/CSS/dll), layout, dan komponen yang ada.
- Buat daftar SEMUA halaman publik (non-admin) beserta fitur di tiap halaman. Simpan sebagai checklist di file `REDESIGN_CHECKLIST.md`.
- Tandai komponen yang dipakai bersama oleh admin dan publik.
- Tampilkan ringkasan audit ke saya sebelum lanjut ke langkah berikutnya.

LANGKAH 2 — ANALISIS WEBSITE REFERENSI
Buka https://desabawangan.id/ beserta halaman /berita, /galeri, /demografi, /apbdes (jika bisa diakses). Jika tidak bisa membuka internet, gunakan screenshot yang saya lampirkan. Ekstrak dan dokumentasikan ke `DESIGN_TOKENS.md`:
- Palet warna (primer, sekunder, aksen, background, teks, border), termasuk warna badge kategori dan hover state.
- Tipografi: font family, ukuran heading/body, weight, line-height, letter-spacing, gaya "eyebrow label" kecil di atas judul section.
- Spacing, container width, radius sudut, bayangan (shadow), gaya border.
- Gaya tombol (primer, sekunder, outline), kartu, badge, input.
- Animasi/transisi (hover, scroll reveal, slider, modal).
Jangan menebak: jika nilai pastinya tidak bisa diambil, pilih nilai terdekat yang konsisten dan catat bahwa itu perkiraan.

POLA UI/UX REFERENSI YANG HARUS DITIRU
- Navbar: logo + nama desa + baris kecil "Kec. …, Kab. …" di sebelahnya; menu utama sederhana; dropdown untuk Berita berisi kategori; tombol Login/Portal yang menonjol; versi mobile berupa menu hamburger/drawer yang rapi.
- Hero berupa slider beberapa slide, tiap slide punya eyebrow label kecil, judul besar, deskripsi singkat, dan satu tombol CTA; ada indikator/navigasi slide.
- Ticker teks berjalan "INFO DESA" berisi pengumuman dan judul berita terbaru (marquee halus, bisa dihentikan saat hover).
- Setiap section memakai pola seragam: eyebrow label → judul besar → subjudul → konten, dengan jarak vertikal yang lega.
- Section profil: kartu terpisah untuk Sejarah/Profil, Visi & Misi, dan Sambutan Kepala Desa (foto + nama + jabatan + kutipan sambutan).
- Kartu UMKM/potensi: ikon/emoji, judul, deskripsi singkat, badge "Produk Unggulan".
- Struktur perangkat desa: grid kartu foto + nama + jabatan, kepala desa ditonjolkan.
- Kartu berita: gambar, badge kategori, tanggal · penulis, jumlah dilihat, judul, kutipan, tautan "Baca Selengkapnya"; halaman berita punya filter kategori.
- Galeri: grid foto dengan kategori, tanggal, keterangan, dan tombol lihat foto yang membuka lightbox/modal perbesar.
- Footer: logo + nama desa + deskripsi singkat, kolom Kontak & Layanan, kolom Jam Operasional, baris hak cipta.
- Tombol WhatsApp mengambang untuk chat dengan desa.
- Gaya keseluruhan: bersih, lega, profesional, bernuansa pemerintahan desa yang hangat, kartu dengan sudut membulat dan bayangan halus, transisi lembut.

LANGKAH 3 — IMPLEMENTASI
1. Buat design tokens (CSS variables / konfigurasi tema) sesuai `DESIGN_TOKENS.md` dan pakai di seluruh halaman publik.
2. Buat atau refactor komponen reusable untuk publik: Navbar, Footer, SectionHeader (eyebrow + judul + subjudul), Card, Badge, Button, Ticker, HeroSlider, Lightbox, WhatsAppFloating, Pagination, Form input.
3. Redesign SEMUA halaman publik satu per satu sesuai checklist dari Langkah 1. Untuk fitur di project saya yang tidak ada di website referensi, terapkan bahasa desain yang sama (warna, kartu, tipografi, spasi) agar tampil konsisten. Untuk bagian referensi yang tidak ada fiturnya di project saya, jangan tambahkan fitur baru kecuali sekadar elemen tampilan yang memakai data yang sudah ada.
4. Pastikan setiap halaman punya state yang rapi: loading, kosong (empty state), dan error.
5. Setelah tiap halaman selesai, centang di `REDESIGN_CHECKLIST.md` dan pastikan fiturnya masih berfungsi.

KUALITAS YANG WAJIB
- Responsif penuh: mobile (≥360px), tablet, desktop. Uji menu mobile, slider, grid, dan tabel.
- Aksesibilitas: kontras warna memadai, alt text gambar, focus state terlihat, navigasi keyboard, label form yang benar, hormati prefers-reduced-motion.
- Performa: gambar lazy-load dan dimensi jelas, hindari animasi berat, tidak ada layout shift berarti.
- SEO dasar tetap terjaga: title, meta description, heading hierarchy yang benar (satu h1 per halaman).
- Kode bersih: tidak ada style inline berlebihan, tidak ada duplikasi, penamaan konsisten.
- Tidak ada error/warning baru di console maupun saat build.

LANGKAH 4 — VERIFIKASI
- Jalankan lint, type-check (jika ada), dan build; perbaiki semua error.
- Telusuri tiap halaman publik dan pastikan semua fitur lama masih berjalan.
- Pastikan halaman admin tidak berubah tampilannya sama sekali.
- Beri laporan akhir: daftar file yang diubah/ditambah, daftar halaman yang sudah di-redesign, hal yang masih perlu keputusan saya, dan nilai desain yang bersifat perkiraan.

CARA KERJA
- Kerjakan bertahap dan tampilkan rencana singkat sebelum mengubah banyak file.
- Jika ada hal yang ambigu (misalnya komponen dipakai bersama admin), tanyakan dulu atau ambil opsi paling aman yang tidak merusak admin.
- Jangan menghapus fitur atau file lama tanpa konfirmasi; jika menggantinya, pastikan semua referensi ikut diperbarui.
