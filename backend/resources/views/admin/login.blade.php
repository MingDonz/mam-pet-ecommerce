@extends('admin.layout')
@section('title', 'Đăng nhập quản trị')
@section('content')
<form class="panel fields login" method="post" action="{{ url('/admin/login') }}">
    @csrf
    <div>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required
            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <p id="email-error" class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password">Mật khẩu</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required
            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password') <p id="password-error" class="field-error">{{ $message }}</p> @enderror
    </div>
    <button>Đăng nhập</button>
</form>
@endsection
