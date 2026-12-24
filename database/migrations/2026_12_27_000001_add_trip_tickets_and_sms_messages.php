<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_bookings', function (Blueprint $table) {
            $table->string('ticket_code', 24)->nullable()->unique();
            $table->timestamp('checked_in_at')->nullable();
            $table->unsignedBigInteger('checked_in_by')->nullable();
            $table->timestamp('reminded_at')->nullable();
        });
        Schema::table('trip_posts', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable();
        });
        DB::table('trip_bookings')->whereNull('ticket_code')->orderBy('id')->pluck('id')
            ->each(fn ($id) => DB::table('trip_bookings')->where('id', $id)->update(['ticket_code' => Str::random(14)]));

        // Text messages waiting to go out, and what the gateway answered.
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('message', 480);
            $table->string('status', 12)->default('queued')->index(); // queued, sending, sent, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('answer', 300)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
        Schema::table('trip_posts', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::table('trip_bookings', function (Blueprint $table) {
            $table->dropUnique(['ticket_code']);
            $table->dropColumn(['ticket_code', 'checked_in_at', 'checked_in_by', 'reminded_at']);
        });
    }
};
