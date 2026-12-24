<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A deleted account leaves the lists; its payments, papers and link stay and it can be put back.
        Schema::table('pms_hotels', fn (Blueprint $table) => $table->softDeletes()->index());
    }

    public function down(): void
    {
        Schema::table('pms_hotels', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
