<?php

namespace App\Services\CourierTracking;

class JntTrackingProvider
{
    public function availability(): array
    {
        return ['available' => false, 'message' => 'J&T tracking synchronization is unavailable until official credentials and API access are configured.'];
    }
}
