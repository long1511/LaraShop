<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(Request $request): CartResource
    {
        $request->validate(['coupon_code' => ['nullable', 'string', 'max:32']]);

        return CartResource::make($this->cart->summary($request->user(), $request->input('coupon_code')));
    }

    public function store(CartItemRequest $request): CartResource
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $this->cart->add($request->user(), $product, $request->integer('quantity', 1));

        return $this->show($request);
    }

    public function update(CartItemRequest $request, Product $product): CartResource
    {
        $this->cart->update($request->user(), $product, $request->integer('quantity'));

        return $this->show($request);
    }

    public function destroy(Request $request, Product $product): CartResource
    {
        $this->cart->remove($request->user(), $product);

        return $this->show($request);
    }

    public function clear(Request $request): CartResource
    {
        $this->cart->clear($request->user());

        return $this->show($request);
    }
}
