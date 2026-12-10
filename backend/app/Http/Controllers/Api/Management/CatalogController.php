<?php

namespace App\Http\Controllers\Api\Management;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function product(int $id)
    {
        return Product::with(['category' => fn ($query) => $query->withTrashed()])->findOrFail($id);
    }

    public function category(int $id)
    {
        return Category::withCount('products')->findOrFail($id);
    }

    public function products(Request $request)
    {
        return $this->filteredProducts(Product::query(), $request)->orderByDesc('id')->paginate(10);
    }

    public function trashedProducts(Request $request)
    {
        return $this->filteredProducts(Product::onlyTrashed(), $request)
            ->orderByDesc('deleted_at')->orderByDesc('id')->paginate(10);
    }

    private function filteredProducts(Builder $query, Request $request): Builder
    {
        return $query->with(['category' => fn ($q) => $q->withTrashed()])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$request->input('search').'%')
                ->orWhere('sku', 'like', '%'.$request->input('search').'%')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->input('category_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')));
    }

    public function saveProduct(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', 'max:80', Rule::unique('products')->ignore($id)],
            'category_id' => ['required', 'integer', Rule::exists('category', 'id')->whereNull('deleted_at')],
            'price' => 'required|integer|min:0|max:1000000000',
            'stock' => 'required|integer|min:0|max:1000000',
            'status' => 'required|in:active,inactive',
            'image' => 'nullable|string|max:255',
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        unset($data['image_file']);
        $uploadedPath = null;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $basename = Str::substr(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 0, 100) ?: 'san-pham';
            $directory = 'products/uploads/'.Str::uuid();
            $filename = $basename.'.'.$file->extension();
            $file->move(public_path($directory), $filename);
            $uploadedPath = $directory.'/'.$filename;
            $data['image'] = $uploadedPath;
        }

        if (array_key_exists('image', $data)) {
            $data['image'] ??= '';
        }

        try {
            return DB::transaction(function () use ($data, $id) {
                Category::whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
                // Cùng khóa sản phẩm với tạo/hủy đơn để cập nhật kho không ghi đè lẫn nhau.
                $product = $id ? Product::lockForUpdate()->findOrFail($id) : new Product;
                $product->forceFill($data);
                if (! $id) {
                    $brand = Brand::firstOrCreate(['name' => 'Măm Pet'], ['description' => 'Thương hiệu demo', 'image' => '']);
                    $product->forceFill(['brand_id' => $brand->id, 'description' => $data['name'], 'image' => $data['image'] ?? '', 'discount' => 0]);
                }
                $product->discount = min($product->discount ?? 0, $product->price);
                $product->discount_price = $product->price - $product->discount;
                $product->save();

                return response()->json($product->load('category'), $id ? 200 : 201);
            });
        } catch (\Throwable $error) {
            // Chỉ dọn file vừa tải nếu lưu sản phẩm thất bại, không đụng ảnh đang được sử dụng.
            if ($uploadedPath) {
                File::delete(public_path($uploadedPath));
            }
            throw $error;
        }
    }

    public function deleteProduct(int $id)
    {
        return DB::transaction(function () use ($id) {
            $product = Product::lockForUpdate()->findOrFail($id);
            abort_if($product->orderDetails()->exists(), 409, 'Sản phẩm đã có đơn hàng. Hãy chuyển sang ngừng bán.');
            $product->delete();

            return response()->json(['message' => 'Đã chuyển sản phẩm vào danh sách đã xóa.']);
        });
    }

    public function restoreProduct(int $id)
    {
        return DB::transaction(function () use ($id) {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);
            abort_if(! Category::whereKey($product->category_id)->exists(), 409, 'Hãy khôi phục danh mục của sản phẩm trước.');
            abort_if(! Brand::whereKey($product->brand_id)->exists(), 409, 'Hãy khôi phục thương hiệu của sản phẩm trước.');
            $product->restore();

            return response()->json(['message' => 'Đã khôi phục sản phẩm.']);
        });
    }

    public function forceDeleteProduct(int $id)
    {
        return DB::transaction(function () use ($id) {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);
            abort_if($product->orderDetails()->exists() || $product->stocks()->exists(),
                409, 'Không thể xóa vĩnh viễn sản phẩm đã có đơn hàng hoặc lịch sử kho.');
            $product->forceDelete();

            return response()->json(['message' => 'Đã xóa vĩnh viễn sản phẩm.']);
        });
    }

    public function categories()
    {
        return Category::withCount('products')->orderBy('name')->get();
    }

    public function saveCategory(Request $request, ?int $id = null)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'status' => 'required|boolean', 'icon' => 'nullable|string|max:255', 'sort_order' => 'sometimes|integer|min:0|max:2147483647']);
        $category = $id ? Category::findOrFail($id) : new Category;
        if (! $id) {
            $category->fill(['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(8)), 'description' => '', 'image' => '']);
        }
        $category->fill($data)->save();

        return response()->json($category, $id ? 200 : 201);
    }

    public function deleteCategory(int $id)
    {
        return DB::transaction(function () use ($id) {
            $category = Category::lockForUpdate()->findOrFail($id);
            abort_if($category->products()->withTrashed()->exists() || $category->children()->withTrashed()->exists(),
                409, 'Danh mục đang chứa sản phẩm hoặc danh mục con. Hãy chuyển sang ngừng hoạt động.');
            $category->delete();

            return response()->json(['message' => 'Đã xóa danh mục.']);
        });
    }
}
