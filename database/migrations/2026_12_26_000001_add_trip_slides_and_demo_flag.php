<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Trip Board: the pictures at the top of the board, and a mark for demo trips, which nobody can book. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_posts', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        // The board is for boats: kinds that are gone take the nearest one left.
        DB::table('trip_posts')->where('type', 'boat')->update(['type' => 'houseboat']);
        DB::table('trip_posts')->whereIn('type', ['tour', 'bus', 'car', 'bike'])->update(['type' => 'other']);

        Schema::create('trip_slides', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('title', 100)->nullable();
            $table->string('link', 250)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_slides');
        Schema::table('trip_posts', fn (Blueprint $table) => $table->dropColumn('is_demo'));
    }
};
