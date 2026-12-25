<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Order;

interface PaymentGatewayInterface
{
    /**
     * Initiate a provider checkout session for a pending order.
     *
     * @return array{provider: string, session_id: string, redirect_url: string}
     */
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array;
}
