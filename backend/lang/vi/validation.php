<?php

return [
    'image' => ':attribute phải là file ảnh hợp lệ.',
    'mimes' => ':attribute phải có định dạng :values.',
    'required' => 'Vui lòng nhập :attribute.',
    'email' => ':attribute phải là địa chỉ email hợp lệ.',
    'unique' => ':attribute đã được sử dụng.',
    'exists' => ':attribute không tồn tại.',
    'integer' => ':attribute phải là số nguyên.',
    'string' => ':attribute phải là chuỗi ký tự.',
    'boolean' => ':attribute không hợp lệ.',
    'in' => ':attribute không hợp lệ.',
    'regex' => ':attribute không đúng định dạng.',
    'uuid' => ':attribute không hợp lệ.',
    'array' => ':attribute phải là danh sách.',
    'distinct' => 'Không chọn trùng sản phẩm trong đơn.',
    'confirmed' => 'Xác nhận :attribute chưa khớp.',
    'min' => ['numeric' => ':attribute phải từ :min trở lên.', 'string' => ':attribute cần ít nhất :min ký tự.', 'array' => 'Chọn ít nhất :min sản phẩm.'],
    'max' => ['numeric' => ':attribute không được vượt quá :max.', 'string' => ':attribute tối đa :max ký tự.', 'array' => 'Chọn tối đa :max sản phẩm.', 'file' => ':attribute tối đa :max KB.'],
    'attributes' => [
        'name' => 'tên', 'email' => 'email', 'password' => 'mật khẩu', 'sku' => 'mã SKU',
        'category_id' => 'danh mục', 'price' => 'giá', 'stock' => 'tồn kho', 'status' => 'trạng thái', 'image' => 'ảnh sản phẩm', 'image_file' => 'ảnh sản phẩm',
        'customer_name' => 'tên khách hàng', 'customer_phone' => 'số điện thoại', 'items' => 'sản phẩm',
        'items.*.product_id' => 'sản phẩm', 'items.*.quantity' => 'số lượng', 'request_key' => 'mã yêu cầu',
    ],
];
