<?php

namespace App\Http\Requests;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $integer = ['integer', 'min:0', 'max:2147483647'];

        return [
            'name' => [...$presence, 'string', 'max:255'],
            'category_id' => [...$presence, 'integer', Rule::exists(Category::class, 'id')->withoutTrashed()],
            'brand_id' => [...$presence, 'integer', Rule::exists(Brand::class, 'id')->withoutTrashed()],
            'description' => [...$presence, 'string', 'max:255'],
            'image' => [...$presence, 'string', 'max:255'],
            'price' => [...$presence, ...$integer],
            'discount' => [...$presence, ...$integer],
            'stock' => [...$presence, ...$integer],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Danh mục không tồn tại hoặc đã bị xóa.',
            'brand_id.exists' => 'Thương hiệu không tồn tại hoặc đã bị xóa.',
        ];
    }
}
