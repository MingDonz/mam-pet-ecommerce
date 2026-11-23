<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Requests\CategoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    // GET /api/admin/categories?page=&per_page=&keyword=&status=&all=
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

    public function show(Category $category): CategoryResource
    {
        $category->load(['parent', 'children' => fn($q) => $q->orderBy('sort_order')]);

        return new CategoryResource($category);
    }

    // POST /api/admin/categories
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category->refresh()))
            ->additional(['message' => 'Thêm danh mục thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT /api/admin/categories/{category}
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return (new CategoryResource($category->load('parent')))
            ->additional(['message' => 'Cập nhật danh mục thành công.']);
    }

    // DELETE /api/admin/categories/{category}
    public function destroy(Category $category): JsonResponse
    {
        // Không xóa danh mục còn danh mục con
        if ($category->children()->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: danh mục đang có danh mục con.'],
                422
            );
        }

        // Không xóa danh mục còn sản phẩm (kiểm tra nhanh bằng Query Builder)
        if (DB::table('products')->where('category_id', $category->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: danh mục đang chứa sản phẩm.'],
                422
            );
        }

        $category->delete();

        return response()->json(['message' => 'Đã xóa danh mục.']);
    }
}
