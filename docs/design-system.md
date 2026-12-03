# Design System Desa Pandanwangi

Panduan ini mencatat token dan komponen bersama untuk halaman publik dan panel admin. Sumber utama CSS berada di `resources/css/app.css`; layout publik dan admin memuat stylesheet yang sama.

## Prinsip

- Utamakan informasi dan tindakan yang jelas, dengan tata letak mobile-first.
- Gunakan foto asli desa bila tersedia. Placeholder memakai warna hijau pandan dan ikon Lucide.
- Jaga kontras, ukuran teks, fokus keyboard, dan target sentuh minimal 44 px.
- Gunakan token CSS untuk warna, tipografi, spasi, radius, bayangan, motion, dan lapisan tampilan.
- Teks antarmuka menggunakan Bahasa Indonesia yang sederhana.

## Token

Token berada di `:root` pada `resources/css/app.css`. Palet default mengikuti spesifikasi Task 4:

| Kelompok | Token |
| --- | --- |
| Hijau pandan | `--primary-50` sampai `--primary-900`; aksi utama memakai `--primary-600` |
| Emas padi | `--accent-100`, `--accent-300`, `--accent-500`, `--accent-600`, `--accent-700` |
| Netral | `--bg`, `--surface`, `--surface-alt`, `--text`, `--text-muted`, `--border`, `--border-strong` |
| Status | `--success`, `--warning`, `--danger`, `--info` beserta warna latar/teks pendamping |
| Tipografi | `--font-caption`, `--font-small`, `--font-body`, `--font-article`, `--font-h3`, `--font-h2`, `--font-h1`, `--font-display` |
| Spasi | `--space-1` sampai `--space-24` dengan dasar 4 px |
| Bentuk | `--radius-xs`, `--radius-sm`, `--radius-md`, `--radius-lg`, `--radius-full` |
| Bayangan | `--shadow-sm`, `--shadow-md`, `--shadow-lg`, `--shadow-header`, `--shadow-card`, `--shadow-float`, `--shadow-dialog` |
| Aksesibilitas/tata letak | `--focus-ring`, `--tap-target`, `--input-height`, `--container-max`, `--section-space` |
| Lapisan | `--z-dropdown`, `--z-sticky`, `--z-overlay`, `--z-modal`, `--z-toast` |

Warna yang berasal langsung dari palet hanya didefinisikan pada bagian token. Jangan menaruh kode warna baru di selector komponen. Teks tombol aksen memakai `--primary-900`; tombol hijau memakai teks putih. Status selalu memiliki ikon dan label, bukan warna saja.

`@theme inline` memetakan token warna utama ke utility Tailwind v4. Komponen baru sebaiknya memakai token langsung atau utility yang menunjuk token, misalnya `bg-[var(--primary-600)]`.

### Warna primer dari pengaturan

Pengaturan `appearance.primary_color` menerima hex 3 atau 6 digit. `App\PrimaryColorPalette` membuat skala `--primary-50` sampai `--primary-900`. Bila warna aksi belum memberi rasio kontras 4,5:1 dengan putih, warnanya digelapkan sampai memenuhi batas tersebut. Nilai kosong atau tidak valid memakai palet default. CSS hasilnya dipakai oleh layout publik.

Mode gelap belum diaktifkan. Komponen memakai token semantik agar palet dapat dioverride pada `[data-theme="dark"]` tanpa mengubah markup.

## Tipografi dan tata letak

- Font utama Plus Jakarta Sans variable disimpan lokal di `public/fonts`; font memakai `font-display: swap` dan fallback system UI.
- Ukuran artikel memakai token `--font-article` dan lebar baca `70ch` (sekitar 720 px).
- Container maksimum 1200 px; padding sisi berubah mengikuti lebar layar.
- Section memakai 48 px di layar kecil dan 80 px mulai breakpoint desktop.
- Tata letak berawal dari layar 360 px; titik responsif yang dipakai komponen saat ini adalah 380, 600, 640, 820/821, 1024, 1100, dan 1280 px. Lebar 768 px berada dalam tata letak mobile/tablet.
- `data-font-scale="small|large"` mengatur ukuran teks global. Kontrol A−/A/A+ di footer menyimpan pilihan di `localStorage`.
- `prefers-reduced-motion` mengurangi transisi dan animasi; slider mulai dalam keadaan jeda.

