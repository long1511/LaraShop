<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'shipping_name' => ['required', 'string', 'max:100'],
            'shipping_phone' => ['required', 'string', 'regex:/^(0|\+84)[0-9]{9,10}$/'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:32'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'shipping_name' => 'tên người nhận',
            'shipping_phone' => 'số điện thoại',
            'shipping_address' => 'địa chỉ giao hàng',
            'payment_method' => 'phương thức thanh toán',
        ];
    }
}
