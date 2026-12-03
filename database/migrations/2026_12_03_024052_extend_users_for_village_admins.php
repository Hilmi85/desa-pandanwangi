<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('password', 'password_hash');
            $table->string('username')->nullable()->unique();
            $table->enum('role', ['super_admin', 'admin_konten'])->default('admin_konten')->index();
            $table->foreignId('avatar_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable()->index();
            $table->timestamp('last_login_at')->nullable();
            $table->ipAddress('last_login_ip')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->softDeletes();
        });

        DB::table('users')->whereNull('username')->orderBy('id')->get(['id', 'email'])->each(function (object $user): void {
            $baseUsername = Str::slug(Str::before($user->email, '@')) ?: "user-{$user->id}";
            $username = $baseUsername;
            $suffix = 2;

            while (DB::table('users')->where('username', $username)->exists()) {
                $username = "{$baseUsername}-{$suffix}";
                $suffix++;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['avatar_media_id']);
            $table->dropIndex('users_avatar_media_id_index');
            $table->dropUnique('users_username_unique');
            $table->dropIndex('users_role_index');
            $table->dropIndex('users_is_active_index');
            $table->dropIndex('users_locked_until_index');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username',
                'role',
                'avatar_media_id',
                'is_active',
                'failed_login_count',
                'locked_until',
                'last_login_at',
                'last_login_ip',
                'must_change_password',
            ]);
            $table->renameColumn('password_hash', 'password');
        });
    }
};
