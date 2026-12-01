<?php

namespace App;

use Illuminate\Database\Query\Builder;

class OrderAccess
{
    public static function scope(Builder $query): Builder
    {
        if (auth()->user()->role === 'agent') {
            $query->where('orders.user_id', auth()->id());
        } elseif (auth()->user()->role === 'staff') {
            $query->where(function (Builder $query): void {
                $query->whereNull('orders.assigned_to')->orWhere('orders.assigned_to', auth()->id());
            });
        } else {
            abort_unless(auth()->user()->role === 'admin', 403);
        }

        return $query;
    }
}
