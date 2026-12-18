<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\CartItem;
use App\Models\Cart;
use App\Services\CartService;
use App\Services\GuestSession;
use App\Models\Product;
use App\Models\Province;
use App\Models\Transaction;
use App\Services\OrderService;
use App\Services\CouponService;
use Illuminate\Http\Request;
use App\Models\AttributeValue;
use App\Models\Page;
use App\Models\ProductVariant;
use App\Models\Shipment;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    private function calculateShippingCost(Order|Cart $order): int
    {
        $baseCost = (int) site_setting('shipping-cost', 0);
        $unitCost = (int) site_setting('shipping-unit-cost', 10000);
        $order->loadMissing('items.product', 'items.variant');
        $units = $order->items->sum(fn ($item) => ($item->variant?->effective_transportation_unit ?? $item->product?->transportation_unit ?? 0) * $item->quantity);

        return (int) ($baseCost + $units * $unitCost);
    }

    public function mycart(Request $request)
    {
        $page = Page::where('name', 'mycart')->firstOrfail();
        recordVisit($page);
        $is_online_pay_active = true;
        // Viewing the cart never creates a user or a cart row; visitors without one see an empty cart.
        $order = auth()->check() ? app(CartService::class)->current() : null;
        if (! $order) {
            $order = new Cart(['total_price' => 0, 'discount_amount' => 0, 'final_price' => 0]);
            $order->setRelation('items', collect());
        }
        $order->loadMissing([
            'items.product',
            'items.attributeValues.attribute'
        ]);

        $post_cost = $this->calculateShippingCost($order);

        $provinces = Province::all();
        return view('site.pages.cart', compact('order', 'provinces', 'is_online_pay_active' , 'post_cost'));
    }


    public function addToCartAjax(Request $request)
    {
        try {
            Log::info('=== addToCartAjax START ===', $request->all());

            // ========== VALIDATION ==========
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => 'nullable|integer|min:1',
                'color' => 'nullable|exists:attribute_values,id',
                'size' => 'nullable|exists:attribute_values,id',
                'attributes' => 'nullable|array',
                'attributes.*' => 'nullable|integer|exists:attribute_values,id',
            ]);

            $product = Product::where('status', true)->find($request->product_id);
            if (! $product) {
                return response()->json(['success' => false, 'message' => 'این محصول در حال حاضر قابل خرید نیست.', 'type' => 'product_unavailable'], 422);
            }
            $quantity = $request->input('quantity', 1);

            // ========== COLLECT ATTRIBUTES ==========
            $attributes = [];

            // Color
            if ($request->filled('color')) {
                $colorAttr = AttributeValue::find($request->color);
                if ($colorAttr) $attributes[$colorAttr->attribute_id] = $request->color;
            }

            // Size
            if ($request->filled('size')) {
                $sizeAttr = AttributeValue::find($request->size);
                if ($sizeAttr) $attributes[$sizeAttr->attribute_id] = $request->size;
            }

            // Other attributes
            if ($request->filled('attributes')) {
                foreach ($request->input('attributes', []) as $attributeValueId) {
                    if (!empty($attributeValueId)) {
                        $attrValue = AttributeValue::find($attributeValueId);
                        if ($attrValue) $attributes[$attrValue->attribute_id] = $attributeValueId;
                    }
                }
            }

            // ========== FIND VARIANT ==========
            $variant = null;

            if (!empty($attributes)) {
                $variantQuery = ProductVariant::where('product_id', $product->id)
                    ->where('is_active', true)
                    ->has('attributeValues', '=', count($attributes));

                foreach ($attributes as $attrId => $attrValueId) {
                    $variantQuery->whereHas('attributeValues', function ($query) use ($attrId, $attrValueId) {
                        $query->where('attribute_values.id', $attrValueId)
                            ->where('product_variant_attributes.attribute_id', $attrId);
                    });
                }

                $variant = $variantQuery->first();

                if (!$variant) {
                    return response()->json([
                        'success' => false,
                        'message' => 'ترکیب انتخاب شده موجود نمی‌باشد.',
                        'type' => 'combination_unavailable'
                    ], 422);
                }
            } else {
                // Default variant (no attributes required)
                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('is_active', true)
                    ->whereDoesntHave('attributeValues')
                    ->first();

                if (!$variant && !$product->attributeValues()->exists() && !$product->variants()->exists()) {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'stock' => $product->stock,
                        'price' => $product->price,
                    ]);
                }

                if (!$variant) {
                    return response()->json([
                        'success' => false,
                        'message' => 'محصول موجود نمی‌باشد.',
                        'type' => 'no_default_variant'
                    ], 422);
                }
            }

            // The first real add-to-cart is where a visitor becomes a guest user.
            app(GuestSession::class)->ensure();
            $order = $this->orderService->getCurrentCart(true);

            // ========== STOCK VALIDATION ==========
            $totalQuantity = $quantity;
            $existingItem = $order->items()->where('product_variant_id', $variant->id)->first();
            if ($existingItem) $totalQuantity += $existingItem->quantity;

            if ($variant->stock < $totalQuantity) {
                return response()->json([
                    'success' => false,
                    'type' => $existingItem ? 'insufficient_stock_with_cart' : 'insufficient_stock',
                    'message' => $existingItem
                        ? "موجودی کافی نیست (در سبد: {$existingItem->quantity})"
                        : 'موجودی کافی نیست',
                    'available_stock' => $variant->stock,
                    'current_in_cart' => $existingItem->quantity ?? 0
                ], 422);
            }

            // ========== SAVE TO CART ==========
            if ($existingItem) {
                $existingItem->quantity = $totalQuantity;
                $existingItem->unit_price = $variant->price ?? $product->price;
                $existingItem->total_price = $totalQuantity * $existingItem->unit_price;
                $existingItem->save();
            } else {
                $item = $order->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'unit_price' => $variant->price ?? $product->price,
                    'total_price' => ($variant->price ?? $product->price) * $quantity,
                ]);

                // Attach attributes
                foreach ($variant->attributeValues as $attrValue) {
                    $item->attributeValues()->attach($attrValue->id, [
                        'attribute_id' => $attrValue->pivot->attribute_id,
                    ]);
                }
            }

            $this->recalculateOrderTotals($order);

            return response()->json([
                'success' => true,
                'message' => 'محصول با موفقیت به سبد خرید افزوده شد.',
                'cart_count' => $order->items()->sum('quantity'),
                'total_price' => $order->total_price,
                'final_price' => $order->final_price
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'داده‌های ارسالی نامعتبر است.',
                'type' => 'validation_error'
            ], 422);
        } catch (\Exception $e) {
            Log::error('addToCartAjax ERROR:', ['error' => $e->getMessage(), 'request' => $request->all()]);
            return response()->json([
                'success' => false,
                'message' => 'خطای سرور.',
                'type' => 'server_error'
            ], 500);
        }
    }

    private function convertPersianToEnglishNumbers(?string $input): string
    {
        $localizedNumbers = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $englishNumbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($localizedNumbers, $englishNumbers, (string) $input);
    }

    public function finalize(Request $request)
    {
        if (!auth()->check() || auth()->user()->is_guest) {
            return redirect()->route('auth.login-view', ['redirect' => 'cart'])
                ->withErrors(['auth' => 'برای نهایی کردن سفارش ابتدا شماره همراه خود را تأیید کنید.']);
        }

        $postalCode = $this->convertPersianToEnglishNumbers($request->postal_code);
        $request->merge(['postal_code' => $postalCode]);

        $request->validate([
            'fullname' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'postal_code' => ['required', 'regex:/^[1-9][0-9]{3}[1-9][1-9][0-9]{4}$/'],
            'shipping_province_id' => ['required', 'exists:provinces,id'],
            'shipping_city_id' => [
                'required',
                Rule::exists('cities', 'id')->where(
                    fn ($query) => $query->where('province_id', $request->shipping_province_id)
                ),
            ],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'shipping_method' => ['required', 'in:Vanguard_Post'],
            'payment_method' => ['required', 'in:online,card,cod'],
            'displayed_prices' => ['sometimes', 'array'],
            'displayed_prices.*' => ['integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'postal_code.regex' => 'لطفا جهت ارسال صحیح و مطمئن مرسوله خود کد پستی صحبح وارد کنید.',
        ]);

        try {
            $order = $this->placeOrder($request, $postalCode);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if (array_key_exists('coupon', $exception->errors())) {
                $this->removeCouponFromCart();
            }

            return redirect()->route('cart.mycart')->withInput()->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('cart.mycart')->withInput()->withErrors([
                'cart' => 'ثبت سفارش با خطا مواجه شد و هیچ مبلغی از شما کسر نشد. لطفاً سبد خرید را بررسی و دوباره تلاش کنید.',
            ]);
        }

        if ($request->payment_method === 'online') {
            return redirect()->route('payment.redirect', ['order_id' => $order->id, 'provider' => config('payment.active_provider')]);
        }

        if ($request->payment_method === 'card') {
            return redirect()->route('account.orders.show', $order)
                ->with('success', 'سفارش شما ثبت شد و در انتظار تأیید پرداخت کارت‌به‌کارت توسط مدیر است.');
        }

        return redirect()->route('account.orders.show', $order)
            ->with('success', 'سفارش پرداخت در محل ثبت شد.');
    }

    private function removeCouponFromCart(): void
    {
        $cart = Cart::where('active_user_id', auth()->id())->where('status', 'active')->first();
        if (! $cart) {
            return;
        }
        $cart->update(['coupon_id' => null, 'discount_amount' => 0]);
        app(CartService::class)->refreshPrices($cart);
    }

    private function placeOrder(Request $request, string $postalCode): Order
    {
        return DB::transaction(function () use ($request, $postalCode) {
            $cart = Cart::where('active_user_id', auth()->id())->lockForUpdate()->first();
            if (! $cart) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cart' => 'سبد خرید شما خالی است!',
                ]);
            }
            $order = app(CartService::class)->toOrder($cart);
            if ($request->payment_method === 'online') {
                // Display reference only. The gateway amount always comes from the catalog.
                $prices = $cart->items->pluck('unit_price', 'product_variant_id')->all();
                $displayed = array_replace($prices, array_intersect_key($request->input('displayed_prices', []), $prices));
                $changed = $order->items->filter(fn ($item) =>
                    (int) $displayed[$item->product_variant_id] !== (int) $item->unit_price
                )->pluck('product_variant_id')->all();
                if ($changed) {
                    session()->put("checkoutPrices.{$order->id}", array_intersect_key($displayed, array_flip($changed)));
                }
            }

            $order->load('items.product');
            if ($order->items->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cart' => 'سبد خرید شما خالی است!',
                ]);
            }

            $shippingCost = $this->calculateShippingCost($order);

            Shipment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'status' => 'processing',
                    'shipping_provider' => 'پست پیشتاز',
                    'tracking_number' => null,
                    'postal_code' => $postalCode,
                    'shipping_province_id' => $request->shipping_province_id,
                    'shipping_city_id' => $request->shipping_city_id,
                    'shipping_address' => $request->shipping_address,
                    'shipping_cost' => $shippingCost,
                ]
            );

            $order->update([
                'fullname' => $request->fullname,
                'phone' => $request->phone,
                'notes' => $request->notes,
                'payment_method' => $request->payment_method,
                'final_price' => $order->total_price - $order->discount_amount + $shippingCost,
            ]);

            $this->orderService->finalizeOrder($order->fresh('shipment', 'items.variant'));

            if ($request->payment_method === 'card') {
                // Keep the order and its manual payment in the same transaction.
                $order->transactions()->create([
                    'gateway' => 'manual',
                    'amount' => $order->final_price,
                    'status' => 'pending',
                    'our_token' => gen_transaction_id(),
                    'request_ip' => get_client_ip(),
                ]);
                $order->update(['status' => 'need_admin_approval']);
            }

            return $order->fresh();
        });
    }

    public function couponApply(Request $request, CouponService $couponService)
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:100']]);
        $order = $this->orderService->getCurrentCart();

        try {
            $couponService->applyToOrder($order, $validated['code']);
            $shippingCost = $this->calculateShippingCost($order);

            return response()->json([
                'success' => true,
                'message' => 'کد تخفیف اعمال شد.',
                'discount_amount' => $order->discount_amount,
                'final_amount' => $order->final_price + $shippingCost,
            ]);
        } catch (\Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function updateQuantity(Request $request, CartItem $item)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = $item->order;

        if (!$order || $order->status !== 'active') {
            abort(403, 'سبد قابل ویرایش نیست.');
        }

        if (!auth()->check() || $order->user_id !== auth()->id()) {
            abort(403, 'دسترسی غیرمجاز.');
        }

        $variant = $item->variant;
        if (! $variant || ! $variant->is_active || ! $variant->product?->status) {
            return response()->json(['success' => false, 'message' => 'این محصول در حال حاضر قابل خرید نیست.'], 422);
        }
        if (!$variant || $variant->stock < $validated['quantity']) {
            return response()->json([
                'success' => false,
                'message' => 'موجودی کافی نیست.',
                'available_stock' => $variant?->stock ?? 0,
            ], 422);
        }

        $item->quantity = $validated['quantity'];
        $item->unit_price = $variant->price ?? $variant->product->price;
        $item->total_price = $item->quantity * $item->unit_price;
        $item->save();

        $this->recalculateOrderTotals($order);

        return response()->json([
            'success' => true,
            'quantity' => $item->quantity,
            'item_total' => $item->total_price,
            'total_price' => $order->total_price,
            'final_price' => $order->final_price,
        ]);
    }

    private function recalculateOrderTotals(Cart $order): void
    {
        app(CartService::class)->refreshPrices($order);
    }

    public function deleteFromCart(Request $request, CartItem $item)
    {
        $order = $item->order;

        if (!$order || $order->status !== 'active') {
            return $request->ajax()
                ? response()->json(['error' => 'سبد قابل ویرایش نیست.'], 403)
                : abort(403, 'سبد قابل ویرایش نیست.');
        }

        abort_unless(auth()->check() && $order->user_id === auth()->id(), 403);
        $item->delete();
        $this->recalculateOrderTotals($order);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'total_price' => $order->total_price,
                'final_price' => $order->final_price,
                'item_count' => $order->items()->count(),
            ]);
        }

        return redirect()->route('cart.mycart')->with('success', 'محصول از سبد حذف شد.');
    }

    public function clear(Request $request)
    {
        $order = $this->orderService->getCurrentCart();

        if (!in_array($order->status, ['active'])) {
            return $request->ajax()
                ? response()->json(['error' => 'سبد قابل ویرایش نیست.'], 403)
                : abort(403, 'سبد قابل ویرایش نیست.');
        }

        $order->items()->get()->each->delete();
        $order->total_price = 0;
        $order->discount_amount = 0;
        $order->coupon_id = null;
        $order->final_price = 0;
        $order->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'سبد خرید خالی شد.',
            ]);
        }

        return redirect()->route('cart.mycart')->with('success', 'سبد خرید خالی شد.');
    }

    public function getItemCount()
    {
        $order = Cart::where('active_user_id', auth()->id())
            ->first();

        $itemCount = $order
            ? $order->items()->sum('quantity')
            : 0;

        return response()->json(['count' => $itemCount]);
    }

    public function FactorStatus($transaction)
    {
        try {
            $transaction =  Transaction::findOrfail(decrypt($transaction));
        } catch (Exception $e) {
            return abort(404);
        }
        $order = $transaction->payable;
        abort_unless($order instanceof Order && auth()->check() && $order->user_id === auth()->id(), 404);
        $order->loadMissing(['items.product.mediaFiles', 'items.attributeValues.attribute', 'shipment']);
        return view('site.pages.factor-status', compact('transaction'));
    }
}
