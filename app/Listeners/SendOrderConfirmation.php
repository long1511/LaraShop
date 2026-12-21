<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\OrderConfirmationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Queued: the customer gets the HTTP response immediately and the email is sent
 * by a queue worker, so a slow mail server never slows down checkout.
 */
class SendOrderConfirmation implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['items', 'user']);

        if ($order->user?->email) {
            Mail::to($order->user->email)->send(new OrderConfirmationMail($order));
        }
    }
}
