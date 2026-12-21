<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('items')->latest('id')->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items', 'statusLogs']);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('cancel', $order);
        $orders->cancelByCustomer($order, $request->user());

        return redirect()->route('orders.show', $order)->with('success', 'Đã hủy đơn hàng.');
    }
}
