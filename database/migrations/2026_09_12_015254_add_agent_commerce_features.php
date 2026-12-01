<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agent_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('agent_category_id')->nullable()->constrained()->nullOnDelete();
            $table->text('address')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')->default('bank_transfer');
            $table->string('paylater_status')->nullable();
            $table->date('payment_due_date')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->string('proof_disk')->default('public');
        });
        /** Existing uploads have no independent confirmation; retain them for review. */
        DB::table('orders')->whereExists(function (Builder $query): void {
            $query->selectRaw('1')->from('payments')->whereColumn('payments.order_id', 'orders.id');
        })->update(['payment_status' => 'unpaid']);
        foreach (['cart_items', 'favourites'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                if ($name === 'cart_items') {
                    $table->unsignedInteger('quantity');
                }
                $table->timestamps();
                $table->unique(['user_id', 'product_id']);
            });
        }
        Schema::create('activity_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message');
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number')->unique();
            $table->json('snapshot');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('activity_notifications');
        Schema::dropIfExists('favourites');
        Schema::dropIfExists('cart_items');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'reviewed_at', 'review_note', 'proof_disk']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['payment_method', 'paylater_status', 'payment_due_date']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agent_category_id');
            $table->dropColumn('address');
        });
        Schema::dropIfExists('agent_categories');
    }
};
