@extends('admin.layout')
@section('title', 'Danh mục')
@section('content')
<section class="panel">
<h2>Thêm danh mục</h2>
<form class="filters" method="post" action="{{ url('/admin/categories') }}">
@csrf
<label>Tên<input name="name" maxlength="100" required></label>
<label>Biểu tượng<input name="icon" maxlength="255"></label>
<label>Thứ tự<input name="sort_order" type="number" min="0" value="0"></label>
<label>Trạng thái<select name="status"><option value="1">Hoạt động</option><option value="0">Ẩn</option></select></label>
<button>Thêm</button>
</form>
</section>
<section class="panel">
@forelse($categories as $category)
<details><summary>{{ $category->name }} · {{ $category->products_count }} sản phẩm</summary>
<form class="filters" method="post" action="{{ url('/admin/categories/'.$category->id) }}">
@csrf
@method('PUT')
<label>Tên<input name="name" value="{{ $category->name }}" maxlength="100" required></label>
<label>Biểu tượng<input name="icon" value="{{ $category->icon }}" maxlength="255"></label>
<label>Thứ tự<input name="sort_order" type="number" min="0" value="{{ $category->sort_order }}"></label>
<label>Trạng thái<select name="status"><option value="1" @selected($category->status)>Hoạt động</option><option value="0" @selected(!$category->status)>Ẩn</option></select></label>
<button>Lưu</button>
</form>
@include('admin.action', ['path'=>'/admin/categories/'.$category->id, 'method'=>'DELETE', 'label'=>'Xóa danh mục', 'confirm'=>true])
</details>
@empty<p>Chưa có danh mục.</p>@endforelse
</section>
@endsection
