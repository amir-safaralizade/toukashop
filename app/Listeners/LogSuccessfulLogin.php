<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class LogSuccessfulLogin
{
    public function handle(Login $event)
    {

        $event->user->update([
            'last_login' => now(),
            'last_login_ip' => get_client_ip(),
            'last_login_agent' => get_user_agent(),
        ]);
    }
}
