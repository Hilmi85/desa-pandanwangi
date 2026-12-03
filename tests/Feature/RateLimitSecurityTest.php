<?php

namespace Tests\Feature;

use App\Models\StatisticCategory;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RateLimitSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_public_search_is_limited_to_thirty_requests_per_minute(): void
    {
        for ($request = 0; $request < 30; $request++) {
            $this->get('/cari?q=a')->assertOk();
        }

        $this->get('/cari?q=a')->assertTooManyRequests();
    }

    public function test_media_upload_is_limited_to_thirty_requests_per_minute(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminKonten]);
        $this->actingAs($admin);

        for ($request = 0; $request < 30; $request++) {
            $this->post('/admin/media', [])->assertStatus(422);
        }

        $this->post('/admin/media', [])->assertTooManyRequests();
    }

    public function test_statistics_import_save_is_limited_to_ten_requests_per_minute(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminKonten]);
        $category = StatisticCategory::query()->create([
            'name' => 'Statistik uji',
            'slug' => 'statistik-uji-rate-limit',
            'chart_type' => 'bar',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        for ($request = 0; $request < 10; $request++) {
            $this->post(route('admin.statistics.data.import.save', $category))->assertStatus(422);
        }

        $this->post(route('admin.statistics.data.import.save', $category))->assertTooManyRequests();
    }
}
