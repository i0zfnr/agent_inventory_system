<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        \Illuminate\Support\Facades\View::composer('layouts.app', function (View $view): void {
            $userId = auth()->id();
            $role = auth()->user()?->role;
            $agentCartQuantity = $userId && $role === 'agent'
                ? (int) DB::table('cart_items')->where('user_id', $userId)->sum('quantity')
                : 0;
            $recentNotifications = $userId ? DB::table('activity_notifications')->where('user_id', $userId)->orderByDesc('created_at')->orderByDesc('id')->limit(3)->get() : collect();
            $presenter = app(\App\Support\ActivityNotificationPresenter::class);
            $recentNotifications = $recentNotifications->map(function ($notification) use ($presenter, $role) {
                $notification->category = $presenter->category($notification->message);
                $notification->destination = $presenter->destination($notification, $role);

                return $notification;
            });
            $maintenanceWarning = null;
            if ($userId && in_array($role, ['staff', 'agent'], true)) {
                $maintenanceWarning = DB::table('maintenance_settings')
                    ->where('id', 1)
                    ->where('status', 'scheduled')
                    ->where('is_active', false)
                    ->whereNotNull('scheduled_start_at')
                    ->where('scheduled_start_at', '>', now())
                    ->where('reminder_at', '<=', now())
                    ->first();
            }
            $view->with([
                'unreadNotifications' => $userId ? DB::table('activity_notifications')->where('user_id', $userId)->whereNull('read_at')->count() : 0,
                'recentNotifications' => $recentNotifications,
                'agentCartQuantity' => $agentCartQuantity,
                'maintenanceWarning' => $maintenanceWarning,
            ]);
        });
    }
}
