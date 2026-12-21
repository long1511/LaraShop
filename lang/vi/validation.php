<?php

// Vietnamese messages for the validation rules used in this project.
// Rules not listed here fall back to English (APP_FALLBACK_LOCALE=en).
return [
    'after_or_equal' => ':attribute phải là ngày sau hoặc bằng :date.',
    'alpha_dash' => ':attribute chỉ được chứa chữ, số, dấu gạch ngang và gạch dưới.',
    'boolean' => ':attribute phải là đúng hoặc sai.',
    'confirmed' => 'Xác nhận :attribute không khớp.',
    'date' => ':attribute không phải là ngày hợp lệ.',
    'email' => ':attribute phải là địa chỉ email hợp lệ.',
    'enum' => ':attribute không hợp lệ.',
    'exists' => ':attribute không tồn tại.',
    'gt' => [
        'numeric' => ':attribute phải lớn hơn :value.',
    ],
    'in' => ':attribute không hợp lệ.',
    'integer' => ':attribute phải là số nguyên.',
    'max' => [
        'numeric' => ':attribute không được lớn hơn :max.',
        'string' => ':attribute không được dài quá :max ký tự.',
    ],
    'min' => [
        'numeric' => ':attribute phải tối thiểu là :min.',
        'string' => ':attribute phải có ít nhất :min ký tự.',
    ],
    'password' => [
        'letters' => ':attribute phải chứa ít nhất một chữ cái.',
        'numbers' => ':attribute phải chứa ít nhất một chữ số.',
    ],
    'prohibited' => 'Không được gửi trường :attribute.',
    'regex' => ':attribute không đúng định dạng.',
    'required' => 'Vui lòng nhập :attribute.',
    'string' => ':attribute phải là chuỗi ký tự.',
    'unique' => ':attribute đã được sử dụng.',
    'url' => ':attribute phải là đường dẫn hợp lệ.',

    'attributes' => [
        'email' => 'email',
        'password' => 'mật khẩu',
        'name' => 'tên',
        'quantity' => 'số lượng',
        'price' => 'giá bán',
        'compare_at_price' => 'giá gốc',
        'stock' => 'tồn kho',
        'category_id' => 'danh mục',
        'coupon_code' => 'mã giảm giá',
    ],
];
