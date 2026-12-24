<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Concerns\ReadsIdempotencyKey;
use App\Http\Controllers\Controller;
use App\Http\Resources\RefundResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    use ReadsIdempotencyKey;

    public function store(Request $request, Payment $payment, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        [$refund, $created] = $payments->refund(
            $payment, (int) $data['amount'], $data['reason'], $this->idempotencyKey($request), $request->user(),
        );

        return RefundResource::make($refund)->response()->setStatusCode($created ? 201 : 200);
    }
}
