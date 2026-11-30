<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicCategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    // GET /api/categories
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return PublicCategoryResource::collection($categories);
    }

    // GET /api/categories/{slug}
    public function show(string $slug): PublicCategoryResource
    {
        $category = Category::active()
            ->where('slug', $slug)
            ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
            ->firstOr(fn () => abort(404, 'Không tìm thấy danh mục.'));

        return new PublicCategoryResource($category);
    }
}
