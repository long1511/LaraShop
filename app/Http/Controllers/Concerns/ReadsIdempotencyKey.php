<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait ReadsIdempotencyKey
{
    /** The client must send a unique key per operation, so retries never charge or refund twice. */
    protected function idempotencyKey(Request $request): string
    {
        $key = (string) $request->header('Idempotency-Key');

        if (preg_match('/^[A-Za-z0-9_-]{8,100}$/', $key) !== 1) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Cần header Idempotency-Key (8-100 ký tự A-Z, 0-9, - hoặc _).'],
            ]);
        }

        return $key;
    }
}
