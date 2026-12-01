<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('agent_categories', 'deleted_at')) {
            Schema::table('agent_categories', fn (Blueprint $table) => $table->timestamp('deleted_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agent_categories', 'deleted_at')) Schema::table('agent_categories', fn (Blueprint $table) => $table->dropColumn('deleted_at'));
    }
};
