<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\User;
use App\Services\GuestSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsCartSchema;
use Tests\TestCase;

class GuestSessionTest extends TestCase
{
    use BuildsCartSchema;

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
    }

    public function test_browsing_without_cookie_creates_no_user_and_no_cookie(): void
    {
        $this->get(route('cart.itemCount'))->assertOk()->assertJsonPath('count', 0)
            ->assertCookieMissing(GuestSession::COOKIE);

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_unknown_cookie_does_not_create_a_user(): void
    {
        $this->withCookie(GuestSession::COOKIE, 'not-a-real-guest')
            ->get(route('cart.itemCount'))->assertOk();

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_first_add_to_cart_creates_one_guest_that_is_reused_by_cookie(): void
    {
        $response = $this->postJson(route('cart.addToCartAjax'), ['product_id' => 1])
            ->assertOk()->assertJsonPath('success', true)
            ->assertCookie(GuestSession::COOKIE);

        $guest = User::where('is_guest', true)->sole();
        $response->assertCookie(GuestSession::COOKIE, $guest->guest_token);
        $this->assertSame(1, Cart::where('active_user_id', $guest->id)->count());

        // A new session (e.g. after it expired) finds the same guest through the cookie.
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCookie(GuestSession::COOKIE, $guest->guest_token)
            ->get(route('cart.itemCount'))->assertOk()->assertJsonPath('count', 1);

        $this->assertAuthenticatedAs($guest);
        $this->assertSame(1, User::where('is_guest', true)->count());
    }

    public function test_activity_is_recorded_at_most_every_five_minutes(): void
    {
        $user = User::findOrFail(7);
        $user->forceFill(['last_activity' => now()->subMinute(), 'last_ip' => 'old'])->save();
        app(GuestSession::class)->touch($user->fresh());
        $this->assertSame('old', $user->fresh()->last_ip);

        $user->forceFill(['last_activity' => now()->subMinutes(10)])->save();
        app(GuestSession::class)->touch($user->fresh());
        $this->assertNotSame('old', $user->fresh()->last_ip);
    }
}
