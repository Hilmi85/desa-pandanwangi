<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->string('title');
            $table->enum('status', ['draft', 'published'])->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('budget_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_year_id')->index()->constrained('budget_years')->cascadeOnDelete();
            $table->enum('type', ['income', 'expense', 'financing'])->index();
            $table->foreignId('parent_id')->nullable()->index()->constrained('budget_items')->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->decimal('budget_amount', 18, 2);
            $table->decimal('realization_amount', 18, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['budget_year_id', 'type', 'sort_order'], 'budget_items_year_type_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budget_years');
    }
};
