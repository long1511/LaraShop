@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div class="card" style="max-width: 420px; margin: 24px auto">
    <h1 class="mb">Đăng nhập</h1>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        </div>
        <div class="field">
            <label for="password">Mật khẩu</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label style="font-weight:500"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>
        <button class="btn btn-primary btn-block mt" type="submit">Đăng nhập</button>
    </form>
    <p class="muted small mt">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
    <p class="muted small">Tài khoản demo: <code>customer@larashop.test</code> / <code>password123</code></p>
</div>
@endsection
