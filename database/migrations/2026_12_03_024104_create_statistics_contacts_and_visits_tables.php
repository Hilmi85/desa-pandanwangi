<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statistic_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('chart_type', ['bar', 'pie', 'line', 'number'])->default('bar');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'statistic_categories_active_order_index');
        });

        Schema::create('statistic_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('statistic_category_id')->index()->constrained('statistic_categories')->cascadeOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->string('label');
            $table->decimal('value', 18, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['statistic_category_id', 'year', 'label'], 'statistic_items_category_year_label_unique');
        });

        Schema::create('highlight_stats', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->text('value');
            $table->string('unit')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'highlight_stats_active_order_index');
        });

        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('contact');
            $table->text('message');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->foreignId('read_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['is_read', 'created_at'], 'contact_messages_read_created_index');
        });

        Schema::create('daily_visits', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedBigInteger('visits_count')->default(0);
            $table->unsignedBigInteger('unique_visitors_count')->default(0);
            $table->timestamps();
        });

        Schema::create('page_visits', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->index();
            $table->string('path', 512);
            $table->string('content_type')->nullable();
            $table->unsignedBigInteger('content_id')->nullable();
            $table->unsignedBigInteger('visits_count')->default(0);
            $table->timestamps();
            $table->unique(['date', 'path'], 'page_visits_date_path_unique');
            $table->index(['content_type', 'content_id'], 'page_visits_content_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
        Schema::dropIfExists('daily_visits');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('highlight_stats');
        Schema::dropIfExists('statistic_items');
        Schema::dropIfExists('statistic_categories');
    }
};
