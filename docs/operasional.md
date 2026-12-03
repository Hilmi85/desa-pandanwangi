# Prosedur Backup dan Pemulihan

Panel membuat arsip ZIP berisi dump database MySQL dan seluruh berkas pada penyimpanan publik. Backup terjadwal berjalan setiap hari pukul 02.00 sesuai zona waktu aplikasi. Pastikan penjadwal Laravel dijalankan server (misalnya `php artisan schedule:run` setiap menit) dan program `mysqldump` tersedia. Jika lokasinya tidak ada di `PATH`, atur `MYSQL_DUMP_BINARY` di environment. Super Admin dapat membuat backup manual dan mengunduh arsip dari **Backup & Pemeliharaan**.

Simpan salinan arsip di lokasi terpisah dari server. Arsip dapat berisi data warga dan berkas internal; batasi aksesnya seperti akses ke database produksi.

## Memulihkan backup

Lakukan pemulihan saat website tidak melayani pengunjung dan pastikan salinan terbaru dari database serta berkas saat ini tersedia sebelum menggantinya.

1. Aktifkan **Mode Pemeliharaan** di panel admin.
2. Unduh arsip backup yang ingin dipulihkan dan ekstrak di komputer atau server yang aksesnya dibatasi.
3. Arsip memuat `database.sql` dan berkas unggahan di dalam folder `uploads/`.
4. Pulihkan `database.sql` ke database MySQL yang benar menggunakan akun database dari pengelola server. Periksa host, nama database, dan akun sebelum menjalankan perintah pemulihan.
5. Salin isi folder `uploads/` ke `storage/app/public/` dengan mempertahankan struktur subfolder.
6. Bersihkan cache melalui menu **Backup & Pemeliharaan**, periksa halaman publik dan admin, lalu matikan Mode Pemeliharaan.

Pemulihan database mengganti data yang ada. Jika ragu, minta bantuan pengelola server sebelum menjalankannya. Jangan unggah arsip backup ke folder publik website.
