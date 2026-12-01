<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('tracking_number', 100)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('latest_courier_status', 100)->nullable();
            $table->timestamp('last_tracking_sync_at')->nullable();
        });

        Schema::table('order_tracking_updates', function (Blueprint $table): void {
            $table->string('previous_status', 32)->nullable()->after('order_id');
            $table->string('actor_role', 24)->nullable()->after('created_by');
        });

        Schema::table('user_payment_methods', function (Blueprint $table): void {
            $table->boolean('is_default')->default(false)->after('card_exp_year');
        });
    }

    public function down(): void
    {
        Schema::table('user_payment_methods', fn (Blueprint $table) => $table->dropColumn('is_default'));
        Schema::table('order_tracking_updates', fn (Blueprint $table) => $table->dropColumn(['previous_status', 'actor_role']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'tracking_number', 'shipped_at', 'delivered_at', 'latest_courier_status', 'last_tracking_sync_at',
        ]));
    }
};
