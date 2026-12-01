<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'status'], 'users_role_status_idx');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['status', 'stock'], 'products_status_stock_idx');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'orders_user_created_idx');
            $table->index(['assigned_to', 'status'], 'orders_assigned_status_idx');
            $table->index(['status', 'payment_status'], 'orders_status_payment_idx');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['order_id', 'status'], 'payments_order_status_idx');
            $table->index(['status', 'reviewed_at'], 'payments_status_reviewed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_order_status_idx');
            $table->dropIndex('payments_status_reviewed_idx');
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_user_created_idx');
            $table->dropIndex('orders_assigned_status_idx');
            $table->dropIndex('orders_status_payment_idx');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_status_stock_idx');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_status_idx');
        });
    }
};
