<?php

namespace App\Http\Middleware;

use App\Models\Cart;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LockCart
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') || ! auth()->check()) {
            return $next($request);
        }

        return DB::transaction(function () use ($request, $next) {
            User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            Cart::where('active_user_id', auth()->id())->lockForUpdate()->first();
            // Route models may have been bound before waiting for this lock.
            if ($item = $request->route('item')) {
                $item->refresh();
            }

            return $next($request);
        });
    }
}
