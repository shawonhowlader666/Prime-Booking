<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Loyalty programmes guests can link in the "Select your rewards program" modal.
 * Only partners an admin adds here are offered; nothing is seeded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reward_partners')) {
            return;
        }

        Schema::create('reward_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 60)->unique();
            $table->string('category', 30);
            $table->string('subtitle', 120)->nullable();
            $table->string('rate_text', 120)->nullable();
            $table->string('id_label', 120)->nullable();
            $table->string('id_placeholder', 160)->nullable();
            $table->string('logo_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_partners');
    }
};
