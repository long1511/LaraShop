<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cửa hàng') · LaraShop</title>
    <meta name="description" content="@yield('description', 'LaraShop: cửa hàng điện tử trực tuyến.')">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="header">
    <div class="container header__inner">
        <a href="{{ route('shop.index') }}" class="logo">Lara<span>Shop</span></a>
        <form action="{{ route('shop.index') }}" method="get" class="search" role="search">
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Tìm sản phẩm, mã SKU..." aria-label="Tìm sản phẩm">
            <button class="btn btn-primary" type="submit">Tìm</button>
        </form>
        <nav class="nav" aria-label="Tài khoản">
            @auth
                @if (auth()->user()->isStaff())
                    <a href="{{ route('admin.dashboard') }}">Quản trị</a>
                @endif
                <a href="{{ route('orders.index') }}">Đơn hàng</a>
                <a href="{{ route('cart.show') }}">Giỏ hàng <span class="badge" data-testid="cart-count">{{ $cartCount }}</span></a>
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="link-btn" type="submit">Đăng xuất ({{ auth()->user()->name }})</button>
                </form>
            @else
                <a href="{{ route('login') }}">Đăng nhập</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Đăng ký</a>
            @endauth
        </nav>
    </div>
    @if (request()->routeIs('admin.*'))
        <div class="admin-nav">
            <div class="container">
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Tổng quan</a>
                <a href="{{ route('admin.products.index') }}" @class(['active' => request()->routeIs('admin.products.*')])>Sản phẩm</a>
                <a href="{{ route('admin.orders.index') }}" @class(['active' => request()->routeIs('admin.orders.*')])>Đơn hàng</a>
            </div>
        </div>
    @endif
</header>

<main class="container page">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="footer">
    <div class="container">LaraShop: dự án mẫu Laravel 13 · REST API tại <code>/api/v1</code></div>
</footer>
</body>
</html>
