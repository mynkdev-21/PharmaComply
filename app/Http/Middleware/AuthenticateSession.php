<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as LaravelAuthenticateSession;

class AuthenticateSession extends LaravelAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        // Legacy logins lack a baseline. Never bind a stale cookie to a newer password.
        if ($request->hasSession() && $request->session()->has($this->auth->guard()->getName())
            && ! $request->session()->has('password_hash_'.$this->auth->getDefaultDriver())) {
            $this->logout($request);
        }

        return parent::handle($request, $next);
    }
}
