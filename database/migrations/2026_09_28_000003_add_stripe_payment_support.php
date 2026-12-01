<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('stripe_customer_id')->nullable()->unique();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('provider')->nullable();
            $table->string('provider_payment_intent_id')->nullable()->unique();
        });

        Schema::create('user_payment_methods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_payment_method_id')->unique();
            $table->string('card_brand', 32);
            $table->string('card_last_four', 4);
            $table->unsignedTinyInteger('card_exp_month');
            $table->unsignedSmallInteger('card_exp_year');
            $table->timestamps();
            $table->unique(['user_id', 'stripe_payment_method_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_payment_methods');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['provider_payment_intent_id']);
            $table->dropColumn(['provider', 'provider_payment_intent_id']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['stripe_customer_id']);
            $table->dropColumn('stripe_customer_id');
        });
    }
};
