<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Roles a hotel has added, or built-in roles it has changed.
        Schema::create('hotel_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->string('key', 30);
            $table->string('name', 60);
            $table->string('description')->nullable();
            $table->json('permissions');
            $table->timestamps();
            $table->unique(['hotel_id', 'key']);
        });

        Schema::table('hotels', function (Blueprint $table) {
            $table->json('modules')->nullable();              // null = every module
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('availability_synced_at')->nullable();
            $table->unsignedTinyInteger('star_rating')->default(0);
            $table->string('bin_number', 50)->nullable();    // VAT registration, printed on bills
        });

        Schema::table('room_types', function (Blueprint $table) {
            $table->unsignedBigInteger('prime_booking_room_id')->nullable();
            $table->foreignId('bed_type_id')->nullable()->constrained('bed_types')->nullOnDelete();
            $table->foreignId('room_size_id')->nullable()->constrained('room_sizes')->nullOnDelete();
            $table->unique(['hotel_id', 'prime_booking_room_id'], 'uniq_room_type_pb_room');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->string('ota_reference', 60)->nullable();        // Prime Booking booking reference
            $table->unsignedSmallInteger('ota_unit')->nullable();   // 1..n when one booking has several rooms
            $table->unsignedBigInteger('ota_version')->nullable();  // last applied change, so an old message cannot undo a new one
            $table->boolean('is_overbooked')->default(false);
            $table->foreignId('agent_id')->nullable()->constrained('commissions')->nullOnDelete();
            $table->string('promo_code', 50)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('no_show_at')->nullable();
            $table->unique(['hotel_id', 'ota_reference', 'ota_unit'], 'uniq_reservation_ota_unit');
            $table->index(['hotel_id', 'room_type_id', 'status', 'check_in_date', 'check_out_date'], 'idx_reservation_type_nights');
            $table->dropUnique(['idempotency_key']);
            $table->unique(['hotel_id', 'idempotency_key'], 'uniq_reservation_hotel_idem');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->unique(['hotel_id', 'idempotency_key'], 'uniq_payment_hotel_idem');
        });

        // One charge of a kind per folio per night: a repeated night audit cannot charge twice.
        Schema::table('folio_items', function (Blueprint $table) {
            $table->date('service_date')->nullable();
            $table->unique(['folio_id', 'item_type', 'service_date'], 'uniq_folio_night_charge');
        });

        Schema::create('room_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained('room_types')->cascadeOnDelete();
            $table->string('token', 64);
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->unsignedSmallInteger('units')->default(1);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['hotel_id', 'token']);
            $table->index(['room_type_id', 'expires_at']);
        });

        // Signed requests already accepted: blocks replays and repeats the first answer on a retry.
        Schema::create('platform_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 64)->unique();
            $table->string('method', 8);
            $table->string('path');
            $table->string('body_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('support_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('actor');                    // who on Prime Booking opened the hotel
            $table->string('reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        // Prime Booking is the only super admin. The PMS no longer has that role.
        DB::table('users')->where('role', 'SUPERADMIN')->whereNotNull('hotel_id')->update(['role' => 'HOTEL_OWNER']);
        DB::table('users')->where('role', 'SUPERADMIN')->update(['is_active' => false]);

        $this->encryptGatewaySecrets();
    }

    /** Gateway keys were stored as plain text. Rows already encrypted are left alone. */
    private function encryptGatewaySecrets(): void
    {
        DB::table('hotel_payment_gateways')->orderBy('id')->each(function ($row) {
            $changes = [];
            foreach (['secret_key', 'webhook_secret'] as $column) {
                if (filled($row->$column)) {
                    try {
                        Crypt::decryptString($row->$column);
                    } catch (DecryptException) {
                        $changes[$column] = Crypt::encryptString($row->$column);
                    }
                }
            }
            if ($changes !== []) {
                DB::table('hotel_payment_gateways')->where('id', $row->id)->update($changes);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_logins');
        Schema::dropIfExists('platform_requests');
        Schema::dropIfExists('room_holds');

        // Foreign keys on MySQL need an index that starts with folio_id before the unique one goes.
        Schema::table('folio_items', function (Blueprint $table) {
            $table->index('folio_id', 'idx_folio_items_folio');
            $table->dropUnique('uniq_folio_night_charge');
            $table->dropColumn('service_date');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('uniq_payment_hotel_idem');
            $table->unique('idempotency_key');
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique('uniq_reservation_ota_unit');
            $table->dropUnique('uniq_reservation_hotel_idem');
            $table->dropIndex('idx_reservation_type_nights');
            $table->unique('idempotency_key');
            $table->dropConstrainedForeignId('agent_id');
            $table->dropColumn(['promo_code', 'discount_amount', 'ota_reference', 'ota_unit', 'ota_version', 'is_overbooked', 'cancelled_at', 'no_show_at']);
        });
        Schema::table('room_types', function (Blueprint $table) {
            $table->index('hotel_id', 'idx_room_types_hotel');
            $table->dropUnique('uniq_room_type_pb_room');
            $table->dropConstrainedForeignId('bed_type_id');
            $table->dropConstrainedForeignId('room_size_id');
            $table->dropColumn('prime_booking_room_id');
        });
        Schema::table('hotels', fn (Blueprint $table) => $table->dropColumn(['modules', 'archived_at', 'availability_synced_at', 'bin_number', 'star_rating']));
        Schema::dropIfExists('hotel_roles');
    }
};
