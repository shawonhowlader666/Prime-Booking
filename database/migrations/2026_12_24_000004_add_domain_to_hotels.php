<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            // The hotel's own web address, like hotelpospbilash.com. Links use it once it was seen working.
            $table->string('domain', 191)->nullable()->unique();
            $table->timestamp('domain_ready_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->dropUnique(['domain']);
            $table->dropColumn(['domain', 'domain_ready_at']);
        });
    }
};
