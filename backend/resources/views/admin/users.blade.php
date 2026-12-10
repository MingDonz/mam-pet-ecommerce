@extends('admin.layout')
@section('title', 'Quản lý tài khoản')
@section('content')
@php($roles = ['admin'=>'Quản trị viên','shop'=>'Chủ shop','customer'=>'Khách hàng','staff'=>'Nhân viên cũ'])
<form class="filters" method="get">
<label>Vai trò<select name="role"><option value="">Tất cả</option>
@foreach($roles as $value=>$label)<option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>@endforeach
</select></label><button>Lọc</button>
@if(request()->filled('status') || request()->filled('role')) <a class="button secondary" href="{{ url()->current() }}">Xóa bộ lọc</a> @endif
</form>
<div class="panel table"><table role="table" aria-label="Danh sách tài khoản"><thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Tài khoản</th><th scope="col" role="columnheader">Vai trò</th><th scope="col" role="columnheader">Trạng thái</th><th scope="col" role="columnheader">Thao tác</th></tr></thead><tbody role="rowgroup">
@forelse($users as $user)
<tr role="row"><td role="cell"><span class="mobile-label" aria-hidden="true">Tài khoản</span>{{ $user->name }}<br><small>{{ $user->email }}</small></td><td role="cell"><span class="mobile-label" aria-hidden="true">Vai trò</span>{{ $roles[$user->role] ?? $user->role }}</td>
<td role="cell"><span class="mobile-label" aria-hidden="true">Trạng thái</span><span class="status status-{{ $user->status }}">{{ $user->status === 'banned' ? 'Đã khóa' : 'Đang hoạt động' }}</span></td><td role="cell"><span class="mobile-label" aria-hidden="true">Thao tác</span>
@if(!$user->is(auth()->user()))
@php($action = $user->status === 'banned' ? 'unban' : 'ban')
@include('admin.action', ['path'=>"/admin/users/$user->id/$action", 'label'=>$action === 'ban' ? 'Khóa tài khoản' : 'Mở khóa', 'confirm'=>$action === 'ban'])
@endif
</td></tr>
@empty<tr role="row"><td colspan="4">Không có tài khoản phù hợp.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pages', ['pages'=>$users])
@endsection
