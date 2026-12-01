<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku')->unique();
            $t->string('name');
            $t->string('category')->nullable();
            $t->text('description')->nullable();
            $t->decimal('price', 12, 2);
            $t->unsignedInteger('stock')->default(0);
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->decimal('total_amount', 12, 2);
            $t->enum('status', ['pending', 'processing', 'shipped', 'out_for_delivery', 'completed', 'cancelled'])->default('pending');
            $t->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 12, 2);
            $t->decimal('subtotal', 12, 2);
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->decimal('amount', 12, 2);
            $t->enum('method', ['bank_transfer', 'cash', 'online'])->default('bank_transfer');
            $t->string('receipt_path')->nullable();
            $t->timestamp('receipt_uploaded_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
