@extends('layouts.app')

@section('title', 'Đơn hàng '.$order->code)

@section('content')
<div class="toolbar">
    <div>
        <h1>Đơn hàng {{ $order->code }}</h1>
        <p class="muted">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }} · @include('partials.status', ['status' => $order->status])</p>
    </div>
    @can('cancel', $order)
        @if ($order->status->isCancellableByCustomer())
            <form action="{{ route('orders.cancel', $order) }}" method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')">
                @csrf
                <button class="btn btn-danger" type="submit">Hủy đơn hàng</button>
            </form>
        @endif
    @endcan
</div>

<div class="checkout">
    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th class="right">Thành tiền</th></tr></thead>
            <tbody>
            @foreach ($order->items as $item)
                <tr><td>{{ $item->product_name }}<div class="muted small">{{ $item->sku }}</div></td><td>@vnd($item->unit_price)</td><td>{{ $item->quantity }}</td><td class="right">@vnd($item->line_total)</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <aside class="card stack">
        <div>
            <h2>Thanh toán</h2>
            @include('partials.quote', ['quote' => new \App\Services\PriceQuote($order->subtotal, $order->discount_total, $order->shipping_fee, $order->total, $order->coupon_code)])
            <p class="muted small mt">{{ $order->payment_method->label() }}</p>
        </div>
        <div>
            <h2>Giao hàng</h2>
            <p>{{ $order->shipping_name }} · {{ $order->shipping_phone }}<br>{{ $order->shipping_address }}</p>
            @if ($order->note)<p class="muted small">Ghi chú: {{ $order->note }}</p>@endif
        </div>
        <div>
            <h2>Lịch sử</h2>
            @foreach ($order->statusLogs as $log)
                <p class="small">{{ $log->created_at?->format('d/m H:i') }} · {{ $log->to_status->label() }}@if ($log->note) <span class="muted">({{ $log->note }})</span>@endif</p>
            @endforeach
        </div>
    </aside>
</div>
@endsection
