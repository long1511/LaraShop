@extends('layouts.app')

@section('title', 'Đơn hàng của tôi')

@section('content')
<h1 class="mb">Đơn hàng của tôi</h1>

@if ($orders->isEmpty())
    <div class="card empty">Bạn chưa có đơn hàng nào. <a href="{{ route('shop.index') }}">Mua sắm ngay</a></div>
@else
    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Trạng thái</th><th class="right">Tổng tiền</th></tr></thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->code }}</strong></a></td>
                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->items_count }}</td>
                    <td>@include('partials.status', ['status' => $order->status])</td>
                    <td class="right">@vnd($order->total)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $orders->links() }}</div>
@endif
@endsection