## Ikon dan dekorasi

- Gunakan sprite Lucide di `public/icons/lucide.svg` melalui komponen Blade `<x-icon name="search" size="20" />`.
- Nama ikon di `resources/views/components/icon.blade.php` memakai daftar izin. Tambahkan simbol baru ke sprite dan daftar izin itu.
- Ikon memakai stroke 1,75 px dan mengikuti `currentColor`.
- Pola daun pandan ringan berada di `public/images/pandan-leaf-pattern.svg` (di bawah 5 KB); gunakan sebagai dekorasi dengan opasitas rendah.
- Placeholder media memakai `.content-card__media--empty` dan ikon yang relevan.

## Komponen yang tersedia

| Komponen | Kelas/pola | State dan penggunaan |
| --- | --- | --- |
| Tombol | `.button`, `.button--primary`, `--secondary`, `--accent`, `--ghost`, `--danger`, `--whatsapp` | Default, hover, active, focus-visible, disabled, loading; ukuran `--sm`, `--md`, `--lg` |
| Kartu konten | `.content-card`, `.content-card--news`, `--potential`, `--gallery` | Link utama memenuhi kartu; hover mengangkat kartu pada pointer; fokus terlihat pada link |
| Kartu layanan/agenda/statistik | `.service-icon`, `.event-date`, `.stat-card` | Gunakan ikon dan label; kartu agenda menonjolkan tanggal |
| Badge/status | `.badge`, `.badge--success`, `--warning`, `--important`, `--danger` | Selalu sertakan ikon dan teks status |
| Form | `.search-form`, `.filter-form`, `.form-error` | Label tampak, tinggi input 48 px, pesan error disertai penjelasan |
| Navigasi | `.site-header`, `.nav-dropdown`, `.mobile-navigation`, `.breadcrumbs` | Menu dropdown bisa di-hover, dibuka dengan keyboard, dan dipakai di layar sentuh |
| Pagination | `.pagination` | Target minimal 44 px, halaman aktif memakai `aria-current="page"` |
| Tab/accordion | `.tabs`, `.accordion` | Tab memakai `aria-selected`; accordion memakai elemen `details/summary` |
| Stepper/checklist | `.steps-list`, `.requirements-list` | Nomor langkah atau tanda centang melengkapi teks |
| Alert/toast | `.alert--info|success|warning|danger`, `.toast` | Gunakan `role="status"` atau `role="alert"` sesuai urgensi |
| Tabel/progres | `.responsive-table`, `.data-table`, `.progress-track` | Tabel dapat digulir di ponsel; angka disejajarkan kanan; progres memiliki label aksesibel |
| Loading/empty | `.skeleton`, `.loading-state__card`, `public.partials.empty` | Skeleton mengikuti bentuk konten; empty state memberi pesan dan tindakan alternatif |
| Lightbox | `[data-lightbox]`, `[data-lightbox-open]` | Mendukung tombol, keyboard, sentuhan, caption, dan hitungan foto |

Contoh:

```blade
<a class="button button--primary" href="{{ route('news.index') }}">
    <x-icon name="book-open" size="20" />
    Lihat berita
</a>

<div class="alert alert--info" role="status">
    <x-icon name="circle-help" size="20" />
    <span>Informasi layanan tersedia di halaman ini.</span>
</div>
```

Untuk data dinamis seperti lebar progres atau warna palet yang sudah divalidasi, atribut `style` boleh mengisi custom property/nilai hasil perhitungan. Hindari warna dekoratif atau ukuran komponen acak di template.

## Halaman panduan gaya

`/styleguide` aktif pada lingkungan Laravel `local` dan `testing`. Halaman tersebut menampilkan token warna dan rasio kontras hasil hitung, tipografi, spasi, radius, bayangan, tombol, form, kartu, status, tab, accordion, stepper, tabel, alert, toast, skeleton, empty state, serta contoh artikel.

## Build aset

Jalankan `npm run build` setelah mengubah CSS, JavaScript, ikon atau font. Font lokal dan sprite SVG disajikan dari `public/`.
