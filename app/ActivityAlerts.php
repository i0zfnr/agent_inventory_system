<?php

namespace App;

use Illuminate\Support\Facades\DB;

class ActivityAlerts
{
    public static function send(string $message, ?int $userId = null, ?int $orderId = null): void
    {
        $recipients = DB::table('users')->where('role', 'admin')->pluck('id');
        if ($userId !== null) {
            $recipients->push($userId);
        }
        if ($orderId !== null) {
            $assigned = DB::table('orders')->where('id', $orderId)->value('assigned_to');
            if ($assigned) {
                $recipients->push($assigned);
            }
        }
        foreach ($recipients->unique() as $recipient) {
            DB::table('activity_notifications')->insert([
                'user_id' => $recipient, 'message' => $message, 'order_id' => $orderId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
