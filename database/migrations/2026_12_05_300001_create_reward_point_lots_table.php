<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reward points are kept in lots: every credit (a stay, a refund, an admin grant) is one lot
 * with its own release date and expiry date. Spending takes from the lot that expires first.
 *
 * - pending:   earned on a booking, not usable until the stay is over (release_at)
 * - available: usable; `remaining` is what is left of it
 * - spent:     fully used
 * - expired:   reached expires_at with points left; those points were removed from the wallet
 * - cancelled: the booking was cancelled before the points were released
 *
 * Invariant: user_rewards.points_balance = SUM(remaining) of the user's available lots.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reward_point_lots')) {
            Schema::create('reward_point_lots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('reward_transaction_id')->nullable()->constrained('reward_transactions')->nullOnDelete();
                $table->string('source', 30);
                $table->unsignedInteger('points');
                $table->unsignedInteger('remaining')->default(0);
                $table->string('status', 20)->default('available');
                $table->timestamp('release_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('expiry_notified_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status', 'expires_at']);
                $table->index(['status', 'release_at']);
                $table->index(['status', 'expires_at']);
            });
        }

        // Points already in wallets become one lot each. Their validity starts today, so no
        // guest loses points to a rule that did not exist when they were earned.
        $months = (int) (DB::table('site_settings')->where('key', 'reward_points_validity_months')->value('value') ?? 0);
        $now    = now();

        DB::table('user_rewards')->where('points_balance', '>', 0)->orderBy('id')->chunkById(500, function ($wallets) use ($months, $now) {
            foreach ($wallets as $wallet) {
                $tracked = (int) DB::table('reward_point_lots')
                    ->where('user_id', $wallet->user_id)
                    ->where('status', 'available')
                    ->sum('remaining');
                $gap = (int) $wallet->points_balance - $tracked;

                if ($gap > 0) {
                    DB::table('reward_point_lots')->insert([
                        'user_id'    => $wallet->user_id,
                        'source'     => 'opening_balance',
                        'points'     => $gap,
                        'remaining'  => $gap,
                        'status'     => 'available',
                        'expires_at' => $months > 0 ? $now->copy()->addMonths($months) : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_point_lots');
    }
};
