<?php

namespace App\Http\Controllers;

use App\Facades\Sms;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\Payment\PaymentService;
use App\Services\Payment\DTOs\PaymentRequestDTO;
use App\Services\Payment\DTOs\PaymentVerifyDTO;

class CheckoutController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * ثبت و نهایی‌سازی سفارش
     */
    public function checkout(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart' => 'required|array|min:1',
            'cart.*.product_variant_id' => 'required|integer|exists:product_variants,id',
            'cart.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'nullable|string|max:1000',
            'coupon_code' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'اطلاعات نامعتبر است', 'errors' => $validator->errors()], 422);
        }

        try {
            // 1. ساخت سفارش
            $order = $this->orderService->createOrder($request->cart, $request->shipping_address);

            // 2. اعمال کد تخفیف
            if ($request->filled('coupon_code')) {
                $this->orderService->applyCoupon($order, $request->coupon_code);
            }

            // 3. نهایی‌سازی سفارش
            $this->orderService->finalizeOrder($order);

            // 4. هدایت به درگاه پرداخت (الان فقط یک پاسخ نمایشی)
            return response()->json([
                'message' => 'سفارش با موفقیت ثبت شد.',
                'order_id' => $order->id,
                'final_price' => $order->final_price,
                'redirect_to' => route('payment.redirect', [
                    'order_id' => $order->id,
                    'provider' => config('payment.active_provider'),
                ]),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'خطا در ثبت سفارش', 'error' => $e->getMessage()], 500);
        }
    }


    public function redirectToGateway($order_id, $provider, PaymentService $paymentService)
    {
        abort_unless(auth()->check(), 403);
        abort_unless($provider === config('payment.active_provider'), 404);
        $order = Order::whereKey($order_id)->where('user_id', auth()->id())
            ->where('payment_method', 'online')->firstOrFail();

        try {
            $stale = $order->transactions()->where('status', 'pending')->where('gateway', 'zibal')
                ->where('created_at', '<=', now()->subMinutes(\App\Services\Payment\StalePayment::AGE_MINUTES))
                ->latest('id')->first();
            if ($stale) {
                app(\App\Services\Payment\StalePayment::class)->refresh($stale);
            }
            $url = DB::transaction(function () use ($order, $provider, $paymentService) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($order->transactions()->where('status', 'success')->exists()) {
                    return route('account.orders.show', $order);
                }
                if (!in_array($order->status, ['pending', 'ready_to_pay'], true)) {
                    return route('account.orders.show', $order);
                }

                $pending = $order->transactions()->where('status', 'pending')->latest('id')->first();
                if ($pending?->redirect_url) {
                    return $pending->redirect_url;
                }

                if ($pending?->gateway === 'zibal' && $pending->Authority) {
                    return 'https://gateway.zibal.ir/start/' . rawurlencode($pending->Authority);
                }

                $key = "checkoutPrices.{$order->id}";
                $confirmation = request()->isMethod('post') ? (string) request()->string('price_token') : null;
                $review = $this->orderService->reviewPrices($order, session($key, []), $confirmation);
                if ($review) {
                    $this->orderService->releaseReservation($order);
                    return redirect()->route('account.orders.show', $order)
                        ->with("priceReview_{$order->id}", $review);
                }
                if ($order->status === 'pending') {
                    $this->orderService->finalizeOrder($order);
                }
                $token = gen_transaction_id();
                $url = $paymentService->pay(new PaymentRequestDTO(
                    orderId: $order->id,
                    amount: $order->final_price,
                    callbackUrl: route('payment.callback', $token),
                    description: 'پرداخت سفارش #' . $order->id,
                    our_token: $token,
                    provider: $provider
                ));
                $attempt = $order->transactions()->where('our_token', $token)->firstOrFail();
                $attempt->redirect_url = $url;
                $attempt->save();

                return $url;
            });
            if ($url instanceof \Illuminate\Http\RedirectResponse) {
                return $url;
            }
            session()->forget("checkoutPrices.{$order->id}");
            return redirect($url);
        } catch (\Exception $exception) {
            report($exception);
            $this->orderService->releaseReservation($order);
            return redirect()->route('account.orders.show', $order)
                ->with('error', 'شروع پرداخت ممکن نشد. موجودی و وضعیت سفارش را بررسی و دوباره تلاش کنید.');
        }
    }

    public function paymentCallback(Request $request, $our_token, PaymentService $paymentService)
    {
        $attempt = Transaction::where('our_token', $our_token)->firstOrFail();
        $order = $attempt->payable;
        abort_unless($order instanceof Order && $order->payment_method === 'online', 404);

        try {
            $settled = DB::transaction(function () use ($order, $attempt, $request, $paymentService) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $attempt = $order->transactions()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                $verified = $attempt->status === 'success' || $paymentService->verify(
                    new PaymentVerifyDTO(transaction: $attempt, requestData: $request->all())
                );

                if (!$verified) {
                    if ($attempt->refresh()->status === 'failed') {
                        $this->orderService->releaseReservation($order);
                    }
                    return true;
                }

                return app(\App\Services\Payment\OnlineSettlement::class)->settle($order, $attempt);
            });
        } catch (\Exception $exception) {
            report($exception);
            return redirect()->route('cart.factor-status', ['transaction' => encrypt($attempt->id), 'notice' => 'review']);
        }

        if (!$settled) {
            return redirect()->route('cart.factor-status', ['transaction' => encrypt($attempt->id), 'notice' => 'review']);
        }

        return redirect()->route('cart.factor-status', encrypt($attempt->id));
    }
}
