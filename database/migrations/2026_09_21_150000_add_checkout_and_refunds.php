<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_name')->nullable();
            $table->string('delivery_phone', 30)->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('courier')->nullable();
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->uuid('checkout_token')->nullable()->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
        });
        Schema::table('order_items', fn (Blueprint $table) => $table->string('product_name')->nullable());
        Schema::table('payments', fn (Blueprint $table) => $table->decimal('refunded_amount', 12, 2)->default(0));
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method');
            $table->string('status')->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_reference')->nullable();
            $table->timestamps();
        });
        Schema::create('refund_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_request_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_events');
        Schema::dropIfExists('refund_requests');
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('refunded_amount'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('product_name'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['delivery_name', 'delivery_phone', 'delivery_address', 'courier', 'delivery_fee', 'checkout_token', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
