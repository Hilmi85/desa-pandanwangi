<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('site_settings')->updateOrInsert(
            ['group' => 'appearance', 'key' => 'maintenance_mode'],
            ['value' => 'false', 'type' => 'bool', 'created_at' => now(), 'updated_at' => now()],
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('site_settings')->where('group', 'appearance')->where('key', 'maintenance_mode')->delete();
    }
};
