<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') · Măm Pet</title>
<link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body>
<a class="skip" href="#main-content">Đến nội dung chính</a>
<div class="@auth shell @else guest @endauth">
<header class="top"><a class="brand" href="{{ url(auth()->check() ? '/admin' : '/admin/login') }}">Măm Pet</a>
@auth
<nav aria-label="Quản trị">
@foreach (['/admin'=>'Tổng quan','/admin/shops'=>'Shop','/admin/users'=>'Tài khoản','/admin/categories'=>'Danh mục'] as $path => $label)
<a href="{{ url($path) }}" @if(request()->is(ltrim($path, '/')) || ($path !== '/admin' && request()->is(ltrim($path, '/').'/*'))) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<form class="logout" method="post" action="{{ url('/admin/logout') }}">@csrf<button class="danger">Đăng xuất</button></form>
@endauth
</header>
<main id="main-content" tabindex="-1">
<h1>@yield('title')</h1>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any() && !request()->routeIs('login'))
<div class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@yield('content')
</main>
</div>
</body>
</html>
