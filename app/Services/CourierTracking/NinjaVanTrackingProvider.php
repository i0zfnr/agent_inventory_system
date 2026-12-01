<?php

namespace App\Services\CourierTracking;

class NinjaVanTrackingProvider
{
    public function availability(): array
    {
        return ['available' => false, 'message' => 'Ninja Van tracking synchronization is unavailable until official credentials and API access are configured.'];
    }
}
