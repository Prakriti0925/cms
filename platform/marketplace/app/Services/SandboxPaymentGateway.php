<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use Illuminate\Support\Str;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array
    {
        $sessionId = 'cs_sandbox_'.Str::lower(Str::random(24));

        return [
            'provider' => 'sandbox',
            'session_id' => $sessionId,
            'redirect_url' => $successUrl.'?session_id='.$sessionId.'&order='.$order->order_number,
        ];
    }
}
