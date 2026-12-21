@extends('layouts.app')

@section('title', 'Quản trị')

@section('content')
<div class="toolbar">
    <div>
        <h1>Tổng quan</h1>
        <p class="muted">{{ $stats['period']['from'] }} → {{ $stats['period']['to'] }}</p>
    </div>
    <div>
        @foreach ([7, 30, 90] as $option)
            <a href="{{ route('admin.dashboard', ['days' => $option]) }}" class="btn btn-sm {{ $days === $option ? 'btn-primary' : 'btn-outline' }}">{{ $option }} ngày</a>
        @endforeach
    </div>
</div>

<div class="stats mb">
    <div class="card"><div class="stat__label">Doanh thu</div><div class="stat__value" data-testid="revenue">@vnd($stats['revenue'])</div></div>
    <div class="card"><div class="stat__label">Đơn hàng</div><div class="stat__value">{{ $stats['orders'] }}</div></div>
    <div class="card"><div class="stat__label">Giá trị TB / đơn</div><div class="stat__value">@vnd($stats['average_order_value'])</div></div>
    <div class="card"><div class="stat__label">Khách hàng mới</div><div class="stat__value">{{ $stats['new_customers'] }}</div></div>
</div>

<div class="checkout">
    <div class="card">
        <h2>Doanh thu theo ngày</h2>
        @php($max = max(1, collect($stats['revenue_by_day'])->max('revenue')))
        @if (count($stats['revenue_by_day']) === 0)
            <p class="muted">Chưa có dữ liệu.</p>
        @else
            <div class="bars" role="img" aria-label="Biểu đồ doanh thu theo ngày">
                @foreach ($stats['revenue_by_day'] as $day)
                    <span style="height: {{ round($day['revenue'] / $max * 100) }}%" title="{{ $day['date'] }}: {{ \App\Support\Money::format($day['revenue']) }}"></span>
                @endforeach
            </div>
        @endif

        <h2 class="mt">Bán chạy</h2>
        <table class="table">
            <thead><tr><th>Sản phẩm</th><th>SL</th><th class="right">Doanh thu</th></tr></thead>
            <tbody>
            @forelse ($stats['top_products'] as $row)
                <tr><td>{{ $row['name'] }}</td><td>{{ $row['quantity'] }}</td><td class="right">@vnd($row['revenue'])</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Chưa có dữ liệu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <aside class="stack">
        <div class="card">
            <h2>Đơn theo trạng thái</h2>
            @foreach (\App\Enums\OrderStatus::cases() as $status)
                <div class="summary-row">
                    <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}">@include('partials.status', ['status' => $status])</a>
                    <strong>{{ $stats['orders_by_status'][$status->value] ?? 0 }}</strong>
                </div>
            @endforeach
        </div>
        <div class="card">
            <h2>Sắp hết hàng</h2>
            @forelse ($stats['low_stock'] as $product)
                <div class="summary-row small"><a href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a><strong @style(['color: var(--danger)' => $product->stock === 0])>{{ $product->stock }}</strong></div>
            @empty
                <p class="muted">Tồn kho ổn định.</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
