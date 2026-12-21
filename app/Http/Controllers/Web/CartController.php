<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartItemRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(Request $request): View
    {
        return view('cart.show', $this->cart->summary($request->user()));
    }

    public function store(CartItemRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $this->cart->add($request->user(), $product, $request->integer('quantity', 1));

        return back()->with('success', "Đã thêm \"{$product->name}\" vào giỏ hàng.");
    }

    public function update(CartItemRequest $request, Product $product): RedirectResponse
    {
        $this->cart->update($request->user(), $product, $request->integer('quantity'));

        return redirect()->route('cart.show')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->cart->remove($request->user(), $product);

        return redirect()->route('cart.show')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
}
