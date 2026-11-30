<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\PublicBrandResource;
use App\Models\Brand;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrandController extends Controller
{
    // GET /api/brands
    public function index(): AnonymousResourceCollection
    {
        $brands = Brand::active()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return PublicBrandResource::collection($brands);
    }

    // GET /api/brands/{slug}
    public function show(string $slug): BrandResource
    {
        $brand = Brand::active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new BrandResource($brand);
    }
}
