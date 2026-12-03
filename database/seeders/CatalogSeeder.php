<?php

namespace Database\Seeders;

use App\CategoryType;
use App\Models\Category;
use App\Models\StatisticCategory;
use App\StatisticChartType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            CategoryType::Post->value => ['Umum', 'Kegiatan', 'Pembangunan', 'Kesehatan'],
            CategoryType::Announcement->value => ['Pengumuman'],
            CategoryType::Gallery->value => ['Kegiatan Desa'],
            CategoryType::Document->value => ['Perdes', 'APBDes', 'Laporan'],
            CategoryType::Potential->value => ['Kuliner', 'Kerajinan', 'Pertanian', 'Wisata Alam'],
            CategoryType::Service->value => ['Kependudukan', 'Surat Menyurat', 'Perizinan'],
        ];

        foreach ($categories as $type => $names) {
            foreach ($names as $sortOrder => $name) {
                Category::query()->updateOrCreate(
                    ['type' => $type, 'slug' => Str::slug($name)],
                    [
                        'name' => $name,
                        'description' => null,
                        'sort_order' => $sortOrder + 1,
                        'is_active' => true,
                    ],
                );
            }
        }

        $statistics = [
            ['Jumlah Penduduk', StatisticChartType::Number],
            ['Jenis Kelamin', StatisticChartType::Pie],
            ['Kelompok Usia', StatisticChartType::Bar],
            ['Pekerjaan', StatisticChartType::Bar],
            ['Pendidikan', StatisticChartType::Bar],
            ['Agama', StatisticChartType::Pie],
        ];

        foreach ($statistics as $sortOrder => [$name, $chartType]) {
            StatisticCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'chart_type' => $chartType->value,
                    'description' => null,
                    'sort_order' => $sortOrder + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
