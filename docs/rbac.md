# Matriks Hak Akses Panel Admin

Role disimpan di `config/admin.php`. `super_admin` mendapat seluruh permission. `admin_konten` hanya mendapat permission yang dicantumkan secara eksplisit pada file tersebut. Middleware `admin.permission` memeriksa akses pada server; menu dan tombol juga disembunyikan bila permission tidak dimiliki.

| Modul atau tindakan | super_admin | admin_konten |
|---|---:|---:|
| Dashboard | Penuh, termasuk data sistem | Penuh, tanpa menu sistem |
| Berita, pengumuman, agenda, galeri, halaman statis | Penuh | Penuh, termasuk terbit dan pulihkan |
| APBDes, dokumen publik, layanan, potensi desa | Penuh | Penuh sesuai permission modul |
| Profil desa, perangkat desa, dusun, statistik, angka ringkas | Penuh | Penuh sesuai permission modul |
| Banner beranda dan layanan cepat | Penuh | Penuh sesuai permission modul |
| Kategori dan tag | Penuh | Penuh; penghapusan ditolak selama masih dipakai konten |
| Pustaka media | Penuh | Unggah dan kelola file sendiri; hanya file miliknya yang tidak sedang dipakai yang dapat dihapus |
| Pesan masuk | Penuh | Lihat dan tandai sudah dibaca |
| Menu navigasi, pengaturan situs | Penuh | Tidak ada akses |
| Manajemen pengguna, log aktivitas (termasuk ekspor), backup dan pemeliharaan | Penuh | Tidak ada akses |
| Hapus permanen | Penuh | Tidak ada akses |
| Profil Saya dan ganti kata sandi | Penuh | Penuh untuk akun sendiri |

## Aturan pemeriksaan

- Setiap route admin memerlukan autentikasi dan akun aktif.
- Permission granular berada dalam satu konfigurasi di `config/admin.php`. Permission route menentukan kemampuan lihat, tambah, ubah, hapus ke sampah, pulihkan, terbitkan, atau mengelola sistem.
- FormRequest memeriksa izin tambah/ubah dan izin terbit untuk aksi terbit atau jadwal.
- Tombol yang tidak diizinkan tidak dirender. Pemeriksaan server tetap berlaku bila URL atau request dibuat langsung.
- Pemeriksaan record dilakukan kembali di handler sebelum perubahan. Statistik dibatasi ke kategori dan tahun yang dipilih. Media dibatasi ke file pengunggahnya, kecuali Super Admin.
- Audit log tidak boleh menyimpan kata sandi, token, atau rahasia autentikasi.
