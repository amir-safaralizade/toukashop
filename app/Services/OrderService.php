<?php

namespace App\Services;

use App\Enums\SmsTemplate;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Coupon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use App\Services\CouponService;

class OrderService
{
    private function purchasableVariant(int $id): ProductVariant
    {
        $variant = ProductVariant::whereKey($id)->where('is_active', true)->lockForUpdate()->first();
        $product = $variant ? Product::whereKey($variant->product_id)->where('status', true)->lockForUpdate()->first() : null;
        if (! $variant || ! $product) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cart' => 'یکی از محصولات سبد خرید دیگر قابل خرید نیست. لطفاً سبد خرید را دوباره بررسی کنید.',
            ]);
        }
        $variant->setRelation('product', $product);

        return $variant;
    }

    private function insufficientStock(ProductVariant $variant): \Illuminate\Validation\ValidationException
    {
        $available = max(0, (int) $variant->stock);
        $message = $available > 0
            ? "موجودی «{$variant->product->name}» کافی نیست؛ فقط {$available} عدد موجود است. لطفاً تعداد را در سبد خرید اصلاح کنید."
            : "«{$variant->product->name}» ناموجود شده است. لطفاً آن را از سبد خرید حذف کنید.";

        return \Illuminate\Validation\ValidationException::withMessages(['cart' => $message]);
    }

    public function createOrder(array $cartItems, ?string $shippingAddress = null): Order
    {
        return DB::transaction(function () use ($cartItems, $shippingAddress) {
            $totalPrice = 0;
            $requestedByVariant = [];

            foreach ($cartItems as $item) {
                $variantId = (int) $item['product_variant_id'];
                $requestedByVariant[$variantId] = ($requestedByVariant[$variantId] ?? 0) + (int) $item['quantity'];
            }

            foreach ($requestedByVariant as $variantId => $requestedQuantity) {
                $variant = $this->purchasableVariant($variantId);
                if ($variant->stock < $requestedQuantity) {
                    throw $this->insufficientStock($variant);
                }
            }

            $order = new Order();
            $order->user_id = Auth::id();
            $order->status = 'pending';
            $order->discount_amount = 0;
            $order->tracking_code = $this->gen_tracking_code();

            foreach ($cartItems as $item) {
                $variant = $this->purchasableVariant((int) $item['product_variant_id']);
                $product = $variant->product;
                $quantity = $item['quantity'];
                $unitPrice = $variant->price ?? $product->price;
                $total = $unitPrice * $quantity;

                $totalPrice += $total;
            }

            $order->total_price = $totalPrice;
            $order->final_price = $totalPrice;
            $order->save();

            foreach ($cartItems as $item) {
                $variant = $this->purchasableVariant((int) $item['product_variant_id']);
                $product = $variant->product;
                $quantity = $item['quantity'];
                $unitPrice = $variant->price ?? $product->price;
                $total = $unitPrice * $quantity;

                $orderItem = $order->items()->create([
                    'receipt_snapshot' => OrderItem::snapshotFor($variant),
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $total,
                ]);

                foreach ($variant->attributeValues as $attributeValue) {
                    $orderItem->attributeValues()->attach($attributeValue->id, [
                        'attribute_id' => $attributeValue->pivot->attribute_id,
                    ]);
                }
            }

            return $order;
        });
    }

    public function applyCoupon(Order $order, string $code, CouponService $couponService): void
    {
        $couponService->applyToOrder($order, $code);
    }

    // Called with the order locked, before creating a new online payment.
    public function reviewPrices(Order $order, array $displayed, ?string $confirmation): ?array
    {
        $changes = [];
        $lines = [];
        $total = 0;
        $order->load('items', 'shipment');
        foreach ($order->items->sortBy('product_variant_id') as $item) {
            $variant = $this->purchasableVariant((int) $item->product_variant_id);
            $price = (int) ($variant->price ?? $variant->product->price);
            $old = (int) ($displayed[$variant->id] ?? $item->unit_price);
            $lines[$item->id] = [$price, (int) $item->quantity];
            $total += $price * $item->quantity;
            if ($old !== $price) {
                $changes[] = [
                    'name' => $variant->product->name,
                    'attributes' => collect($item->receipt_snapshot['attributes'] ?? [])->pluck('value')->implode('، '),
                    'old' => $old, 'new' => $price,
                ];
            }
        }

        $discount = (int) $order->discount_amount;
        if ($total !== (int) $order->total_price && $discount > 0) {
            $coupon = $order->coupons()->firstOrFail();
            $discount = app(CouponService::class)->calculateDiscount($coupon, $total);
        }
        $final = $total - $discount + (int) $order->shipment->shipping_cost;
        if ($final <= 0) {
            throw new \DomainException('Invalid payment amount');
        }
        $token = hash_hmac('sha256', json_encode([$order->id, $lines, $final]), config('app.key'));
        if (($changes || $confirmation !== null) && !hash_equals($token, $confirmation ?? '')) {
            return compact('changes', 'final', 'token');
        }
        foreach ($order->items as $item) {
            [$price, $quantity] = $lines[$item->id];
            if ((int) $item->unit_price !== $price) {
                $item->update(['unit_price' => $price, 'total_price' => $price * $quantity]);
            }
        }
        $order->update(['total_price' => $total, 'discount_amount' => $discount, 'final_price' => $final]);

        return null;
    }

    public function finalizeOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load('items', 'shipment');

            if ($order->status !== 'pending') {
                throw new \Exception("فقط سفارش‌هایی که در وضعیت در انتظار هستند قابل نهایی‌سازی‌اند.");
            }
            if ($order->items->isEmpty()) {
                throw new \Exception("نمی‌توان سفارشی بدون آیتم را نهایی کرد.");
            }
            if ($order->final_price <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cart' => 'مبلغ نهایی سفارش صفر است و امکان ثبت آن وجود ندارد. لطفاً با پشتیبانی تماس بگیرید.',
                ]);
            }
            if (!$order->shipment) {
                throw new \Exception("اطلاعات ارسال برای این سفارش ثبت نشده است.");
            }

            $productsToUpdate = [];
            foreach ($order->items->sortBy('product_variant_id') as $item) {
                $variant = $this->purchasableVariant((int) $item->product_variant_id);
                if ($variant->stock < $item->quantity) {
                    throw $this->insufficientStock($variant);
                }
                $variant->decrement('stock', $item->quantity);
                $productsToUpdate[$variant->product_id] = $variant->product;
            }

            $order->update(['status' => 'ready_to_pay']);
            foreach ($productsToUpdate as $product) {
                $product->updateTotalStock();
            }
        });
    }

    // public function markAsPaid(Order $order): void
    // {
    //     DB::transaction(function () use ($order) {
    //         if ($order->status === 'paid') {
    //             throw new \Exception("این سفارش قبلاً پرداخت شده است.");
    //         }

    //         $order->status = 'paid';
    //         $order->save();

    //         foreach ($order->items as $item) {

    //             $variant = $item->variant;

    //             if ($variant->stock >= $item->quantity) {
    //                 $variant->decrement('stock', $item->quantity);
    //             } else {
    //                 $variant->update(['stock' => 0]);
    //                 throw new \Exception("موجودی واریانت {$variant->id} کافی نیست.");
    //             }
    //         }
    //     });
    // }

    public function markAsPaid(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'paid') {
                return;
            }
            if ($order->status !== 'ready_to_pay') {
                throw new \Exception("وضعیت سفارش برای ثبت پرداخت معتبر نیست.");
            }
            $order->update(['status' => 'paid']);
            DB::afterCommit(function () use ($order) {
                try {
                    $sent = sms()->sendTemplate($order->phone, SmsTemplate::COMPLETE_ORDER, [
                        'ORDER_NUMBER' => (string) ($order->tracking_code ?: $order->id),
                    ]);
                    if (!$sent) {
                        logger()->warning('Order completion SMS failed', ['order_id' => $order->id]);
                    }
                } catch (\Throwable $exception) {
                    logger()->warning('Order completion SMS failed', ['order_id' => $order->id]);
                }
            });
        });
    }

    public function cancelOrder(Order $order): void
    {
        if (!in_array($order->status, ['pending', 'ready_to_pay'], true)) {
            throw new \Exception("سفارش در وضعیت فعلی قابل لغو نیست.");
        }

        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (!in_array($order->status, ['pending', 'ready_to_pay'], true)) {
                throw new \Exception("سفارش در وضعیت فعلی قابل لغو نیست.");
            }
            $shouldRestoreStock = $order->status === 'ready_to_pay';
            $this->restoreReservedStock($order, $shouldRestoreStock);

            $order->update(['status' => 'canceled']);

            logger()->info("سفارش #{$order->id} لغو شد.");
        });
    }

    public function releaseReservation(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'ready_to_pay' || $order->transactions()->whereIn('status', ['pending', 'success'])->exists()) {
                return;
            }

            $this->restoreReservedStock($order, true);
            $order->update(['status' => 'pending']);
        });
    }

    private function restoreReservedStock(Order $order, bool $restore): void
    {
        if (!$restore) {
            return;
        }

        $productsToUpdate = [];
        foreach ($order->items->sortBy('product_variant_id') as $item) {
            $variant = ProductVariant::whereKey($item->product_variant_id)->lockForUpdate()->first();
            if (!$variant) {
                continue;
            }
            $variant->increment('stock', $item->quantity);
            $productsToUpdate[$variant->product_id] = $variant->product;
        }
        foreach ($productsToUpdate as $product) {
            $product->updateTotalStock();
        }
    }

    public function deleteOrder(Order $order): bool
    {
        if (!in_array($order->status, ['pending', 'failed', 'canceled'])) {
            throw new \Exception("سفارش‌هایی که در حال پردازش یا تکمیل‌شده‌اند قابل حذف نیستند.");
        }

        $order->items()->delete();
        $order->transactions()->delete();
        $order->shipment()?->delete();

        return $order->delete();
    }

    public function getUserOrders(int $userId): Collection
    {
        return Order::with('items', 'items.variant', 'items.attributeValues', 'transactions', 'shipment')
            ->where('user_id', $userId)
            ->latest()
            ->get();
    }

    private function gen_tracking_code(): string
    {
        do {
            $part1 = str_pad(mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
            $part2 = str_pad(mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
            $code = date('y') . $part1 . $part2;
        } while (Order::where('tracking_code', $code)->exists());

        return $code;
    }

    public function getCurrentCart(bool $createIfNotExists = false, bool $justSize = false)
    {
        if ($justSize && !auth()->check()) return 0;
        $cart = app(CartService::class)->current($createIfNotExists);
        if ($justSize) return $cart ? $cart->items->count() : 0;
        if (!$cart) abort(404);
        return $cart;
    }
}
