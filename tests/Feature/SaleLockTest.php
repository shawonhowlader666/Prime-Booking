<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleLockTest extends TestCase
{
    /**
     * Two receptionists taking the last room: the second one waits for the lock and must then see
     * the first one's booking, even when its transaction already read something before the lock.
     */
    public function test_a_transaction_sees_what_was_saved_while_it_waited(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('SQLite has one writer at a time.');
        }

        config(['database.connections.second' => config('database.connections.'.DB::getDefaultConnection())]);
        $other = DB::connection('second');
        $other->statement('DROP TABLE IF EXISTS sale_lock_probe');
        $other->statement('CREATE TABLE sale_lock_probe (id INT PRIMARY KEY) ENGINE=InnoDB');

        try {
            $seen = DB::transaction(function () use ($other) {
                DB::table('sale_lock_probe')->count();
                $other->table('sale_lock_probe')->insert(['id' => 1]);

                return DB::table('sale_lock_probe')->count();
            });
        } finally {
            $other->statement('DROP TABLE sale_lock_probe');
            DB::purge('second');
        }

        $this->assertSame(1, $seen);
    }
}
