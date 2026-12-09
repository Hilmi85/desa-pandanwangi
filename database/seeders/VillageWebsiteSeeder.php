<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class VillageWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            InitialAdminSeeder::class,
            SiteSettingsSeeder::class,
            StaticPagesSeeder::class,
            CatalogSeeder::class,
        ]);

        if (config('desa.seed_demo', false)) {
            $this->call([
                SampleContentSeeder::class,
                SupplementalDemoSeeder::class,
                HomepageDemoSeeder::class,
            ]);
        }
    }
}
