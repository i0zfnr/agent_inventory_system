<?php

namespace App\Services;

use App\OrderAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessReportService
{
    public function filters(Request $request): array
    {
        $data = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'preset' => ['nullable', Rule::in(['7d', '30d', 'month', 'year'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
            'order_status' => ['nullable', Rule::in(['pending', 'processing', 'shipped', 'out_for_delivery', 'completed', 'cancelled'])],
            'agent_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'agent')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        if (empty($data['start_date']) && ! empty($data['preset'])) {
            $data['start_date'] = match ($data['preset']) {
                '7d' => now()->subDays(6)->toDateString(),
                '30d' => now()->subDays(29)->toDateString(),
                'month' => now()->startOfMonth()->toDateString(),
                'year' => now()->startOfYear()->toDateString(),
            };
        }
        $data['end_date'] ??= ! empty($data['preset']) ? now()->toDateString() : null;
        return $data;
    }

    public function orders(array $filters): Builder
    {
        $query = OrderAccess::scope(DB::table('orders')->join('users', 'users.id', '=', 'orders.user_id')
            ->select('orders.*', 'users.name as agent_name', 'users.email as agent_email'));
        if (! empty($filters['start_date'])) $query->whereDate('orders.created_at', '>=', $filters['start_date']);
        if (! empty($filters['end_date'])) $query->whereDate('orders.created_at', '<=', $filters['end_date']);
        if (! empty($filters['payment_status'])) $query->where('orders.payment_status', $filters['payment_status']);
        if (! empty($filters['order_status'])) $query->where('orders.status', $filters['order_status']);
        if (! empty($filters['agent_id']) && auth()->user()->role === 'admin') $query->where('orders.user_id', $filters['agent_id']);
        if (! empty($filters['product_id'])) $query->whereExists(fn (Builder $items) => $items->selectRaw('1')->from('order_items')->whereColumn('order_items.order_id', 'orders.id')->where('order_items.product_id', $filters['product_id']));
        if (! empty($filters['category'])) $query->whereExists(fn (Builder $items) => $items->selectRaw('1')->from('order_items')->join('products', 'products.id', '=', 'order_items.product_id')->whereColumn('order_items.order_id', 'orders.id')->where('products.category', $filters['category']));
        return $query;
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $orders = $this->orders($filters)->orderBy('orders.id')->get();
        $ids = $orders->pluck('id');
        $paid = DB::table('payments')->whereIn('order_id', $ids)->where('status', 'confirmed')
            ->select('order_id')->selectRaw('SUM(amount) AS confirmed_amount, SUM(refunded_amount) AS refunds')->groupBy('order_id')->get()->keyBy('order_id');

        return response()->streamDownload(function () use ($orders, $paid): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order ID', 'Date', 'Agent', 'Order Status', 'Payment Status', 'Payment Method', 'Order Total', 'Confirmed Amount', 'Refunded Amount', 'Net Paid', 'Outstanding', 'PayLater Status', 'Courier', 'Tracking Number']);
            foreach ($orders as $order) {
                $payment = $paid->get($order->id);
                $received = (float) ($payment->confirmed_amount ?? 0);
                $refunds = (float) ($payment->refunds ?? 0);
                $values = [$order->id, $order->created_at, $order->agent_name, $order->status, $order->payment_status, $order->payment_method,
                    number_format((float) $order->total_amount, 2, '.', ''), number_format($received, 2, '.', ''), number_format($refunds, 2, '.', ''),
                    number_format($received - $refunds, 2, '.', ''), number_format(max(0, (float) $order->total_amount - $received + $refunds), 2, '.', ''),
                    $order->paylater_status, $order->courier, $order->tracking_number];
                fputcsv($out, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $values));
            }
            fclose($out);
        }, 'ais-business-report-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
