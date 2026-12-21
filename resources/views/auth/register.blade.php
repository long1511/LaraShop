@extends('layouts.app')

@section('title', 'Đăng ký')

@section('content')
<div class="card" style="max-width: 460px; margin: 24px auto">
    <h1 class="mb">Tạo tài khoản</h1>
    <form method="post" action="{{ route('register') }}">
        @csrf
        <div class="field">
            <label for="name">Họ tên</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="phone">Số điện thoại (không bắt buộc)</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0912345678" autocomplete="tel">
            @error('phone')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="password">Mật khẩu</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Nhập lại</label>
                <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
        </div>
        <p class="muted small">Tối thiểu 8 ký tự, có cả chữ và số.</p>
        <button class="btn btn-primary btn-block" type="submit">Đăng ký</button>
    </form>
</div>
@endsection
