<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CardCheckoutTest extends TestCase
{
    use \Tests\Concerns\BuildsCartSchema;
    protected function setUp(): void
    {
        parent::setUp();
        $this->buildCartSchema();
        Schema::create('properties', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('type'); $t->string('value')->nullable();
        });
        Schema::create('provinces', function (Blueprint $t) { $t->id(); });
        Schema::create('cities', function (Blueprint $t) { $t->id(); $t->integer('province_id'); });
        DB::table('provinces')->insert(['id' => 1]);
        DB::table('cities')->insert(['id' => 1, 'province_id' => 1]);
        $cart = \App\Models\Cart::create(['user_id' => 7, 'active_user_id' => 7, 'total_price' => 200, 'final_price' => 200]);
        $cart->items()->create(['product_id' => 1, 'product_variant_id' => 1, 'quantity' => 2, 'unit_price' => 100, 'total_price' => 200]);
        $user = new User;
        $user->forceFill(['id' => 7, 'is_guest' => false]);
        $this->actingAs($user);
        $this->withoutMiddleware();
    }

    private function checkout(string $method = 'card'): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('cart.finalize'), [
            'fullname' => 'Customer', 'phone' => '09120000000', 'postal_code' => '1234567890',
            'shipping_province_id' => 1, 'shipping_city_id' => 1,
            'shipping_address' => 'Test address', 'shipping_method' => 'Vanguard_Post', 'payment_method' => $method,
        ]);
    }

    public function test_checkout_uses_variant_price_and_shipping_units(): void
    {
        DB::table('products')->update(['price' => 100, 'transportation_unit' => 1]);
        DB::table('product_variants')->update(['price' => 175, 'transportation_unit' => 3]);
        $this->checkout()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('order_items', ['unit_price' => 175, 'total_price' => 350]);
        $this->assertDatabaseHas('shipments', ['shipping_cost' => 60000]);
        $this->assertEquals(60350, Order::findOrFail(1)->final_price);
    }

    public function test_zero_shipping_override_does_not_fall_back_to_product_units(): void
    {
        DB::table('products')->update(['transportation_unit' => 5]);
        DB::table('product_variants')->update(['transportation_unit' => 0]);
        $this->checkout()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('shipments', ['shipping_cost' => 0]);
    }

    public function test_checkout_uses_current_price_after_cart_was_opened(): void
    {
        DB::table('product_variants')->update(['price' => 175]);
        $this->checkout()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('order_items', ['unit_price' => 175, 'total_price' => 350]);
        $this->assertEquals(350, Order::findOrFail(1)->total_price);
    }

    public function test_disabled_product_rejects_checkout_without_reserving_stock(): void
    {
        DB::table('products')->update(['status' => false]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, DB::table('transactions')->count());
        $this->assertDatabaseHas('product_variants', ['stock' => 10]);
        $this->assertDatabaseHas('carts', ['id' => 1, 'status' => 'active']);
    }

    public function test_stock_shortage_redirects_to_cart_with_message(): void
    {
        DB::table('product_variants')->update(['stock' => 1]);
        $this->checkout()->assertRedirect(route('cart.mycart'))->assertSessionHasErrors('cart');
        $this->assertStringContainsString('1 عدد', session('errors')->first('cart'));
        $this->assertSame(0, Order::count());
        $this->assertDatabaseHas('product_variants', ['stock' => 1]);
        $this->assertDatabaseHas('carts', ['id' => 1, 'status' => 'active']);
    }

    public function test_finalization_rechecks_product_after_order_creation(): void
    {
        $service = app(\App\Services\OrderService::class);
        $order = $service->createOrder([['product_variant_id' => 1, 'quantity' => 2]]);
        $order->shipment()->create(['shipping_cost' => 0]);
        DB::table('products')->update(['status' => false]);
        try {
            $service->finalizeOrder($order);
            $this->fail('Disabled product must reject finalization.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
            $this->assertSame('pending', $order->fresh()->status);
            $this->assertDatabaseHas('product_variants', ['stock' => 10]);
        }
    }

    public function test_card_order_and_payment_are_saved_before_redirecting_to_customer_order(): void
    {
        $this->checkout()->assertRedirect(route('account.orders.show', 1))->assertSessionHasNoErrors();
        $order = Order::findOrFail(1);
        $this->assertSame('need_admin_approval', $order->status);
        $this->assertSame('card', $order->payment_method);
        $payment = $order->transactions()->sole();
        $this->assertEquals($order->id, $payment->payable_id);
        $this->assertSame(Order::class, $payment->payable_type);
        $this->assertSame('manual', $payment->gateway);
        $this->assertSame('pending', $payment->status);
        $this->assertEquals($order->final_price, $payment->amount);
        $this->assertSame('checked_out', \App\Models\Cart::findOrFail(1)->status);
        $this->assertSame(8, (int) DB::table('product_variants')->value('stock'));
        $this->checkout()->assertRedirect(route('cart.mycart'))->assertSessionHasErrors('cart');
        $this->assertSame(1, Order::count());
        $this->assertSame(1, DB::table('transactions')->count());
        $this->assertSame(8, (int) DB::table('product_variants')->value('stock'));
    }

    public function test_retry_checks_catalog_after_stock_was_released(): void
    {
        $this->checkout('online');
        $order = Order::findOrFail(1);
        app(\App\Services\OrderService::class)->releaseReservation($order);
        DB::table('product_variants')->update(['price' => 175]);
        $this->mock(\App\Services\Payment\PaymentService::class)->shouldNotReceive('pay');
        $this->get(route('payment.redirect', [$order, config('payment.active_provider')]))
            ->assertRedirect(route('account.orders.show', $order))
            ->assertSessionHas('priceReview_1.final', 350);
        $this->assertEquals(10, DB::table('product_variants')->value('stock'));
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_price_review_rechecks_confirmation_and_keeps_active_attempt_fixed(): void
    {
        DB::table('product_variants')->update(['price' => 150]);
        $this->checkout('online');
        $order = Order::findOrFail(1);
        $link = route('payment.redirect', [$order, config('payment.active_provider')]);
        $service = $this->mock(\App\Services\Payment\PaymentService::class);
        $service->shouldReceive('pay')->once()->andReturnUsing(function ($dto) use ($order) {
            $this->assertEquals(160, $dto->amount);
            $order->transactions()->create(['our_token' => $dto->our_token, 'gateway' => 'zibal', 'amount' => 160, 'status' => 'pending']);
            return 'https://example.test/pay';
        });
        $this->get($link)->assertRedirect(route('account.orders.show', $order))->assertSessionHas('priceReview_1');
        $review = session('priceReview_1');
        $this->assertEquals(100, $review['changes'][0]['old']);
        $this->assertEquals(300, $review['final']);
        $this->view('site.pages.account.price-review', compact('review', 'order'))->assertSee('تأیید و پرداخت');
        $this->assertEquals(10, DB::table('product_variants')->value('stock'));
        DB::table('product_variants')->update(['price' => 80]);
        $this->post($link, ['price_token' => $review['token']])->assertRedirect(route('account.orders.show', 1))->assertSessionHas('priceReview_1');
        $this->assertEquals(160, session('priceReview_1.final'));
        $this->assertDatabaseCount('transactions', 0);
        $this->post($link, ['price_token' => session('priceReview_1.token')])->assertRedirect('https://example.test/pay');
        $this->assertDatabaseHas('order_items', ['unit_price' => 80, 'total_price' => 160]);
        DB::table('product_variants')->update(['price' => 250]);
        $this->get($link)->assertRedirect('https://example.test/pay');
        $this->assertEquals(160, $order->fresh()->final_price);
        $this->assertEquals(8, DB::table('product_variants')->value('stock'));
    }

    public function test_reopening_payment_reuses_attempt_and_old_failure_preserves_stock(): void
    {
        $this->mock(\App\Services\Sms\SmsService::class)->shouldReceive('sendTemplate')->once()->andReturn(true);
        $this->checkout('online');
        $order = Order::findOrFail(1);
        $old = $order->transactions()->create(['our_token' => 'older', 'gateway' => 'zibal', 'amount' => 200, 'status' => 'pending']);
        $service = $this->mock(\App\Services\Payment\PaymentService::class);
        $service->shouldReceive('pay')->once()->andReturnUsing(function ($dto) use ($order) {
            $order->transactions()->create(['our_token' => $dto->our_token, 'gateway' => 'zibal', 'amount' => 200, 'status' => 'pending']);
            return 'https://example.test/pay';
        });
        $link = route('payment.redirect', [$order, config('payment.active_provider')]);
        $this->get($link)->assertRedirect('https://example.test/pay');
        $this->get($link)->assertRedirect('https://example.test/pay');

        $service->shouldReceive('verify')->twice()->andReturnUsing(function ($dto) use ($old) {
            $success = $dto->transaction->id !== $old->id;
            $dto->transaction->update(['status' => $success ? 'success' : 'failed']);
            return $success;
        });
        $this->get(route('payment.callback', 'older'))->assertRedirect();
        $this->assertSame('ready_to_pay', $order->fresh()->status);
        $this->assertDatabaseHas('product_variants', ['id' => 1, 'stock' => 8]);
        $token = $order->transactions()->latest('id')->value('our_token');
        $this->get(route('payment.callback', $token))->assertRedirect();
        $this->get(route('payment.callback', $token))->assertRedirect();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('product_variants', ['id' => 1, 'stock' => 8]);
    }

    public function test_scheduled_inquiry_releases_only_after_bank_confirms_failure(): void
    {
        $this->checkout('online');
        $order = Order::findOrFail(1);
        $attempt = $order->transactions()->create(['gateway' => 'zibal', 'amount' => 200, 'status' => 'pending', 'Authority' => '123']);
        $this->travel(20)->minutes();
        \Illuminate\Support\Facades\Http::fakeSequence()->push(['result' => 100, 'status' => -1])->push(['result' => 100, 'status' => 3]);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame('ready_to_pay', $order->fresh()->status);
        $this->travel(6)->minutes();
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame('failed', $attempt->fresh()->status);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('product_variants', ['stock' => 10]);
    }

    public function test_inquiry_settles_without_callback_and_review_retry_is_idempotent(): void
    {
        $this->checkout('online');
        $order = Order::findOrFail(1);
        $attempt = $order->transactions()->create(['gateway' => 'zibal', 'amount' => 200, 'status' => 'pending', 'Authority' => '123']);
        $order->update(['final_price' => 250]);
        $this->travel(20)->minutes();
        \Illuminate\Support\Facades\Http::fakeSequence()->push(['result' => 100, 'status' => 2, 'amount' => 2000])->push(['result' => 100]);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame('success', $attempt->fresh()->status);
        $this->assertSame('open', $attempt->fresh()->review_state);
        $order->update(['final_price' => 200]);
        $attempt->forceFill(['review_state' => 'retry'])->save();
        $this->mock(\App\Services\Sms\SmsService::class)->shouldReceive('sendTemplate')->once()->andReturn(true);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('resolved', $attempt->fresh()->review_state);
        $this->assertDatabaseHas('product_variants', ['stock' => 8]);
    }

    public function test_receipt_keeps_catalog_details_after_product_changes(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->string('name')->nullable());
        DB::table('products')->update(['name' => 'Original']);
        DB::table('media_files')->insert(['fileable_type' => \App\Models\Product::class, 'fileable_id' => 1,
            'group' => 'main_image', 'path' => 'uploads/original.jpg']);
        Schema::table('attribute_values', fn (Blueprint $t) => $t->string('value'));
        Schema::table('attributes', fn (Blueprint $t) => $t->string('title'));
        DB::table('attributes')->insert(['id' => 1, 'title' => 'Size']);
        DB::table('attribute_values')->insert(['id' => 1, 'attribute_id' => 1, 'value' => 'XL']);
        DB::table('product_variant_attributes')->insert(['product_variant_id' => 1, 'attribute_value_id' => 1, 'attribute_id' => 1]);
        $this->checkout();
        DB::table('attribute_values')->update(['value' => 'M']);
        DB::table('products')->update(['name' => 'Changed']);
        DB::table('media_files')->update(['path' => 'uploads/new.jpg']);
        $details = Order::findOrFail(1)->items()->sole()->receiptDetails();
        $this->assertSame([['label' => 'Size', 'value' => 'XL']], $details['attributes']);
        $this->assertSame('Original', $details['name']);
        $this->assertSame('uploads/original.jpg', $details['image_path']);
    }

    public function test_cod_redirects_to_the_persisted_order(): void
    {
        $this->checkout('cod')->assertRedirect(route('account.orders.show', 1));
        $this->assertDatabaseHas('orders', ['id' => 1, 'payment_method' => 'cod']);
        $this->assertDatabaseHas('product_variants', ['id' => 1, 'stock' => 8]);
    }

    public function test_payment_failure_rolls_back_order_finalization(): void
    {
        Schema::drop('transactions');
        $this->checkout()->assertRedirect(route('cart.mycart'))->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->assertSame('active', \App\Models\Cart::findOrFail(1)->status);
        $this->assertSame(10, (int) DB::table('product_variants')->value('stock'));
        $this->assertSame(0, DB::table('shipments')->count());
    }
}
