<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['news', 'announcement'])->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->foreignId('category_id')->nullable()->index()->constrained('categories')->nullOnDelete();
            $table->foreignId('thumbnail_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamp('expired_at')->nullable()->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'status', 'published_at'], 'posts_type_status_published_index');
        });

        Schema::create('post_tag', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->index()->constrained('posts')->cascadeOnDelete();
            $table->foreignId('tag_id')->index()->constrained('tags')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'tag_id'], 'post_tag_post_tag_unique');
        });

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('description');
            $table->string('location_name')->nullable();
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->dateTime('start_at')->index();
            $table->dateTime('end_at')->nullable()->index();
            $table->boolean('is_all_day')->default(false);
            $table->foreignId('thumbnail_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('organizer')->nullable();
            $table->string('contact_person')->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'start_at'], 'events_status_start_index');
        });

        Schema::create('galleries', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('description')->nullable();
            $table->foreignId('category_id')->nullable()->index()->constrained('categories')->nullOnDelete();
            $table->foreignId('cover_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->date('event_date')->nullable()->index();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gallery_id')->index()->constrained('galleries')->cascadeOnDelete();
            $table->enum('type', ['photo', 'video'])->index();
            $table->foreignId('media_id')->nullable()->index()->constrained('media')->restrictOnDelete();
            $table->string('video_url')->nullable();
            $table->text('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['gallery_id', 'sort_order'], 'gallery_items_gallery_order_index');
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->index()->constrained('categories')->nullOnDelete();
            $table->string('document_number')->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->foreignId('file_media_id')->index()->constrained('media')->restrictOnDelete();
            $table->boolean('is_public')->default(false)->index();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['year', 'status'], 'documents_year_status_index');
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('category_id')->nullable()->index()->constrained('categories')->nullOnDelete();
            $table->string('icon')->nullable();
            $table->string('estimated_time')->nullable();
            $table->string('cost_info')->nullable();
            $table->foreignId('form_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->text('whatsapp_template')->nullable();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'sort_order'], 'services_status_sort_order_index');
        });

        Schema::create('service_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->index()->constrained('services')->cascadeOnDelete();
            $table->text('requirement');
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['service_id', 'sort_order'], 'service_requirements_service_order_index');
        });

        Schema::create('service_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->index()->constrained('services')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['service_id', 'step_number'], 'service_steps_service_step_unique');
        });

        Schema::create('potentials', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['umkm', 'tourism', 'product'])->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->longText('description');
            $table->foreignId('category_id')->nullable()->index()->constrained('categories')->nullOnDelete();
            $table->decimal('price_min', 18, 2)->nullable();
            $table->decimal('price_max', 18, 2)->nullable();
            $table->text('price_note')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('owner_name')->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('website_url')->nullable();
            $table->json('opening_hours')->nullable();
            $table->text('ticket_info')->nullable();
            $table->foreignId('cover_media_id')->nullable()->index()->constrained('media')->nullOnDelete();
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'status', 'category_id'], 'potentials_type_status_category_index');
        });

        Schema::create('potential_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('potential_id')->index()->constrained('potentials')->cascadeOnDelete();
            $table->foreignId('media_id')->index()->constrained('media')->restrictOnDelete();
            $table->text('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['potential_id', 'sort_order'], 'potential_images_potential_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('potential_images');
        Schema::dropIfExists('potentials');
        Schema::dropIfExists('service_steps');
        Schema::dropIfExists('service_requirements');
        Schema::dropIfExists('services');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('galleries');
        Schema::dropIfExists('events');
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('posts');
    }
};
