<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenanceSetting extends Model
{
    protected $fillable = [
        'is_active',
        'status',
        'message',
        'scheduled_start_at',
        'expected_end_at',
        'reminder_at',
        'reminder_sent_at',
        'activated_at',
        'deactivated_at',
        'scheduled_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'scheduled_start_at' => 'immutable_datetime',
            'expected_end_at' => 'immutable_datetime',
            'reminder_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'activated_at' => 'immutable_datetime',
            'deactivated_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
