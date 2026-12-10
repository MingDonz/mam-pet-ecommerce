@extends('admin.layout')
@section('title', 'Quản lý shop')
@section('content')
@php($statuses = ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','suspended'=>'Tạm ẩn'])
<form class="filters" method="get">
<label>Trạng thái<select name="status"><option value="">Tất cả</option>
@foreach($statuses as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
</select></label><button>Lọc</button>
@if(request()->filled('status') || request()->filled('role')) <a class="button secondary" href="{{ url()->current() }}">Xóa bộ lọc</a> @endif
</form>
<div class="panel table"><table role="table" aria-label="Danh sách shop"><thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Shop</th><th scope="col" role="columnheader">Chủ shop</th><th scope="col" role="columnheader">Địa chỉ</th><th scope="col" role="columnheader">Trạng thái</th><th scope="col" role="columnheader">Thao tác</th></tr></thead><tbody role="rowgroup">
@forelse($shops as $shop)
<tr role="row"><td role="cell"><span class="mobile-label" aria-hidden="true">Shop</span>{{ $shop->name }}<br><small>{{ $shop->phone }}</small></td><td role="cell"><span class="mobile-label" aria-hidden="true">Chủ shop</span>{{ $shop->owner->name }}<br><small>{{ $shop->owner->email }}</small></td><td role="cell"><span class="mobile-label" aria-hidden="true">Địa chỉ</span>{{ $shop->address }}<br><small>{{ $shop->latitude }}, {{ $shop->longitude }}</small></td><td role="cell"><span class="mobile-label" aria-hidden="true">Trạng thái</span><span class="status status-{{ $shop->status }}">{{ $statuses[$shop->status] }}</span></td><td role="cell"><span class="mobile-label" aria-hidden="true">Thao tác</span><div class="actions">
@foreach (['approve'=>['approved','Duyệt'],'reject'=>['rejected','Từ chối'],'suspend'=>['suspended','Tạm ẩn']] as $action=>[$status,$label])
@if($status !== $shop->status)
@include('admin.action', ['path'=>"/admin/shops/$shop->id/$action", 'label'=>$label, 'confirm'=>$action !== 'approve'])
@endif
@endforeach
</div></td></tr>
@empty<tr role="row"><td colspan="5">Không có shop phù hợp.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pages', ['pages'=>$shops])
@endsection
