# TASK 3 — Implementasi Sisi Publik

## Konteks dan batasan

Implementasikan seluruh fitur sisi publik website informatif resmi Desa Pandanwangi, melanjutkan Task 1 (routing dan alur) serta Task 2 (database). Gunakan Laravel Blade. Semua konten berasal dari database; teks antarmuka boleh tetap di kode. Tampilkan hanya konten `published` dan belum dihapus (`deleted_at IS NULL`). Gunakan Bahasa Indonesia, mobile-first, serta token CSS netral agar tampilan final dapat dibahas pada Task 4. Panel admin menyusul pada Task 5.

Website berfokus pada informasi publik. Jangan menampilkan atau menyimpan data kependudukan individual, NIK, KK, atau fitur pengajuan surat/pengaduan. Jika formulir kontak tidak diaktifkan, jangan render formulirnya.

## Komponen global

1. Header sticky yang menyusut saat scroll: logo dan nama desa dari `site_settings`, menu header dinamis dari `menu_items` dengan submenu, tombol pencarian, serta hamburger fullscreen/drawer di mobile.
2. Footer dinamis: identitas, alamat, kontak, jam pelayanan, menu footer, media sosial, link cepat, dan `footer_text`.
3. Tombol WhatsApp melayang kanan bawah, memakai `wa.me/<nomor>` dan pesan bawaan; dapat dimatikan lewat pengaturan. Pada layanan, gunakan `whatsapp_template` dan ganti `{service_name}`.
4. Breadcrumb di semua halaman selain beranda; tombol share WhatsApp, Facebook, X, salin tautan dengan toast, serta Web Share API bila tersedia; tombol kembali ke atas setelah scroll.
5. Kartu konsisten untuk berita, agenda, potensi, album, dokumen; pagination nomor/prev/next yang mempertahankan query URL.
6. State skeleton/loading, empty, error, 404 dan 500 yang ramah, dengan pencarian dan tautan kembali ke beranda.
7. SEO per halaman: title, description, canonical, Open Graph, Twitter Card, JSON-LD `GovernmentOrganization` di beranda, `NewsArticle` di berita, `Event` di agenda, dan `BreadcrumbList` di halaman ber-breadcrumb.
8. Aksesibilitas: kontras, alt text, fokus keyboard, label form, target sentuh minimal 44px, skip-to-content, font nyaman dibaca di ponsel.

## Beranda `/`

Urutan section: (1) maksimal lima banner aktif sesuai rentang jadwal, autoplay dengan tombol jeda dan swipe; jika kosong, hero dari nama/tagline desa. (2) ticker pengumuman pinned yang belum kedaluwarsa. (3) quick links. (4) sambutan kepala desa beserta foto/nama dan tautan profil. (5) highlight statistik dengan count-up yang menghormati `prefers-reduced-motion`. (6) satu berita utama (featured atau terbaru) ditambah tiga berita. (7) tiga agenda mendatang/berlangsung. (8) empat sampai enam layanan. (9) potensi featured. (10) enam album/foto terbaru. (11) kontak dan peta embed ringan/lazy. Sembunyikan section kosong selain hero dan kontak.

## Profil `/profil/*`

Sediakan navigasi/tab untuk `/profil/sejarah`, `/profil/visi-misi`, `/profil/geografis`, `/profil/demografi`, `/profil/pemerintahan`, serta dusun opsional `/profil/dusun` dan `/profil/dusun/{slug}`. Gunakan `village_profile`, angka statistik agregat, `village_officials` aktif berurutan dan bertingkat lewat `parent_id`/`sort_order`, serta `hamlets` jika dipakai. Peta batas dapat diperbesar. Data yang kosong menampilkan “Informasi belum tersedia”. Struktur pejabat berbentuk kartu/list di ponsel dan bagan bertingkat di desktop; tampilkan WhatsApp hanya jika tersedia.

## Berita dan pengumuman

- `/berita`: kartu, filter kategori, pencarian judul, terbaru/terlama/terpopuler, pagination 9, berita populer, kategori, tag populer.
- `/berita/{slug}`: kategori, tanggal, penulis, estimasi baca, thumbnail, isi rich text tersanitasi, tags, share, tiga konten terkait, prev/next, dan view counter maksimal sekali per konten per sesi. URL konten selain published harus 404.
- `/pengumuman`: daftar padat, pinned di atas, badge penting/berakhir, filter aktif/arsip.
- `/pengumuman/{slug}`: pola detail berita dan tombol cetak dengan CSS print. Pengumuman kedaluwarsa tidak tampil di beranda, tetapi tetap dapat diakses melalui arsip.

## Agenda `/agenda`

Sediakan daftar dan kalender bulanan: default daftar di mobile, kalender di desktop. Tanggal beragenda diberi penanda dan dapat dipilih. Filter akan datang/berlangsung/selesai (dihitung dari waktu), pencarian, navigasi bulan. Detail agenda memuat tanggal/jam WIB berformat Indonesia, lokasi/peta jika berkoordinat, deskripsi, penyelenggara/narahubung, share, agenda terkait, file `.ics`, dan tautan Google Calendar.

## Galeri `/galeri`

