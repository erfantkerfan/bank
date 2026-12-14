<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Session\Middleware\AuthenticateSession as Middleware;

class AuthenticateSession extends Middleware
{
    public function handle($request, Closure $next)
    {
        if ($request->routeIs('verify')) {
            try {
                $this->checkSession($request, static fn () => null);
            } catch (AuthenticationException) {
                // The stale session was cleared. The bank callback can proceed as a guest.
            }

            return $next($request);
        }

        return $this->checkSession($request, $next);
    }

    private function checkSession($request, Closure $next)
    {
        // Older signed-in sessions have no password hash to validate.
        if ($request->hasSession()
            && $request->session()->has($this->guard()->getName())
            && $request->session()->missing('password_hash_'.$this->auth->getDefaultDriver())
            && ! $this->guard()->viaRemember()) {
            $this->logout($request);
        }

        return parent::handle($request, $next);
    }

    protected function redirectTo($request)
    {
        return route('login');
    }
}
