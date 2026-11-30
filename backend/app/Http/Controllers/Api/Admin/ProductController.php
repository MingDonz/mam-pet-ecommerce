<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->filteredProducts(Product::query(), $request)->orderByDesc('id');

        if ($request->boolean('all')) {
            return AdminProductResource::collection($query->get());
        }

        return $this->paginate($query, $request);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = new Product;
        $this->save($product, $request->validated());

        return (new AdminProductResource($product->load($this->relations())))
            ->additional(['message' => 'Thêm sản phẩm thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($product->load($this->relations()));
    }

    public function update(ProductRequest $request, Product $product): AdminProductResource
    {
        $product = DB::transaction(function () use ($request, $product) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $this->save($product, $request->validated());

            return $product;
        });

        return (new AdminProductResource($product->load($this->relations())))
            ->additional(['message' => 'Cập nhật sản phẩm thành công.']);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Đã xóa sản phẩm.']);
    }

    public function trashed(Request $request): AnonymousResourceCollection
    {
        $query = $this->filteredProducts(Product::onlyTrashed(), $request)
            ->orderByDesc('deleted_at')
            ->orderByDesc('id');

        return $this->paginate($query, $request);
    }

    public function restore(int $id): AdminProductResource
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return (new AdminProductResource($product->load($this->relations())))
            ->additional(['message' => 'Đã khôi phục sản phẩm.']);
    }

    public function forceDelete(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($product->orderDetails()->exists() || $product->stocks()->exists()) {
                return response()->json([
                    'message' => 'Không thể xóa vĩnh viễn sản phẩm đã có chi tiết đơn hàng hoặc lịch sử kho.',
                ], 422);
            }

            $product->forceDelete();

            return response()->json(['message' => 'Đã xóa vĩnh viễn sản phẩm.']);
        });
    }

    private function filteredProducts(Builder $query, Request $request): Builder
    {
        return $query->with($this->relations())
            ->when($request->filled('keyword'), fn (Builder $query) => $query
                ->where('name', 'like', '%'.$request->string('keyword').'%'))
            ->when($request->filled('category_id'), fn (Builder $query) => $query
                ->where('category_id', $request->integer('category_id')))
            ->when($request->filled('brand_id'), fn (Builder $query) => $query
                ->where('brand_id', $request->integer('brand_id')));
    }

    private function paginate(Builder $query, Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        return AdminProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    private function relations(): array
    {
        return [
            'category' => fn ($query) => $query->withTrashed(),
            'brand' => fn ($query) => $query->withTrashed(),
        ];
    }

    private function save(Product $product, array $attributes): void
    {
        $product->fill($attributes);

        if ($product->discount > $product->price) {
            throw ValidationException::withMessages([
                'discount' => 'Mức giảm không được lớn hơn giá sản phẩm.',
            ]);
        }

        $product->discount_price = $product->price - $product->discount;
        $product->save();
    }
}
