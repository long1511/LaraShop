<?php

use App\Payments\Gateways\SandboxGateway;

return [

    'default' => env('PAYMENT_PROVIDER', 'sandbox'),

    'gateways' => [
        'sandbox' => [
            'driver' => SandboxGateway::class,
            'secret' => env('SANDBOX_WEBHOOK_SECRET'),
            'checkout_url' => env('SANDBOX_CHECKOUT_URL', 'https://sandbox.pay.local/checkout'),
            // Seconds a signed webhook stays valid
            'tolerance' => 300,
        ],
    ],

];
