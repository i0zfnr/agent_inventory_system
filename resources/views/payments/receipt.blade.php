<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $receipt->number }}</title>
<style>body{font:16px system-ui,sans-serif;color:#182638;max-width:850px;margin:40px auto;padding:20px}table{width:100%;border-collapse:collapse;margin:24px 0}th,td{text-align:left;border-bottom:1px solid #ccc;padding:10px}h1{color:#235aab}.actions{display:flex;gap:20px}button{padding:10px;cursor:pointer}@media print{.actions{display:none}body{margin:0;padding:0}}</style></head>
<body><div class="actions"><button onclick="window.print()">Print / Save as PDF</button><a href="{{ route('receipts.show', ['id' => $receipt->id, 'download' => 1]) }}">Download HTML receipt</a><a href="{{ route('receipts') }}">Receipt history</a></div>
<h1>Payment Receipt</h1><h2>Agent Inventory System</h2><p><strong>{{ $receipt->number }}</strong><br>Confirmed: {{ $snapshot['confirmed_at'] }}<br>Order #{{ $snapshot['order_id'] }}</p>
<p><strong>{{ $snapshot['agent_name'] }}</strong><br>{{ $snapshot['agent_email'] }}<br>{{ $snapshot['address'] }}</p>
<table><thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead><tbody>
@foreach($snapshot['items'] as $item)<tr><td>{{ $item['name'] }}</td><td>{{ $item['quantity'] }}</td><td>RM {{ number_format($item['unit_price'], 2) }}</td><td>RM {{ number_format($item['subtotal'], 2) }}</td></tr>@endforeach
</tbody></table>
<p>Order total: RM {{ number_format($snapshot['order_total'], 2) }}</p>
<h2>Payment received: RM {{ number_format($snapshot['amount'], 2) }}</h2>
<p>Method: {{ ucfirst(str_replace('_', ' ', $snapshot['method'])) }}<br>Confirmed by: {{ $snapshot['confirmed_by'] }}</p>
<p>Total confirmed at issue: RM {{ number_format($snapshot['paid_total'], 2) }}<br>Outstanding at issue: RM {{ number_format($snapshot['outstanding'], 2) }}</p>
<p>This receipt acknowledges the payment shown above. Keep it for your records.</p></body></html>
