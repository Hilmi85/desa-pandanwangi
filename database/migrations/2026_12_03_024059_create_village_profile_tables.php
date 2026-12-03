<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('singleton_key')->default('main')->unique();
            $table->longText('history')->nullable();
            $table->text('vision')->nullable();
            $table->longText('mission')->nullable();
            $table->decimal('area_size_ha', 12, 2)->nullable();
            $table->string('boundary_north')->nullable();
            $table->string('boundary_south')->nullable();
            $table->string('boundary_east')->nullable();
            $table->string('boundary_west')->nullable();
            $table->unsignedInteger('altitude')->nullable();
            $table->text('climate_notes')->nullable();
            $table->longText('geography_description')->nullable();
            $table->text('demography_description')->nullable();
            $table->foreignId('boundary_map_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER village_profiles_singleton_insert BEFORE INSERT ON village_profiles WHEN NEW.singleton_key <> 'main' BEGIN SELECT RAISE(ABORT, 'village_profiles singleton_key must be main'); END");
            DB::statement("CREATE TRIGGER village_profiles_singleton_update BEFORE UPDATE OF singleton_key ON village_profiles WHEN NEW.singleton_key <> 'main' BEGIN SELECT RAISE(ABORT, 'village_profiles singleton_key must be main'); END");
        } else {
            DB::statement("ALTER TABLE village_profiles ADD CONSTRAINT village_profiles_singleton_check CHECK (singleton_key = 'main')");
        }

        Schema::create('village_officials', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('position');
            $table->foreignId('photo_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->index()->constrained('village_officials')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('whatsapp', 30)->nullable();
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'village_officials_active_order_index');
        });

        Schema::create('hamlets', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('head_name')->nullable();
            $table->unsignedSmallInteger('rt_count')->nullable();
            $table->unsignedSmallInteger('rw_count')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hamlets');
        Schema::dropIfExists('village_officials');
        Schema::dropIfExists('village_profiles');
    }
};
