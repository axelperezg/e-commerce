<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;

class CancelOrderAction
{
    /**
     * @throws \Throwable
     */
    public function execute(Order $order): void
    {
        $order->restoreStock();
        $order->update(['status' => OrderStatus::Cancelled]);
    }
}
