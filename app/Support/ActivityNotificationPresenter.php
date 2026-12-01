<?php

namespace App\Support;

class ActivityNotificationPresenter
{
    public function category(string $message): string
    {
        $text = strtolower($message);

        return match (true) {
            str_contains($text, 'maintenance') && str_contains($text, 'cancel') => 'Maintenance Cancelled',
            str_contains($text, 'maintenance') => 'Scheduled Maintenance',
            str_contains($text, 'payment'), str_contains($text, 'paylater') => 'Payment',
            str_contains($text, 'refund'), str_contains($text, 'cancel') => 'Refund',
            str_contains($text, 'stock'), str_contains($text, 'product'), str_contains($text, 'inventory') => 'Inventory / System',
            str_contains($text, 'agent'), str_contains($text, 'category'), str_contains($text, 'profile'), str_contains($text, 'staff') => 'Agents / Accounts',
            default => 'Order',
        };
    }

    public function destination(object $notification, ?string $role): ?string
    {
        if (! empty($notification->order_id)) {
            return route($role === 'agent' ? 'agent.orders' : 'staff.orders', ['search' => $notification->order_id]);
        }

        $message = strtolower($notification->message ?? '');

        if (str_contains($message, 'payment') || str_contains($message, 'paylater')) {
            return route($role === 'agent' ? 'agent.payments' : 'staff.payments');
        }

        if (str_contains($message, 'staff')) {
            return match ($role) {
                'admin' => route('admin.staff'),
                'staff' => route('profile'),
                default => null,
            };
        }

        if (str_contains($message, 'agent') || str_contains($message, 'category') || str_contains($message, 'profile')) {
            return match ($role) {
                'admin' => route('admin.agents'),
                'staff' => route('profiles'),
                'agent' => route('profile'),
                default => null,
            };
        }

        if (str_contains($message, 'stock') || str_contains($message, 'product') || str_contains($message, 'inventory')) {
            return $role === 'agent' ? route('agent.catalogue') : (in_array($role, ['admin', 'staff'], true) ? route('inventory') : null);
        }

        return null;
    }
}
