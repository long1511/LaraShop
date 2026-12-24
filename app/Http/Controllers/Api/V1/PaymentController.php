<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ReadsIdempotencyKey;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    use ReadsIdempotencyKey;

    public function store(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        Gate::authorize('pay', $order);

        [$payment, $created] = $payments->start($order, $this->idempotencyKey($request));

        return PaymentResource::make($payment)->response()->setStatusCode($created ? 201 : 200);
    }
}
