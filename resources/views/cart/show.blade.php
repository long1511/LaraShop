@extends('layouts.app')

@section('title', 'Giỏ hàng')

@section('content')
<h1 class="mb">Giỏ hàng</h1>

@if ($items->isEmpty())
    <div class="card empty">
        <p>Giỏ hàng của bạn đang trống.</p>
        <a class="btn btn-primary" href="{{ route('shop.index') }}">Tiếp tục mua sắm</a>
    </div>
@else
    <div class="checkout">
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th class="right">Thành tiền</th><th></th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td><a href="{{ route('shop.show', $item->product) }}">{{ $item->product->name }}</a>
                            @if ($item->product->stock < $item->quantity)
                                <div class="error">Chỉ còn {{ $item->product->stock }} trong kho</div>
                            @endif
                        </td>
                        <td>@vnd($item->product->price)</td>
                        <td>
                            <form action="{{ route('cart.update', $item->product) }}" method="post" style="display:flex; gap:6px">
                                @csrf @method('PATCH')
                                <input class="input qty" type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="99" aria-label="Số lượng {{ $item->product->name }}">
                                <button class="btn btn-outline btn-sm" type="submit">Cập nhật</button>
                            </form>
                        </td>
                        <td class="right">@vnd($item->lineTotal())</td>
                        <td>
                            <form action="{{ route('cart.destroy', $item->product) }}" method="post">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit" aria-label="Xóa {{ $item->product->name }}">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <aside class="card">
            <h2>Tóm tắt</h2>
            @include('partials.quote', ['quote' => $quote])
            <a class="btn btn-primary btn-block mt" href="{{ route('checkout.create') }}">Tiến hành đặt hàng</a>
        </aside>
    </div>
@endif
@endsection
