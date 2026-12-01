<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_categories', function (Blueprint $table): void {
            $table->unsignedInteger('level')->default(1);
            $table->boolean('is_default')->default(false);
            $table->boolean('automatic_promotion_enabled')->default(false);
            $table->unsignedInteger('minimum_completed_orders')->nullable();
            $table->decimal('minimum_purchase_amount', 12, 2)->nullable();
            $table->unsignedInteger('minimum_account_age_days')->nullable();
            $table->decimal('maximum_cancellation_rate', 5, 2)->nullable();
            $table->boolean('require_good_paylater_standing')->default(false);
        });

        Schema::create('agent_category_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('from_category_id')->nullable()->constrained('agent_categories')->nullOnDelete();
            $table->foreignId('to_category_id')->constrained('agent_categories')->nullOnDelete();
            $table->string('change_type', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['agent_id', 'created_at']);
        });

        DB::transaction(function (): void {
            $categories = DB::table('agent_categories')->orderBy('id')->get();
            $default = $categories->first(fn ($category) => strtolower($category->name) === 'regular agent');
            if (! $default) {
                $id = DB::table('agent_categories')->insertGetId([
                    'name' => 'Regular Agent', 'description' => 'Default category for newly registered agents.',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $default = DB::table('agent_categories')->find($id);
            }
            DB::table('agent_categories')->where('id', $default->id)->update([
                'name' => 'Regular Agent', 'description' => $default->description ?: 'Default category for newly registered agents.',
                'level' => 1, 'is_default' => true, 'automatic_promotion_enabled' => false,
            ]);
            $level = 2;
            foreach ($categories as $category) {
                if ($category->id === $default->id) continue;
                DB::table('agent_categories')->where('id', $category->id)->update(['level' => $level++, 'is_default' => false]);
            }
            $invalid = DB::table('users')->where('role', 'agent')->where(function ($query): void {
                $query->whereNull('agent_category_id')->orWhereNotIn('agent_category_id', DB::table('agent_categories')->select('id'));
            })->pluck('id');
            foreach ($invalid as $agentId) {
                DB::table('users')->where('id', $agentId)->update(['agent_category_id' => $default->id]);
                DB::table('agent_category_history')->insert([
                    'agent_id' => $agentId, 'from_category_id' => null, 'to_category_id' => $default->id,
                    'change_type' => 'fallback', 'reason' => 'Assigned to the system default during category migration.', 'created_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_category_history');
        Schema::table('agent_categories', function (Blueprint $table): void {
            $table->dropColumn(['level', 'is_default', 'automatic_promotion_enabled', 'minimum_completed_orders', 'minimum_purchase_amount', 'minimum_account_age_days', 'maximum_cancellation_rate', 'require_good_paylater_standing']);
        });
    }
};
