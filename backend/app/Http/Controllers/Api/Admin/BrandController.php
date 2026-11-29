<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class BrandController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Brand::query()
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))
            ->orderByDesc('id');

        if ($request->boolean('all')) {
            return BrandResource::collection($query->get());
        }

        $perPage = max(1, min($request->integer('per_page', 10), 50));

        return BrandResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function store(BrandRequest $request): JsonResponse
    {
        $brand = Brand::create($request->validated());

        return (new BrandResource($brand->refresh()))
            ->additional(['message' => 'Thêm thương hiệu thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Brand $brand): BrandResource
    {
        return new BrandResource($brand);
    }

    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $brand->update($request->validated());

        return (new BrandResource($brand))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    public function destroy(Brand $brand): JsonResponse
    {
        if (DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: thương hiệu đang chứa sản phẩm.'], 422);
        }

        $brand->delete();

        return response()->json(['message' => 'Đã xóa thương hiệu.']);
    }

    public function trashed(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $brands = Brand::onlyTrashed()
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->orderByDesc('deleted_at')
            ->paginate($perPage)
            ->withQueryString();

        return BrandResource::collection($brands);
    }

    public function restore(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $brand->restore();

        return (new BrandResource($brand))
            ->additional(['message' => 'Đã khôi phục thương hiệu.'])
            ->response();
    }

    public function forceDelete(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);

        if (DB::table('products')->where('brand_id', $id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa vĩnh viễn: thương hiệu đang chứa sản phẩm.'], 422);
        }

        $brand->forceDelete();

        return response()->json(['message' => 'Đã xóa vĩnh viễn thương hiệu.']);
    }
}
