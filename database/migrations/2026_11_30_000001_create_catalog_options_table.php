<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Reusable option lists for the admin and vendor listing forms (room names,
 * bed types, amenities, photo categories ...). See App\Models\CatalogOption.
 * Filled only with values listings already use; admins and vendors add the rest.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('catalog_options')) {
            Schema::create('catalog_options', function (Blueprint $table) {
                $table->id();
                $table->string('group', 40);
                $table->string('label', 120);
                $table->string('slug', 140);
                $table->string('icon', 60)->nullable();
                $table->unsignedInteger('sort_order')->default(500);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['group', 'slug']);
                $table->index(['group', 'is_active', 'sort_order']);
            });
        }

        Artisan::call('catalog:sync');
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_options');
    }
};
