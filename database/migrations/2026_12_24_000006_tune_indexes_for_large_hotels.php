<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What the month totals, staff reports and the bell on every page read, held in the index itself. */
    private const NEW = [
        'reservations' => ['idx_reservations_overbooked', ['hotel_id', 'is_overbooked', 'status']],
        'payments' => ['idx_payments_totals', ['hotel_id', 'created_at', 'status', 'payment_method', 'amount']],
        'folio_items' => ['idx_folio_items_totals', ['hotel_id', 'posted_at', 'item_type', 'total_amount']],
        'housekeeping_tasks' => ['idx_hk_staff_report', ['hotel_id', 'created_at', 'assigned_to_user_id', 'status']],
        'attendances' => ['idx_attendances_day', ['hotel_id', 'date']],
    ];

    /** The same columns in the same order as another index of the table: only slows saving. */
    private const DOUBLE = [
        'folios' => ['idx_folios_hotel_status', ['hotel_id', 'status']],
        'folio_items' => ['idx_folio_items_hotel_folio', ['hotel_id', 'folio_id']],
        'rooms' => ['idx_rooms_type', ['hotel_id', 'room_type_id']],
        'payments' => ['payments_hotel_id_created_at_index', ['hotel_id', 'created_at']],
    ];

    public function up(): void
    {
        $this->add(self::NEW);
        $this->drop(self::DOUBLE);
    }

    public function down(): void
    {
        $this->add(self::DOUBLE);
        $this->drop(self::NEW);
    }

    private function add(array $indexes): void
    {
        foreach ($indexes as $table => [$name, $columns]) {
            if (! Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    private function drop(array $indexes): void
    {
        foreach ($indexes as $table => [$name]) {
            if (Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }
};