Daftar album dengan cover, tanggal, jumlah foto/video, filter kategori/tahun, dan pagination. Detail album memiliki foto/video, tab jika campuran, grid gambar berukuran stabil, lazy loading dan varian media, serta lightbox yang mendukung panah, swipe, keyboard, caption, tutup, dan preload gambar berikutnya. Thumbnail YouTube memakai `youtube-nocookie`; embed hanya dibuat saat tombol play diklik.

## Transparansi `/transparansi/*`

- Halaman ringkasan dengan tautan APBDes, dokumen publik, dan tahun terbaru.
- APBDes hanya dari `budget_years` published: dropdown tahun, total pendapatan/belanja/pembiayaan/surplus-defisit dalam Rupiah, pie pendapatan, bar belanja per bidang, perbandingan anggaran/realisasi, fallback tabel, rincian hierarkis expand/collapse dengan persentase hitung aplikasi, dokumen pendukung, ekspor CSV, catatan dan tanggal pembaruan.
- Dokumen publik: filter kategori/tahun/pencarian judul atau nomor; hanya `is_public = true`. Tampilkan nomor/tahun/jenis/ukuran, tombol unduh yang menaikkan `download_count`, serta preview PDF di tab baru.

## Informasi layanan `/layanan`

Daftar dengan pencarian cepat, filter kategori, ikon, nama/deskripsi, estimasi dan biaya; banner jam/status kantor dihitung dari `service_hours`. Detail memuat syarat wajib/opsional, langkah prosedur bernomor, jam pelayanan, formulir unduhan bila ada, WhatsApp bertemplate, telepon, kontak, tombol cetak checklist, dan disclaimer bahwa layanan diproses di kantor desa dan website hanya memberi informasi.

## Potensi desa `/potensi`

Filter tipe (semua/UMKM/wisata/produk), kategori, pencarian, urutan. Kartu menampilkan foto, kategori dan harga/tiket. Peta daftar bersifat opsional. Detail memuat galeri foto, deskripsi, harga/alamat/jam buka/tiket/pengelola, peta dan petunjuk Google Maps, kontak WhatsApp/telepon/Instagram/website hanya jika tersedia, serta potensi terkait.

## Statistik `/statistik`

Pilih tahun (default tahun terbaru). Tampilkan setiap kategori aktif sesuai urutan dengan chart sesuai `chart_type` (bar/pie/line/number), tabel aksesibel, unduhan grafik/CSV, navigasi anchor, cetak, sumber dan tanggal pembaruan. Data hanya agregat, tidak individual.

## Kontak `/kontak`

Tampilkan alamat, telepon, WhatsApp, email, sosial media, jam tiap hari dengan penanda hari ini dan status buka/tutup WIB, peta aman/lazy dengan tautan Google Maps dan petunjuk arah, serta kanal layanan/aspirasi melalui kontak resmi. Formulir kontak opsional: jika diaktifkan, validasi klien/server, CSRF, captcha, rate limit, honeypot, simpan ke `contact_messages`, kirim email, dan pesan sukses yang sesuai.

## Pencarian `/cari?q=...`

Cari berita, pengumuman, agenda, dokumen, layanan, potensi melalui FULLTEXT judul/isi/deskripsi. Hasil bertab/berfilter per jenis dengan jumlah dan cuplikan aman yang menebalkan kata kunci; pagination. Autocomplete maksimal lima hasil, debounce 300ms; minimum tiga karakter, sanitasi, rate limit. Sediakan empty state dan saran pencarian.

## Halaman pendukung dan kunjungan

Sediakan peta situs HTML, `sitemap.xml` yang otomatis memuat halaman/konten published, `robots.txt`, kebijakan privasi, dan halaman statis fleksibel dari database. Catat kunjungan agregat ke `daily_visits` dan `page_visits`; jangan menyimpan IP mentah, abaikan bot dan admin yang login, gunakan hash harian bila perlu deduplikasi.

## Kinerja, keamanan, dan kualitas

- Gambar memakai varian WebP/responsif, `srcset`/`sizes`, lazy loading di bawah fold, prioritas untuk hero, serta dimensi untuk menghindari layout shift.
- Hindari JavaScript berat; muat chart/peta hanya bila perlu; cache halaman publik yang jarang berubah dan invalidasi saat konten disimpan.
- Sanitasi rich text terhadap XSS dan beri `rel="noopener noreferrer"` pada tautan eksternal.
- Format tanggal `Asia/Jakarta`, angka/Rupiah `id-ID`; tangani kolom opsional tanpa label kosong.
- Target Lighthouse mobile: Performance ≥85, Accessibility ≥90, SEO ≥95, Best Practices ≥90.

## Kriteria selesai

Semua route publik berfungsi dengan data database; data kosong tidak merusak halaman; filter/pencarian/pagination/lightbox/kalender/grafik/WhatsApp berfungsi pada ponsel dan desktop; konten draft/scheduled/archived/terhapus tidak pernah terlihat termasuk akses URL langsung; SEO, sitemap, dan JSON-LD terbentuk; tidak ada data pribadi warga yang ditampilkan atau disimpan.

## Output

Implementasi halaman, komponen, query dan endpoint sisi publik. UI final Task 4 dan panel admin Task 5 belum termasuk.
