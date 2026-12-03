<?php

namespace Database\Seeders;

use App\ContentStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class StaticPagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Page::query()->firstOrCreate(
            ['slug' => 'kebijakan-privasi'],
            [
                'title' => 'Kebijakan Privasi',
                'content' => '<p>Website Desa Pandanwangi menyediakan informasi publik dan tidak memuat data kependudukan individual seperti NIK atau nomor Kartu Keluarga.</p><p>Statistik kunjungan dicatat secara agregat. Sistem tidak menyimpan alamat IP mentah; pengenal pengunjung harian menggunakan hash sementara.</p><p>Saat ini website belum menyediakan formulir kontak. Jika fitur tersebut diaktifkan, halaman kebijakan privasi akan diperbarui sebelum data kontak dikumpulkan.</p>',
                'status' => ContentStatus::Published->value,
                'published_at' => now(),
                'meta_title' => 'Kebijakan Privasi Desa Pandanwangi',
                'meta_description' => 'Kebijakan pengelolaan informasi pada website resmi Desa Pandanwangi.',
            ],
        );
    }
}
