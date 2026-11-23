<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Category::with('parent')
            ->when($request->filled('keyword'), fn($q) =>
            $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn($q) =>
            $q->where('status', $request->integer('status')))
            ->orderBy('sort_order')
            ->orderByDesc('id');

        // ?all=1 -> trả toàn bộ (dùng cho ô chọn danh mục cha)
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Giới hạn per_page trong khoảng 1..50
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    public function show(string $slug): CategoryResource
    {
        $category = Category::active()
            ->where('slug', $slug)
            ->with([
                'parent',
                'children' => fn($q) => $q->active()->orderBy('sort_order'),
            ])
            ->firstOrFail();                  // không có -> tự trả 404

        return new CategoryResource($category);
    }
}
