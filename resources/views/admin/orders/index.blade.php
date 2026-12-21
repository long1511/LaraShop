@extends('layouts.app')

@section('title', 'Quản lý đơn hàng')

@section('content')
<h1 class="mb">Đơn hàng</h1>

<form class="card toolbar" method="get">
    <input class="input" style="flex:1 1 220px" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Mã đơn, tên hoặc SĐT người nhận">
    <select class="input" style="width:auto" name="status">
        <option value="">Mọi trạng thái</option>
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>
    <button class="btn btn-outline" type="submit">Lọc</button>
</form>

<div class="card table-wrap mt">
    <table class="table">
        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>SP</th><th>Trạng thái</th><th class="right">Tổng tiền</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td><a href="{{ route('admin.orders.show', $order) }}"><strong>{{ $order->code }}</strong></a></td>
                <td>{{ $order->shipping_name }}<div class="muted small">{{ $order->user?->email }}</div></td>
                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $order->items_count }}</td>
                <td>@include('partials.status', ['status' => $order->status])</td>
                <td class="right">@vnd($order->total)</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Không có đơn hàng.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination-wrap">{{ $orders->links() }}</div>
@endsection
