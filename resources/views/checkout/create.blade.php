@extends('layouts.app')

@section('title', 'Đặt hàng')

@section('content')
<h1 class="mb">Thông tin đặt hàng</h1>

<div class="checkout">
    <form class="card" action="{{ route('checkout.store') }}" method="post" id="checkout-form">
        @csrf
        <input type="hidden" name="coupon_code" value="{{ $couponCode }}">
        <div class="grid-2">
            <div class="field">
                <label for="shipping_name">Người nhận</label>
                <input class="input" id="shipping_name" name="shipping_name" value="{{ old('shipping_name', $user->name) }}" required maxlength="100">
                @error('shipping_name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="shipping_phone">Số điện thoại</label>
                <input class="input" id="shipping_phone" name="shipping_phone" value="{{ old('shipping_phone', $user->phone) }}" required placeholder="0912345678">
                @error('shipping_phone')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="field">
            <label for="shipping_address">Địa chỉ giao hàng</label>
            <input class="input" id="shipping_address" name="shipping_address" value="{{ old('shipping_address') }}" required maxlength="500" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành">
            @error('shipping_address')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>Thanh toán</label>
            @foreach ($paymentMethods as $method)
                <label style="font-weight:500"><input type="radio" name="payment_method" value="{{ $method->value }}" @checked(old('payment_method', 'cod') === $method->value)> {{ $method->label() }}</label>
            @endforeach
            @error('payment_method')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="note">Ghi chú</label>
            <textarea class="input" id="note" name="note" rows="2" maxlength="500">{{ old('note') }}</textarea>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Đặt hàng · @vnd($quote->total)</button>
    </form>

    <aside class="card">
        <h2>Đơn hàng ({{ $items->sum('quantity') }} sản phẩm)</h2>
        @foreach ($items as $item)
            <div class="summary-row small"><span>{{ $item->product->name }} × {{ $item->quantity }}</span><span>@vnd($item->lineTotal())</span></div>
        @endforeach
        <hr style="border:0; border-top:1px solid var(--border)">
        <form method="get" action="{{ route('checkout.create') }}" style="display:flex; gap:8px" class="mb">
            <label for="coupon_code" class="sr-only">Mã giảm giá</label>
            <input class="input" id="coupon_code" name="coupon_code" value="{{ $couponCode }}" placeholder="Mã giảm giá">
            <button class="btn btn-outline" type="submit">Áp dụng</button>
        </form>
        @if ($couponError)<div class="error mb">{{ $couponError }}</div>@endif
        @include('partials.quote', ['quote' => $quote])
    </aside>
</div>
@endsection
