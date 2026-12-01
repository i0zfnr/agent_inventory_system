<?php

namespace App\Http\Controllers;

use App\OrderAccess;
use App\Services\BusinessReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, BusinessReportService $reports): View
    {
        $filters = $reports->filters($request);
        $orders = $reports->orders($filters);
        $orderIds = (clone $orders)->select('orders.id');
        $validOrderIds = (clone $orders)->where('orders.status', '!=', 'cancelled')->select('orders.id');
        $total = (float) (clone $orders)->where('orders.status', '!=', 'cancelled')->sum('orders.total_amount');
        $confirmedGross = (float) DB::table('payments')->where('status', 'confirmed')->whereIn('order_id', $orderIds)->sum('amount');
        $refunds = (float) DB::table('payments')->where('status', 'confirmed')->whereIn('order_id', $orderIds)->sum('refunded_amount');
        $confirmed = max(0, $confirmedGross - $refunds);
        $activePaid = (float) DB::table('payments')->where('payments.status', 'confirmed')
            ->whereIn('payments.order_id', (clone $orders)->where('orders.status', '!=', 'cancelled')->select('orders.id'))
            ->sum(DB::raw('payments.amount - payments.refunded_amount'));
        $outstanding = max(0, $total - $activePaid);
        $paylater = (float) (clone $orders)->whereIn('orders.paylater_status', ['pending', 'approved'])->where('orders.status', '!=', 'cancelled')->sum('orders.total_amount');
        $paylaterPaid = (float) DB::table('payments')->where('payments.status', 'confirmed')->whereIn('payments.order_id', (clone $orders)->whereIn('orders.paylater_status', ['pending', 'approved'])->select('orders.id'))->sum(DB::raw('payments.amount - payments.refunded_amount'));
        $paylaterOutstanding = max(0, $paylater - $paylaterPaid);
        $ordersByStatus = (clone $orders)->select('orders.status')->selectRaw('COUNT(*) AS total')->groupBy('orders.status')->orderBy('orders.status')->get();
        $salesByAgent = DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')->join('users', 'users.id', '=', 'orders.user_id')
            ->where('payments.status', 'confirmed')->whereIn('orders.id', $validOrderIds)->groupBy('users.id', 'users.name')
            ->select('users.id', 'users.name')->selectRaw('SUM(payments.amount - payments.refunded_amount) AS net_sales')->orderByDesc('net_sales')->limit(10)->get();
        $salesByCategory = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.id', $validOrderIds)->whereNotExists(fn ($refundsQuery) => $refundsQuery->selectRaw('1')->from('refund_requests')->whereColumn('refund_requests.order_id', 'orders.id')->where('refund_requests.status', 'refunded'))->groupBy('products.category')
            ->selectRaw("COALESCE(NULLIF(products.category, ''), 'Uncategorized') AS category")->selectRaw('SUM(order_items.quantity) AS quantity, SUM(order_items.subtotal) AS sales')->orderByDesc('sales')->limit(10)->get();
        $topProducts = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.id', $validOrderIds)->whereNotExists(fn ($refundsQuery) => $refundsQuery->selectRaw('1')->from('refund_requests')->whereColumn('refund_requests.order_id', 'orders.id')->where('refund_requests.status', 'refunded'))->groupBy('products.id', 'products.name')
            ->select('products.id', 'products.name')->selectRaw('SUM(order_items.quantity) AS quantity, SUM(order_items.subtotal) AS sales')->orderByDesc('quantity')->limit(10)->get();
        $activity = collect();
        if (auth()->user()->role === 'admin') {
            $activity = DB::table('users')->where('role', 'agent')->select('users.id', 'users.name')
                ->selectSub(DB::table('favourites')->whereColumn('favourites.user_id', 'users.id')->selectRaw('COUNT(*)'), 'favourites_count')
                ->selectSub(DB::table('cart_items')->whereColumn('cart_items.user_id', 'users.id')->selectRaw('COALESCE(SUM(quantity), 0)'), 'cart_quantity')
                ->selectSub(DB::table('orders')->whereColumn('orders.user_id', 'users.id')->selectRaw('COUNT(*)'), 'orders_count')
                ->orderBy('users.name')->paginate(15);
        }

        $agents = auth()->user()->role === 'admin' ? DB::table('users')->where('role', 'agent')->orderBy('name')->get(['id', 'name']) : collect();
        $categories = DB::table('products')->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category');
        $products = DB::table('products')->orderBy('name')->get(['id', 'name']);

        return view('reports', compact('confirmed', 'total', 'paylater', 'activity', 'activePaid', 'filters', 'refunds', 'outstanding', 'paylaterOutstanding', 'ordersByStatus', 'salesByAgent', 'salesByCategory', 'topProducts', 'agents', 'categories', 'products'));
    }

    public function export(Request $request, BusinessReportService $reports): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $reports->export($request);
    }

    public function activity(int $id): View
    {
        $agent = DB::table('users')->where('role', 'agent')->find($id);
        abort_unless($agent, 404);
        $cart = DB::table('cart_items')->join('products', 'products.id', '=', 'cart_items.product_id')->where('user_id', $id)->select('products.name', 'cart_items.quantity', 'cart_items.updated_at')->get();
        $favourites = DB::table('favourites')->join('products', 'products.id', '=', 'favourites.product_id')->where('user_id', $id)->select('products.name', 'favourites.created_at')->get();
        $orders = DB::table('orders')->where('user_id', $id)->orderByDesc('id')->paginate(15);

        return view('admin.activity', compact('agent', 'cart', 'favourites', 'orders'));
    }
}
