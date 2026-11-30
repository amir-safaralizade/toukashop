<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;

class OnlineSettlement
{
    // Called after verification, while the caller owns the order and transaction locks.
    public function settle(Order $order, Transaction $attempt): bool
    {
        if (in_array($attempt->review_state, ['refunded', 'amount_conflict'], true)) {
            return false;
        }
        try {
            DB::transaction(function () use ($order, $attempt) {
                if ((int) $attempt->amount !== (int) $order->final_price) {
                    throw new \DomainException('مبلغ پرداخت با مبلغ سفارش متفاوت است.');
                }
                if ($order->status === 'pending') {
                    app(OrderService::class)->finalizeOrder($order);
                }
                if (!in_array($order->status, ['shipped', 'completed'], true)) {
                    app(OrderService::class)->markAsPaid($order);
                }
            });
            if ($attempt->review_state) {
                $attempt->forceFill(['review_state' => 'resolved'])->save();
            }
            return true;
        } catch (\Exception $exception) {
            report($exception);
            $attempt->forceFill(['review_state' => 'open'])->save();
            return false;
        }
    }
}
