<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function current(bool $create = false): ?Cart
    {
        abort_unless(auth()->check(), 403);

        return DB::transaction(function () use ($create) {
            User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $cart = Cart::where('active_user_id', auth()->id())->first();
            if (! $cart && $create) {
                $cart = Cart::create(['user_id' => auth()->id(), 'active_user_id' => auth()->id()]);
            }
            if ($cart) {
                app(CartCleanupService::class)->clean($cart);
                $this->refreshPrices($cart);
                $cart->refresh()->load('items.product', 'items.variant', 'items.attributeValues');
            }

            return $cart;
        });
    }

    public function refreshPrices(Cart $cart): void
    {
        DB::transaction(function () use ($cart) {
            $locked = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'active') {
                return;
            }
            foreach ($locked->items()->with('variant', 'product')->get() as $item) {
                if (! $item->variant || ! $item->product) {
                    continue;
                }
                $price = $item->variant->price ?? $item->product->price;
                $item->update(['unit_price' => $price, 'total_price' => $price * $item->quantity]);
            }
            $total = $locked->items()->sum('total_price');
            $discount = min(max(0, $locked->discount_amount), $total);
            $locked->update(['total_price' => $total, 'discount_amount' => $discount, 'final_price' => $total - $discount]);
            $cart->refresh();
        });
    }

    public function toOrder(Cart $cart): Order
    {
        // The caller holds the cart lock until shipment, stock reservation and payment persist.
        abort_unless($cart->status === 'active' && $cart->user_id === auth()->id(), 403);
        $order = app(OrderService::class)->createOrder($cart->items->map(fn ($item) => [
            'product_variant_id' => $item->product_variant_id, 'quantity' => $item->quantity,
        ])->all());
        if ($cart->coupon_id) {
            try {
                $coupon = \App\Models\Coupon::find($cart->coupon_id)
                    ?? throw new \Exception('کد تخفیف دیگر معتبر نیست.');
                app(CouponService::class)->applyToOrder($order, $coupon->code);
            } catch (\Exception $exception) {
                // The finalize controller removes the coupon from the cart so the customer can retry.
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'coupon' => 'کد تخفیف اعمال‌شده روی سبد دیگر قابل استفاده نیست و از سبد حذف شد: ' . $exception->getMessage(),
                ]);
            }
        }
        $cart->update(['status' => 'checked_out', 'active_user_id' => null, 'checked_out_order_id' => $order->id]);

        return $order;
    }

    public function merge(User $guest, User $user): void
    {
        User::whereIn('id', [$guest->id, $user->id])->orderBy('id')->lockForUpdate()->get();
        $source = Cart::where('active_user_id', $guest->id)->lockForUpdate()->first();
        if (! $source) {
            return;
        }
        $target = Cart::where('active_user_id', $user->id)->lockForUpdate()->first();
        if (! $target) {
            $source->update(['user_id' => $user->id, 'active_user_id' => $user->id]);

            return;
        }
        foreach ($source->items as $item) {
            $existing = $target->items()->where('product_variant_id', $item->product_variant_id)->first();
            if (! $existing) {
                $item->update(['cart_id' => $target->id]);

                continue;
            }
            $quantity = $existing->quantity + $item->quantity;
            $existing->update(['quantity' => $quantity, 'total_price' => $quantity * $existing->unit_price]);
            $item->delete();
        }
        $total = $target->items()->sum('total_price');
        $target->update(['total_price' => $total, 'final_price' => max(0, $total - $target->discount_amount)]);
        $source->update(['status' => 'archived', 'active_user_id' => null, 'total_price' => 0, 'discount_amount' => 0, 'final_price' => 0, 'coupon_id' => null]);
    }
}
