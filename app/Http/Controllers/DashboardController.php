<?php

namespace App\Http\Controllers;

use App\OrderAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        $sales = DB::table('payments')->where('status', 'confirmed')->sum(DB::raw('amount - refunded_amount'));
        $activePaid = DB::table('payments')->where('status', 'confirmed')->whereIn('order_id', DB::table('orders')->where('status', '!=', 'cancelled')->select('id'))->sum('amount');
        $payments = DB::table('payments')
            ->where('status', 'confirmed')
            ->where('reviewed_at', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['reviewed_at', 'amount']);

        $monthlyTotals = $payments
            ->groupBy(fn (object $payment): string => substr((string) $payment->reviewed_at, 0, 7))
            ->map(fn ($monthPayments) => $monthPayments->sum('amount'));

        $monthlyRefunds = DB::table('refund_requests')->where('status', 'refunded')
            ->where('processed_at', '>=', now()->subMonths(11)->startOfMonth())->get()
            ->groupBy(fn ($refund) => substr((string) $refund->processed_at, 0, 7))
            ->map(fn ($refunds) => $refunds->sum('amount'));
        $monthly = collect(range(11, 0))->map(function (int $monthsAgo) use ($monthlyTotals, $monthlyRefunds): object {
            $month = now()->copy()->subMonthsNoOverflow($monthsAgo);
            $key = $month->format('Y-m');

            return (object) [
                'm' => $month->format('M'),
                'key' => $key,
                'total' => (float) ($monthlyTotals[$key] ?? 0) - (float) ($monthlyRefunds[$key] ?? 0),
            ];
        });
        $confirmedNetByOrder = DB::table('payments')->where('status', 'confirmed')
            ->groupBy('order_id')->select('order_id')
            ->selectRaw('SUM(amount - refunded_amount) AS net_sales');
        $topProducts = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->joinSub(clone $confirmedNetByOrder, 'confirmed_payments', 'confirmed_payments.order_id', '=', 'orders.id')
            ->where('orders.status', 'completed')->where('orders.payment_status', 'paid')
            ->where('confirmed_payments.net_sales', '>', 0)
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->select('products.id', 'products.name', 'products.sku')
            ->selectRaw('SUM(order_items.quantity) AS quantity_sold')
            ->selectRaw('SUM(order_items.subtotal * confirmed_payments.net_sales / NULLIF(orders.total_amount, 0)) AS sales_value')
            ->orderByDesc('quantity_sold')->orderByDesc('sales_value')->orderBy('products.name')->limit(5)->get();
        $topAgents = DB::table('orders')->join('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('agent_categories', 'agent_categories.id', '=', 'users.agent_category_id')
            ->joinSub(clone $confirmedNetByOrder, 'confirmed_payments', 'confirmed_payments.order_id', '=', 'orders.id')
            ->where('users.role', 'agent')->where('orders.status', 'completed')->where('orders.payment_status', 'paid')
            ->where('confirmed_payments.net_sales', '>', 0)
            ->groupBy('users.id', 'users.name', 'agent_categories.name')
            ->select('users.id', 'users.name', 'agent_categories.name as category_name')
            ->selectRaw('COUNT(DISTINCT orders.id) AS completed_orders')
            ->selectRaw('SUM(confirmed_payments.net_sales) AS sales_value')
            ->orderByDesc('sales_value')->orderByDesc('completed_orders')->orderBy('users.name')->limit(5)->get();

        $dailyTotals = DB::table('orders')
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->groupBy('day')->pluck('total', 'day');
        $daily = collect(range(13, 0))->map(function (int $daysAgo) use ($dailyTotals): object {
            $date = now()->copy()->subDays($daysAgo);

            return (object) [
                'label' => $date->format('d M'),
                'total' => (int) ($dailyTotals[$date->toDateString()] ?? 0),
            ];
        });

        $lowStockProducts = DB::table('products')
            ->where('status', 'active')->where('stock', '<=', 5)
            ->orderBy('stock')->orderBy('name')
            ->limit(5)->get(['id', 'name', 'sku', 'stock']);

        $pendingPaymentRows = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->where('payments.status', 'pending')
            ->orderBy('payments.id')
            ->limit(5)
            ->get(['payments.id', 'payments.amount', 'payments.method', 'orders.id as order_id', 'users.name as agent_name']);

        return view('admin.dashboard', ['stats' => [
            'agents' => DB::table('users')->where('role', 'agent')->count(),
            'staff' => DB::table('users')->where('role', 'staff')->count(),
            'products' => DB::table('products')->count(),
            'orders' => DB::table('orders')->count(),
            'sales' => $sales,
            'pending' => DB::table('orders')->where('status', 'pending')->count(),
            'outstanding' => max(0, DB::table('orders')->where('status', '!=', 'cancelled')->sum('total_amount') - $activePaid),
            'monthly' => $monthly,
            'top_products' => $topProducts,
            'top_agents' => $topAgents,
            'order_statuses' => DB::table('orders')->selectRaw('status, COUNT(*) as total')->groupBy('status')->get(),
            'pending_payments' => DB::table('payments')->where('status', 'pending')->count(),
            'low_stock' => DB::table('products')->where('status', 'active')->where('stock', '<=', 5)->count(),
            'daily' => $daily,
            'low_stock_products' => $lowStockProducts,
            'pending_payment_rows' => $pendingPaymentRows,
        ],
            'recentOrders' => DB::table('orders')->join('users', 'users.id', '=', 'orders.user_id')
                ->select('orders.id', 'orders.total_amount', 'orders.status', 'orders.payment_status', 'orders.created_at', 'users.name as agent_name')
                ->orderByDesc('orders.id')->limit(6)->get(),
            'recentActivity' => DB::table('activity_notifications')->where('user_id', auth()->id())
                ->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    public function staff(): View
    {
        $orders = OrderAccess::scope(DB::table('orders'));

        $dailyTotals = (clone $orders)->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->groupBy('day')->pluck('total', 'day');
        $daily = collect(range(13, 0))->map(function (int $daysAgo) use ($dailyTotals): object {
            $date = now()->copy()->subDays($daysAgo);

            return (object) [
                'label' => $date->format('d M'),
                'total' => (int) ($dailyTotals[$date->toDateString()] ?? 0),
            ];
        });

        $statuses = (clone $orders)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $pendingPayments = DB::table('payments')->where('status', 'pending')
            ->whereIn('order_id', (clone $orders)->select('orders.id'))->count();

        return view('staff.dashboard', [
            'stats' => [
                'products' => DB::table('products')->count(),
                'orders' => (clone $orders)->count(),
                'pending' => (clone $orders)->where('status', 'pending')->count(),
                'pending_payments' => $pendingPayments,
                'sales' => DB::table('payments')->where('status', 'confirmed')->whereIn('order_id', (clone $orders)->select('orders.id'))->sum(DB::raw('amount - refunded_amount')),
            ],
            'daily' => $daily,
            'statuses' => $statuses,
            'lowStockProducts' => DB::table('products')->where('status', 'active')->where('stock', '<=', 5)
                ->orderBy('stock')->orderBy('name')->limit(5)->get(['id', 'name', 'sku', 'stock']),
            'recentOrders' => (clone $orders)->orderByDesc('orders.id')->limit(6)
                ->get(['orders.id', 'orders.total_amount', 'orders.status', 'orders.created_at']),
            'recentActivity' => DB::table('activity_notifications')->where('user_id', auth()->id())
                ->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    public function agent(): View
    {
        $agent = \App\Models\User::findOrFail(auth()->id());
        $orders = DB::table('orders')->where('user_id', auth()->id());
        $total = (clone $orders)->where('status', '!=', 'cancelled')->sum('total_amount');
        $paid = DB::table('payments')->where('status', 'confirmed')->whereIn('order_id', (clone $orders)->where('status', '!=', 'cancelled')->select('id'))->sum('amount');

        return view('agent.dashboard', [
            'categoryProgress' => app(\App\Services\AgentCategoryService::class)->overview($agent),
            'stats' => [
                'orders' => (clone $orders)->count(),
                'paid' => (clone $orders)->where('payment_status', 'paid')->count(),
                'total' => $total,
                'unpaid' => max(0, $total - $paid),
            ],
            'dailySpend' => collect(range(13, 0))->map(function (int $daysAgo) use ($orders): object {
                $date = now()->copy()->subDays($daysAgo);
                $sum = (clone $orders)->where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
                    ->sum('total_amount');

                return (object) ['label' => $date->format('d M'), 'total' => (float) $sum];
            }),
            'statusCounts' => (clone $orders)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'consultant' => DB::table('users')
                ->leftJoin('consultants', 'consultants.id', '=', 'users.consultant_id')
                ->where('users.id', auth()->id())
                ->select('consultants.*')
                ->first(),
            'recentOrders' => (clone $orders)->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
