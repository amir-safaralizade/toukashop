<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Payment\PaymentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckoutAuthenticationTest extends TestCase
{
    use \Tests\Concerns\BuildsCartSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildCartSchema();
        Schema::table('users', function (Blueprint $t) {
            foreach (['name', 'email', 'phone', 'password', 'guest_token', 'remember_token', 'last_ip', 'last_agent', 'last_activity'] as $column) {
                $t->string($column)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('verification_codes', function (Blueprint $t) {
            $t->id();
            $t->string('phone');
            $t->string('code');
            $t->string('channel');
            $t->boolean('verified')->default(false);
            $t->integer('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });
    }

    public function test_cart_modal_login_promotes_guest_and_persists_authenticated_session(): void
    {
        $guest = User::create(['is_guest' => true, 'guest_token' => 'guest-checkout']);
        $cart = \App\Models\Cart::create(['user_id' => $guest->id, 'active_user_id' => $guest->id]);
        $code = VerificationCode::generate('09121234567');
        $this->actingAs($guest)->post(route('auth.login'), [
            'phone' => $code->phone, 'code' => $code->code, 'redirect' => 'cart',
        ])->assertRedirect(route('cart.mycart'))->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($guest->fresh());
        $this->assertFalse($guest->fresh()->is_guest);
        $this->assertNull($guest->fresh()->guest_token);
        $this->assertEquals($guest->id, $cart->fresh()->user_id);
        $this->assertTrue($code->fresh()->verified);
        $this->assertEquals($guest->id, session(Auth::guard()->getName()));
        Auth::forgetGuards();
        $this->get(route('cart.itemCount'))->assertOk();
        $this->assertAuthenticatedAs($guest->fresh());
    }

    public function test_callback_without_session_verifies_payment_without_replacing_customer_cookie(): void
    {
        $this->legacyOrder(1, ['payment_method' => 'online']);
        $attempt = Order::findOrFail(1)->transactions()->create([
            'gateway' => 'zibal', 'our_token' => 'bank-return', 'status' => 'pending', 'amount' => 200,
        ]);
        $this->mock(PaymentService::class)->shouldReceive('verify')->once()->andReturn(false);
        $response = $this->post(route('payment.callback', 'bank-return'), ['success' => 0]);
        $response->assertRedirect();
        $this->assertStringContainsString('/cart/factor-status/', $response->headers->get('Location'));
        $response->assertCookieMissing(config('session.cookie'));
        $response->assertCookieMissing('anon_client_id');
        $this->assertSame(1, User::count());
        $this->assertSame('pending', $attempt->fresh()->status);
    }

    public function test_receipt_requires_login_and_preserves_destination(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\IdentifyAnonymousClient::class);
        $this->legacyOrder(1, ['payment_method' => 'online']);
        $attempt = Order::findOrFail(1)->transactions()->create(['status' => 'success']);
        $url = route('cart.factor-status', encrypt($attempt->id));
        $this->get($url)->assertRedirect(route('auth.login-view'))->assertSessionHas('url.intended', $url);
        $code = VerificationCode::generate('09121234567');
        User::findOrFail(7)->update(['phone' => $code->phone]);
        $this->post(route('auth.login'), ['phone' => $code->phone, 'code' => $code->code])
            ->assertRedirect($url)->assertSessionHasNoErrors();
    }

    public function test_another_customer_cannot_view_receipt(): void
    {
        $this->legacyOrder(1);
        $attempt = Order::findOrFail(1)->transactions()->create(['status' => 'success']);
        $other = User::create(['is_guest' => false]);
        $this->actingAs($other)->get(route('cart.factor-status', encrypt($attempt->id)))->assertNotFound();
    }
}
