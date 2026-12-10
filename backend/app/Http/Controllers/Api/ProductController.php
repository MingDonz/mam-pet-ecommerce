<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $products = Product::with(['category:id,name,slug', 'brand:id,name'])
            ->whereNull('shop_id')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return ProductResource::collection($products);
    }
}
