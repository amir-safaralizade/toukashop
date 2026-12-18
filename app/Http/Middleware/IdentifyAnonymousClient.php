<?php

namespace App\Http\Middleware;

use App\Services\GuestSession;
use Closure;
use Illuminate\Http\Request;

class IdentifyAnonymousClient
{
    public function __construct(private GuestSession $guests)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        // Only resume a guest this browser already has; new guests are created on first add-to-cart.
        $this->guests->resume($request);

        if (auth()->check()) {
            $this->guests->touch(auth()->user());
        }

        return $next($request);
    }
}
