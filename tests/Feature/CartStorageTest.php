<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsCartSchema;
use Tests\TestCase;

class CartStorageTest extends TestCase
{
    use BuildsCartSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildCartSchema();
        $this->actingAs(User::findOrFail(7));
        $this->withoutMiddleware(\App\Http\Middleware\IdentifyAnonymousClient::class);
    }

    public function test_catalog_price_changes_refresh_cart_and_quantity_updates(): void
    {
        $this->legacyOrder(1, ['status' => 'paid']);
        $cart = app(CartService::class)->current(true);
        $item = $cart->items()->create(['product_id' => 1, 'product_variant_id' => 1, 'quantity' => 2, 'unit_price' => 100, 'total_price' => 200]);
        DB::table('product_variants')->update(['price' => 150]);
        $fresh = app(CartService::class)->current();
        $this->assertEquals(300, $fresh->final_price);
        $this->assertEquals(150, $item->fresh()->unit_price);
        DB::table('product_variants')->update(['price' => 175]);
        $this->postJson(route('cart.updateQuantity', $item), ['quantity' => 3])
            ->assertOk()->assertJsonPath('total_price', 525);
        $this->assertEquals(100, DB::table('order_items')->value('unit_price'));
    }

    public function test_disabled_product_cannot_be_added_or_increased(): void
    {
        $cart = app(CartService::class)->current(true);
        $item = $cart->items()->create(['product_id' => 1, 'product_variant_id' => 1, 'quantity' => 2, 'unit_price' => 100, 'total_price' => 200]);
        DB::table('products')->update(['status' => false]);
        $this->postJson(route('cart.addToCartAjax'), ['product_id' => 1])->assertStatus(422);
        $this->postJson(route('cart.updateQuantity', $item), ['quantity' => 3])->assertStatus(422);
        $this->assertEquals(2, $item->fresh()->quantity);
    }

    public function test_current_cart_is_unique_and_does_not_create_or_expire_orders(): void
    {
        $this->legacyOrder(1, ['payment_method' => 'card']);
        $cart = app(OrderService::class)->getCurrentCart(true);
        $this->assertInstanceOf(Cart::class, $cart);
        $this->assertSame($cart->id, app(OrderService::class)->getCurrentCart(true)->id);
        $this->assertSame(1, DB::table('orders')->count());
        $this->assertSame('pending', DB::table('orders')->value('status'));
        $this->assertSame(1, Cart::count());
    }

    public function test_cart_item_routes_preserve_ownership_and_do_not_edit_order_items(): void
    {
        $this->legacyOrder(1);
        $cart = app(CartService::class)->current(true);
        $item = $cart->items()->create(['product_id' => 1, 'product_variant_id' => 1, 'quantity' => 2, 'unit_price' => 100, 'total_price' => 200]);
        $this->postJson(route('cart.updateQuantity', $item), ['quantity' => 3])->assertOk()->assertJsonPath('total_price', 300);
        $this->assertSame(2, (int) DB::table('order_items')->value('quantity'));
        DB::table('users')->insert(['id' => 8]);
        $this->actingAs(User::findOrFail(8));
        $this->deleteJson(route('cart.deleteFromCart', $item))->assertForbidden();
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(3, (int) $item->fresh()->quantity);
    }

    public function test_login_merges_carts_without_touching_historical_orders(): void
    {
        DB::table('users')->insert(['id' => 8, 'is_guest' => true]);
        $this->legacyOrder(1, ['user_id' => 8, 'status' => 'paid']);
        foreach ([7, 8] as $userId) {
            $cart = Cart::create(['user_id' => $userId, 'active_user_id' => $userId]);
            $cart->items()->create(['product_id' => 1, 'product_variant_id' => 1, 'quantity' => 2, 'unit_price' => 100, 'total_price' => 200]);
        }
        DB::transaction(fn () => app(CartService::class)->merge(User::findOrFail(8), User::findOrFail(7)));
        $cart = Cart::where('active_user_id', 7)->sole();
        $this->assertSame(4, (int) $cart->items()->sole()->quantity);
        $this->assertEquals(400, $cart->final_price);
        $this->assertSame(0, Cart::where('active_user_id', 8)->count());
        $this->assertSame('paid', DB::table('orders')->value('status'));
        $this->assertSame(8, (int) DB::table('orders')->value('user_id'));
    }
}
