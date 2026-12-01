<?php

namespace App\Console\Commands;

use App\Services\MaintenanceScheduleService;
use Illuminate\Console\Command;

class ProcessMaintenanceSchedule extends Command
{
    protected $signature = 'ais:process-maintenance-schedule';

    protected $description = 'Send due AIS maintenance reminders and activate scheduled maintenance';

    public function handle(MaintenanceScheduleService $maintenance): int
    {
        $maintenance->processScheduledMaintenance();
        $this->info('AIS maintenance schedule processed.');

        return self::SUCCESS;
    }
}
