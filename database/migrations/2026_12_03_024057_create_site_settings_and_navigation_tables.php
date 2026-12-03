<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->enum('group', ['identity', 'contact', 'social', 'seo', 'appearance']);
            $table->string('key');
            $table->longText('value')->nullable();
            $table->enum('type', ['text', 'image', 'json', 'bool'])->default('text');
            $table->timestamps();
            $table->unique(['group', 'key'], 'site_settings_group_key_unique');
        });

        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->foreignId('media_id')->index()->constrained('media')->restrictOnDelete();
            $table->string('link_url')->nullable();
            $table->string('button_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('start_at')->nullable()->index();
            $table->timestamp('end_at')->nullable()->index();
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'banners_active_sort_order_index');
        });

        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->index()->constrained('menu_items')->nullOnDelete();
            $table->string('label');
            $table->string('url')->nullable();
            $table->string('route_name')->nullable();
            $table->enum('target', ['_self', '_blank'])->default('_self');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->enum('location', ['header', 'footer'])->default('header');
            $table->timestamps();
            $table->index(['location', 'is_active', 'sort_order'], 'menu_items_location_active_order_index');
        });

        Schema::create('quick_links', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->string('icon')->nullable();
            $table->string('url');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'quick_links_active_sort_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_links');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('site_settings');
    }
};
