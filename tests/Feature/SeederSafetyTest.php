<?php

namespace Tests\Feature;

use App\Models\BudgetYear;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\VillageWebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('desa.super_admin', [
            'name' => 'Seeder Safety Admin',
            'email' => 'seeder-safety@example.invalid',
            'username' => 'seeder-safety-admin',
            'password' => 'SeederSafetyTest-2026!Secure',
        ]);
    }

    public function test_required_seed_data_runs_without_demo_content_by_default(): void
    {
        config()->set('desa.seed_demo', false);

        $this->seed(VillageWebsiteSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertGreaterThan(0, SiteSetting::query()->count());
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('budget_years', 0);
        $this->assertFalse(User::query()->where('username', 'seeder-safety-admin')->firstOrFail()->must_change_password);
    }

    public function test_seeded_super_admin_can_open_the_dashboard_without_a_forced_password_change(): void
    {
        config()->set('desa.seed_demo', false);

        $this->seed(VillageWebsiteSeeder::class);

        $this->post('/admin/login', [
            'identity' => 'seeder-safety-admin',
            'password' => 'SeederSafetyTest-2026!Secure',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk();
    }

    public function test_demo_content_requires_an_explicit_seed_flag(): void
    {
        config()->set('desa.seed_demo', true);

        $this->seed(VillageWebsiteSeeder::class);

        $this->assertGreaterThan(0, Post::query()->count());
        $this->assertGreaterThan(0, BudgetYear::query()->count());
    }
}
