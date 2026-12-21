@extends('layouts.app')

@section('title', 'Đơn '.$order->code)

@section('content')
<p class="small mb"><a href="{{ route('admin.orders.index') }}">← Đơn hàng</a></p>
<div class="toolbar">
    <div>
        <h1>Đơn {{ $order->code }}</h1>
        <p class="muted">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->user?->email }} · @include('partials.status', ['status' => $order->status])</p>
    </div>
</div>

<div class="checkout">
    <div class="stack">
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
        <div class="card">
            <h2>Lịch sử trạng thái</h2>
            <table class="table">
                <tbody>
                @foreach ($order->statusLogs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->from_status?->label() ?? 'Tạo đơn' }} → {{ $log->to_status->label() }}</td>
                        <td>{{ $log->actor?->name ?? 'Hệ thống' }}</td>
                        <td class="muted">{{ $log->note }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <aside class="stack">
        <div class="card">
            <h2>Cập nhật trạng thái</h2>
            @if ($order->status->isFinal())
                <p class="muted">Đơn hàng đã ở trạng thái cuối.</p>
            @else
                <form method="post" action="{{ route('admin.orders.status', $order) }}">
                    @csrf @method('PATCH')
                    <div class="field">
                        <label for="status">Chuyển sang</label>
                        <select class="input" id="status" name="status">
                            @foreach ($order->status->allowedTransitions() as $next)
                                <option value="{{ $next->value }}">{{ $next->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="note">Ghi chú</label>
                        <input class="input" id="note" name="note" maxlength="255">
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Cập nhật</button>
                </form>
            @endif
        </div>
        <div class="card">
            <h2>Thanh toán</h2>
            @include('partials.quote', ['quote' => new \App\Services\PriceQuote($order->subtotal, $order->discount_total, $order->shipping_fee, $order->total, $order->coupon_code)])
            <p class="muted small mt">{{ $order->payment_method->label() }}</p>
        </div>
        <div class="card">
            <h2>Giao hàng</h2>
            <p>{{ $order->shipping_name }} · {{ $order->shipping_phone }}<br>{{ $order->shipping_address }}</p>
            @if ($order->note)<p class="muted small">Ghi chú: {{ $order->note }}</p>@endif
        </div>
    </aside>
</div>
@endsection
