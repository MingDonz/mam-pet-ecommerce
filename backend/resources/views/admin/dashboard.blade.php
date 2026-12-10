@extends('admin.layout')
@section('title', 'Tổng quan')
@section('content')
<section class="panel queue" aria-labelledby="queue-title">
    <div><h2 id="queue-title">Shop chờ duyệt</h2><strong class="metric">{{ number_format($counts['pending'], 0, ',', '.') }}</strong></div>
    <a class="button" href="{{ url('/admin/shops?status=pending') }}">Xem danh sách chờ duyệt</a>
</section>
<section class="panel">
    <h2>Thống kê danh bạ</h2>
    <dl class="totals">
        @foreach (['shops'=>'Tổng số shop','approved'=>'Đã duyệt','rejected'=>'Từ chối','suspended'=>'Tạm ẩn','users'=>'Tài khoản'] as $key => $label)
            <div><dt>{{ $label }}</dt><dd class="metric">{{ number_format($counts[$key], 0, ',', '.') }}</dd></div>
        @endforeach
    </dl>
</section>
@endsection
