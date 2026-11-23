<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: (string) $this->input('name')),
        ]);
    }


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Khi SỬA: route có {category} -> lấy id để bỏ qua chính nó
        // Khi THÊM: không có {category} -> $id = null
        $id = $this->route('category')?->id;

        return [
            'parent_id'   => ['nullable', 'integer', 'exists:categories,id', Rule::notIn([$id])],
            'name'        => ['required', 'string', 'max:150'],
            'slug'        => [
                'required',
                'string',
                'max:170',
                Rule::unique('categories', 'slug')->ignore($id)
            ],
            'description' => ['nullable', 'string'],
            'image'       => ['nullable', 'string', 'max:255'],
            'sort_order'  => ['sometimes', 'integer', 'min:0'],
            'status'      => ['sometimes', 'boolean'],
        ];
    }


    // Thông báo lỗi tiếng Việt
    public function messages(): array
    {
        return [
            'name.required'    => 'Vui lòng nhập tên danh mục.',
            'name.max'         => 'Tên danh mục tối đa 150 ký tự.',
            'slug.unique'      => 'Slug đã tồn tại, hãy đổi tên hoặc nhập slug khác.',
            'parent_id.exists' => 'Danh mục cha không tồn tại.',
            'parent_id.not_in' => 'Không thể chọn chính danh mục này làm danh mục cha.',
            'status.boolean'   => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
