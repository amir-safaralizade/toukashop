<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\Payment\OnlineSettlement;
use App\Services\Payment\StalePayment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';
    protected $description = 'Check outstanding online payments and retry reviewed orders';

    public function handle(StalePayment $payments, OnlineSettlement $settlement): int
    {
        $base = Transaction::whereHasMorph('payable', [Order::class], fn ($q) => $q->where('payment_method', 'online'));
        $reviews = (clone $base)->where('review_state', 'retry')->where('status', 'success')->limit(50)->get();
        foreach ($reviews as $review) {
            DB::transaction(function () use ($review, $settlement) {
                $order = Order::whereKey($review->payable_id)->lockForUpdate()->firstOrFail();
                $attempt = $order->transactions()->whereKey($review->id)->lockForUpdate()->firstOrFail();
                if ($attempt->review_state === 'retry') {
                    $settlement->settle($order, $attempt);
                }
            });
        }
        $attempts = $base->where('gateway', 'zibal')->where('status', 'pending')
            ->whereNotNull('Authority')->where('created_at', '<=', now()->subMinutes(StalePayment::AGE_MINUTES))
            ->where(fn ($q) => $q->whereNull('last_inquired_at')->orWhere('last_inquired_at', '<=', now()->subMinutes(5)))
            ->orderBy('last_inquired_at')->orderBy('id')->limit(40)->get();
        foreach ($attempts as $attempt) {
            Transaction::whereKey($attempt->id)->where('status', 'pending')->update(['last_inquired_at' => now()]);
            try {
                $payments->refresh($attempt);
            } catch (\Exception $exception) {
                report($exception);
                $this->warn("Inquiry deferred for transaction {$attempt->id}");
            }
        }
        // Checkout committed but the browser never opened the gateway.
        $abandoned = Order::where('payment_method', 'online')->where('status', 'ready_to_pay')
            ->where('updated_at', '<=', now()->subMinutes(StalePayment::AGE_MINUTES))
            ->doesntHave('transactions')->orderBy('id')->limit(40)->get();
        foreach ($abandoned as $order) {
            app(\App\Services\OrderService::class)->releaseReservation($order);
        }
        return self::SUCCESS;
    }
}
