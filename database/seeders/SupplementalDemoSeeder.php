<?php

namespace Database\Seeders;

use App\BudgetItemType;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Database\Seeder;

class SupplementalDemoSeeder extends Seeder
{
    private const DEMO_NOTE = 'DATA CONTOH untuk pengujian website. Ganti dengan data resmi sebelum dipublikasikan.';

    public function run(): void
    {
        if (! config('desa.seed_demo', false)) {
            return;
        }

        $this->seedVillageProfile();
        $this->seedVillageOfficials();
        $this->seedHamlets();
        $this->seedBudgetItems();
        $this->seedStatistics();
        $this->seedHighlights();
    }

    private function seedVillageProfile(): void
    {
        $profile = VillageProfile::query()->firstOrCreate(['singleton_key' => 'main']);

        $examples = [
            'history' => '<p><strong>[DATA CONTOH]</strong> Sejarah Desa Pandanwangi akan diisi setelah diverifikasi oleh pemerintah desa.</p>',
            'vision' => '[DATA CONTOH] Mewujudkan Desa Pandanwangi yang maju, aman, dan sejahtera.',
            'mission' => '<ol><li>[DATA CONTOH] Meningkatkan kualitas pelayanan publik.</li><li>[DATA CONTOH] Mengembangkan potensi lokal secara berkelanjutan.</li></ol>',
            'area_size_ha' => 123.45,
            'boundary_north' => 'Wilayah contoh di sebelah utara',
            'boundary_south' => 'Wilayah contoh di sebelah selatan',
            'boundary_east' => 'Wilayah contoh di sebelah timur',
            'boundary_west' => 'Wilayah contoh di sebelah barat',
            'altitude' => 450,
            'climate_notes' => '[DATA CONTOH] Keterangan iklim belum diverifikasi.',
            'geography_description' => '[DATA CONTOH] Deskripsi kondisi geografis untuk uji tampilan.',
            'demography_description' => '[DATA CONTOH] Narasi demografi simulasi. Angka agregat ditampilkan pada halaman Statistik.',
        ];

        foreach ($examples as $attribute => $value) {
            if ($profile->getAttribute($attribute) === null) {
                $profile->{$attribute} = $value;
            }
        }

        $profile->save();
    }

    private function seedVillageOfficials(): void
    {
        if (VillageOfficial::query()->exists()) {
            return;
        }

        $head = VillageOfficial::query()->create([
            'name' => '[CONTOH] Nama Kepala Desa',
            'position' => 'Kepala Desa',
            'sort_order' => 1,
            'period_start' => now()->startOfYear()->toDateString(),
            'is_active' => true,
        ]);

        foreach ([
            ['[CONTOH] Nama Sekretaris Desa', 'Sekretaris Desa', 2],
            ['[CONTOH] Nama Kaur Pemerintahan', 'Kaur Pemerintahan', 3],
            ['[CONTOH] Nama Kasi Kesejahteraan', 'Kasi Kesejahteraan', 4],
            ['[CONTOH] Nama Kepala Dusun', 'Kepala Dusun', 5],
        ] as [$name, $position, $sortOrder]) {
            VillageOfficial::query()->create([
                'name' => $name,
                'position' => $position,
                'parent_id' => $head->id,
                'sort_order' => $sortOrder,
                'period_start' => now()->startOfYear()->toDateString(),
                'is_active' => true,
            ]);
        }
    }

    private function seedHamlets(): void
    {
        if (Hamlet::query()->exists()) {
            return;
        }

        foreach ([
            ['[CONTOH] Dusun Utara', 'contoh-dusun-utara'],
            ['[CONTOH] Dusun Tengah', 'contoh-dusun-tengah'],
            ['[CONTOH] Dusun Selatan', 'contoh-dusun-selatan'],
        ] as [$name, $slug]) {
            Hamlet::query()->create([
                'name' => $name,
                'slug' => $slug,
                'head_name' => '[CONTOH] Nama Kepala Dusun',
                'rt_count' => 4,
                'rw_count' => 2,
                'description' => self::DEMO_NOTE,
            ]);
        }
    }

