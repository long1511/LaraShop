<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cart): View|RedirectResponse
    {
        $request->validate(['coupon_code' => ['nullable', 'string', 'max:32']]);
        $couponCode = $request->input('coupon_code');
        $couponError = null;

        try {
            $summary = $cart->summary($request->user(), $couponCode);
        } catch (BusinessRuleException $e) {
            // Invalid coupon: show the cart without it and explain why
            $summary = $cart->summary($request->user());
            $couponError = $e->getMessage();
            $couponCode = null;
        }

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.show')->with('error', 'Giỏ hàng đang trống.');
        }

        return view('checkout.create', [
            ...$summary,
            'couponCode' => $couponCode,
            'couponError' => $couponError,
            'paymentMethods' => PaymentMethod::cases(),
            'user' => $request->user(),
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout): RedirectResponse
    {
        $order = $checkout->placeOrder($request->user(), $request->validated());

        return redirect()->route('orders.show', $order)->with('success', "Đặt hàng thành công! Mã đơn của bạn là {$order->code}.");
    }
}
