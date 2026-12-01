<?php

namespace App\Http\Controllers;

use App\OrderAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    private function query(): Builder
    {
        return OrderAccess::scope(DB::table('receipts')
            ->join('payments', 'payments.id', '=', 'receipts.payment_id')
            ->join('orders', 'orders.id', '=', 'payments.order_id'))
            ->where('payments.status', 'confirmed');
    }

    public function index(): View
    {
        return view('payments.receipts', [
            'receipts' => $this->query()->join('users', 'users.id', '=', 'orders.user_id')
                ->select('receipts.*', 'payments.amount', 'orders.id as order_id', 'users.name as agent_name')
                ->orderByDesc('receipts.id')->paginate(15),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $receipt = $this->query()->where('receipts.id', $id)->select('receipts.*')->first();
        abort_unless($receipt, 404);
        $snapshot = json_decode($receipt->snapshot, true, 512, JSON_THROW_ON_ERROR);
        $response = response()->view('payments.receipt', compact('receipt', 'snapshot'));
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->boolean('download')) {
            $response->headers->set('Content-Disposition', 'attachment; filename="'.$receipt->number.'.html"');
        }

        return $response;
    }
}
