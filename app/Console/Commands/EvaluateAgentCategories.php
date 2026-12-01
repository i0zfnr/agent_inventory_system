<?php

namespace App\Console\Commands;

use App\Services\AgentCategoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EvaluateAgentCategories extends Command
{
    protected $signature = 'agents:evaluate-categories';
    protected $description = 'Recalculate eligible automatic Agent category promotions.';

    public function handle(AgentCategoryService $categories): int
    {
        $evaluated = 0; $promoted = 0;
        DB::table('users')->where('role', 'agent')->orderBy('id')->chunkById(200, function ($agents) use ($categories, &$evaluated, &$promoted): void {
            foreach ($agents as $agent) { $evaluated++; if ($categories->evaluate((int) $agent->id)) $promoted++; }
        });
        $this->info("Evaluated {$evaluated} Agent(s); promoted {$promoted}.");
        return self::SUCCESS;
    }
}
