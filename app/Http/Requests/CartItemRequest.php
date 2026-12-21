<?php

namespace App\Http\Requests;

use App\Services\CartService;
use Illuminate\Foundation\Http\FormRequest;

class CartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $min = $this->isMethod('post') ? 1 : 0; // PATCH with 0 removes the line

        return [
            'product_id' => [$this->isMethod('post') ? 'required' : 'prohibited', 'integer', 'exists:products,id'],
            'quantity' => [$this->isMethod('post') ? 'sometimes' : 'required', 'integer', "min:{$min}", 'max:'.CartService::MAX_QUANTITY_PER_ITEM],
        ];
    }
}
