<?php

namespace App\Services;

use App\Services\CourierTracking\JntTrackingProvider;
use App\Services\CourierTracking\NinjaVanTrackingProvider;

class CourierTrackingService
{
    public function provider(string $courier): object
    {
        return match ($courier) {
            'jtexpress' => app(JntTrackingProvider::class),
            'ninjavan' => app(NinjaVanTrackingProvider::class),
            default => throw new \InvalidArgumentException('Unsupported courier.'),
        };
    }

    public function synchronizationAvailability(string $courier): array
    {
        return $this->provider($courier)->availability();
    }
}
