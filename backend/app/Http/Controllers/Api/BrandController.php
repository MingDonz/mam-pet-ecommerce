<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrandController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BrandResource::collection(Brand::active()->orderBy('name')->orderBy('id')->get());
    }

    public function show(string $identifier): BrandResource
    {
        $brand = Brand::active()
            ->where(function ($query) use ($identifier) {
                if (is_numeric($identifier)) {
                    $query->where('id', $identifier);
                } else {
                    $query->where('name', $identifier);
                }
            })
            ->firstOr(fn () => abort(404, 'Không tìm thấy thương hiệu.'));

        return new BrandResource($brand);
    }
}
