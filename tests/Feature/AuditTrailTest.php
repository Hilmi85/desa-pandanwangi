<?php

namespace Tests\Feature;

use App\Admin\AuditTrail;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_values_remove_sensitive_keys_recursively(): void
    {
        app(AuditTrail::class)->record(
            'update',
            'App\\Models\\User',
            'Memperbarui akun admin',
            ['name' => 'Nama lama', 'password' => 'jangan-catatan', 'profile' => ['email' => 'desa@example.test', 'two_factor_secret' => 'totp-rahasia']],
            ['name' => 'Nama baru', 'new_password' => 'jangan-catatan', 'session' => ['access_token' => 'token-rahasia', 'role' => 'admin_konten']],
        );

        $log = AuditLog::query()->sole();

        $this->assertSame([
            'name' => 'Nama lama',
            'profile' => ['email' => 'desa@example.test'],
        ], $log->old_values);
        $this->assertSame([
            'name' => 'Nama baru',
            'session' => ['role' => 'admin_konten'],
        ], $log->new_values);
    }
}
