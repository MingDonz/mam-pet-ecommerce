<?php

namespace App\Http\Controllers\Api;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ShopImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopInventoryController
{
    public function index(Request $request, int $id)
    {
        return $request->user()->shops()->findOrFail($id)->products()->latest('id')->paginate(20);
    }

    public function store(Request $request, int $id)
    {
        $shop = $request->user()->shops()->findOrFail($id);

        return response()->json($this->save($request, new Product, $shop->id), 201);
    }

    public function update(Request $request, int $id)
    {
        $product = $this->ownedProduct($request, $id);

        return $this->save($request, $product, $product->shop_id);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ownedProduct($request, $id)->delete();

        return response()->noContent();
    }

    public function addImage(Request $request, int $id)
    {
        $data = $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $path = null;
        try {
            $image = DB::transaction(function () use ($request, $id, $data, &$path) {
                $shop = $request->user()->shops()->lockForUpdate()->findOrFail($id);
                if ($shop->images()->count() >= 10) {
                    throw ValidationException::withMessages(['image' => 'Mỗi shop được tải tối đa 10 ảnh.']);
                }
                $path = $data['image']->store('shop-images', 'public');
                abort_unless($path, 500, 'Không lưu được ảnh.');
                $order = (int) $shop->images()->max('sort_order') + 1;

                return $shop->images()->create(['path' => $path, 'sort_order' => $order]);
            });
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }

        return response()->json($image, 201);
    }

    public function deleteImage(Request $request, int $id)
    {
        $image = ShopImage::whereHas('shop', fn ($query) => $query->where('user_id', $request->user()->id))->findOrFail($id);
        $image->delete();
        Storage::disk('public')->delete($image->path);

        return response()->noContent();
    }

    private function ownedProduct(Request $request, int $id): Product
    {
        return Product::whereHas('shop', fn ($query) => $query->where('user_id', $request->user()->id))->findOrFail($id);
    }

    private function save(Request $request, Product $product, int $shopId): Product
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('category', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:255', 'brand' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255', 'price' => 'required|integer|min:0|max:1000000000',
            'image' => 'nullable|string|max:255', 'stock' => 'required|integer|min:0|max:1000000',
            'status' => 'sometimes|in:active,inactive',
        ]);
        return DB::transaction(function () use ($data, $product, $shopId) {
            if ($product->exists) {
                $product = Product::lockForUpdate()->findOrFail($product->id);
            }
            $brandName = array_key_exists('brand', $data) ? $data['brand'] : $product->brand_name;
            $brand = Brand::firstOrCreate(['name' => $brandName ?: 'Không thương hiệu'], ['description' => '', 'image' => '']);
            $product->forceFill([
                'shop_id' => $shopId, 'name' => $data['name'], 'category_id' => $data['category_id'],
                'brand_name' => $brandName, 'brand_id' => $brand->id, 'price' => $data['price'],
                'discount' => 0, 'discount_price' => $data['price'], 'stock' => $data['stock'],
                'image' => array_key_exists('image', $data) ? ($data['image'] ?? '') : ($product->image ?? ''),
                'description' => array_key_exists('description', $data) ? ($data['description'] ?? '') : ($product->description ?? ''),
                'status' => $data['status'] ?? $product->status ?? 'active',
                'sku' => $product->sku ?? 'SHOP-'.Str::uuid(),
            ])->save();

            return $product;
        });
    }
}