    private function seedBudgetItems(): void
    {
        $budgetYear = BudgetYear::query()->where('year', now()->year)->first();

        if (! $budgetYear || BudgetItem::query()->whereBelongsTo($budgetYear)->exists()) {
            return;
        }

        $income = $this->createBudgetItem($budgetYear, BudgetItemType::Income, null, '4', 'Pendapatan Desa (Data Contoh)', 100_000_000, 80_000_000, 1);
        $this->createBudgetItem($budgetYear, BudgetItemType::Income, $income->id, '4.1', 'Pendapatan Asli Desa (Data Contoh)', 60_000_000, 45_000_000, 1);
        $this->createBudgetItem($budgetYear, BudgetItemType::Income, $income->id, '4.2', 'Transfer (Data Contoh)', 40_000_000, 35_000_000, 2);

        $expenses = $this->createBudgetItem($budgetYear, BudgetItemType::Expense, null, '5', 'Belanja Desa (Data Contoh)', 500_000_000, 225_000_000, 2);
        $this->createBudgetItem($budgetYear, BudgetItemType::Expense, $expenses->id, '5.1', 'Penyelenggaraan Pemerintahan (Data Contoh)', 200_000_000, 100_000_000, 1);
        $this->createBudgetItem($budgetYear, BudgetItemType::Expense, $expenses->id, '5.2', 'Pelaksanaan Pembangunan (Data Contoh)', 200_000_000, 80_000_000, 2);
        $this->createBudgetItem($budgetYear, BudgetItemType::Expense, $expenses->id, '5.3', 'Pembinaan Kemasyarakatan (Data Contoh)', 50_000_000, 25_000_000, 3);
        $this->createBudgetItem($budgetYear, BudgetItemType::Expense, $expenses->id, '5.4', 'Pemberdayaan Masyarakat (Data Contoh)', 50_000_000, 20_000_000, 4);

        $financing = $this->createBudgetItem($budgetYear, BudgetItemType::Financing, null, '6', 'Pembiayaan Netto (Data Contoh)', 25_000_000, 10_000_000, 3);
        $this->createBudgetItem($budgetYear, BudgetItemType::Financing, $financing->id, '6.1', 'Penerimaan Pembiayaan (Data Contoh)', 25_000_000, 10_000_000, 1);
    }

    private function createBudgetItem(
        BudgetYear $budgetYear,
        BudgetItemType $type,
        ?int $parentId,
        string $code,
        string $name,
        int $budgetAmount,
        int $realizationAmount,
        int $sortOrder,
    ): BudgetItem {
        return BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => $type,
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'budget_amount' => $budgetAmount,
            'realization_amount' => $realizationAmount,
            'sort_order' => $sortOrder,
        ]);
    }

    private function seedStatistics(): void
    {
        $currentYear = now()->year;
        $datasets = [
            'jumlah-penduduk' => [
                ['Jumlah Penduduk', 2_510, 2_540],
            ],
            'jenis-kelamin' => [
                ['Laki-laki', 1_250, 1_265],
                ['Perempuan', 1_260, 1_275],
            ],
            'kelompok-usia' => [
                ['0-14 tahun', 505, 510],
                ['15-64 tahun', 1_800, 1_820],
                ['65 tahun ke atas', 205, 210],
            ],
            'pekerjaan' => [
                ['Petani', 480, 490],
                ['Pedagang', 200, 205],
                ['Perajin', 80, 82],
                ['Lainnya', 1_750, 1_763],
            ],
            'pendidikan' => [
                ['SD', 500, 505],
                ['SMP', 400, 405],
                ['SMA/SMK', 700, 710],
                ['Perguruan tinggi', 250, 255],
                ['Lainnya', 660, 665],
            ],
            'agama' => [
                ['Islam', 2_400, 2_425],
                ['Kristen', 60, 62],
                ['Katolik', 30, 31],
                ['Hindu', 5, 5],
                ['Buddha', 10, 10],
                ['Lainnya', 5, 7],
            ],
        ];

        foreach ($datasets as $slug => $items) {
            $category = StatisticCategory::query()->where('slug', $slug)->first();

            if (! $category) {
                continue;
            }

            if ($category->description === null) {
                $category->update(['description' => self::DEMO_NOTE]);
            }

            foreach ($items as $sortOrder => [$label, $previousValue, $currentValue]) {
                foreach ([[$currentYear - 1, $previousValue], [$currentYear, $currentValue]] as [$year, $value]) {
                    StatisticItem::query()->firstOrCreate(
                        [
                            'statistic_category_id' => $category->id,
                            'year' => $year,
                            'label' => $label,
                        ],
                        [
                            'value' => $value,
                            'sort_order' => $sortOrder + 1,
                        ],
                    );
                }
            }
        }
    }

    private function seedHighlights(): void
    {
        if (HighlightStat::query()->exists()) {
            return;
        }

        foreach ([
            ['[CONTOH] Penduduk', '2.540', 'jiwa', 'users'],
            ['[CONTOH] Dusun', '3', 'dusun', 'map-pin'],
            ['[CONTOH] Luas Wilayah', '123,45', 'ha', 'map'],
            ['[CONTOH] UMKM', '24', 'unit', 'store'],
        ] as $sortOrder => [$label, $value, $unit, $icon]) {
            HighlightStat::query()->create([
                'label' => $label,
                'value' => $value,
                'unit' => $unit,
                'icon' => $icon,
                'sort_order' => $sortOrder + 1,
                'is_active' => true,
            ]);
        }
    }
}
