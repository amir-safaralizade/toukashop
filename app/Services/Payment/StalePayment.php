<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class StalePayment
{
    public const AGE_MINUTES = 15;

    public function refresh(Transaction $attempt): void
    {
        if ($attempt->gateway !== 'zibal' || !$attempt->Authority || $attempt->status !== 'pending') {
            return;
        }
        $payload = ['merchant' => config('payment.zibal.merchantId'), 'trackId' => $attempt->Authority];
        $response = Http::timeout(8)->post('https://gateway.zibal.ir/v1/inquiry', $payload)->throw()->json();
        if ((int) ($response['result'] ?? 0) !== 100 || !is_numeric($response['status'] ?? null)) {
            throw new \RuntimeException('استعلام وضعیت پرداخت از زیبال ناموفق بود.');
        }
        $status = (int) $response['status'];
        if (in_array($status, [1, 2], true)) {
            $verified = Http::timeout(8)->post('https://gateway.zibal.ir/v1/verify', $payload)->throw()->json();
            if (!in_array((int) ($verified['result'] ?? 0), [100, 201], true)) {
                throw new \RuntimeException('تأیید پرداخت استعلام‌شده تکمیل نشد.');
            }
        }

        DB::transaction(function () use ($attempt, $response, $status) {
            $order = Order::whereKey($attempt->payable_id)->lockForUpdate()->firstOrFail();
            $attempt = $order->transactions()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->status !== 'pending') {
                return;
            }
            $attempt->last_inquired_at = now();
            if (in_array($status, [1, 2], true)) {
                $attempt->status = 'success';
                $attempt->paid_at ??= now();
                $attempt->ref_id ??= $response['refNumber'] ?? null;
                $attempt->save();
                if (isset($response['amount']) && (int) $response['amount'] !== 10 * (int) $attempt->amount) {
                    $attempt->forceFill(['review_state' => 'amount_conflict'])->save();
                    return;
                }
                app(OnlineSettlement::class)->settle($order, $attempt);
            } elseif (in_array($status, range(3, 12), true)) {
                $attempt->status = 'failed';
                $attempt->save();
                app(OrderService::class)->releaseReservation($order);
            } else {
                $attempt->save();
            }
        });
    }
}
