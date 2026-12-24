<?php

namespace App\Payments;

use Illuminate\Contracts\Container\Container;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Resolves the adapter for a provider name configured in config/payments.php. */
class PaymentGatewayManager
{
    public function __construct(private readonly Container $container) {}

    public function gateway(string $provider): PaymentGateway
    {
        $class = config("payments.gateways.{$provider}.driver");

        if (! is_string($class) || ! is_a($class, PaymentGateway::class, true)) {
            throw new NotFoundHttpException("Unknown payment provider [{$provider}].");
        }

        return $this->container->make($class, ['config' => config("payments.gateways.{$provider}")]);
    }

    public function default(): string
    {
        return (string) config('payments.default');
    }
}
