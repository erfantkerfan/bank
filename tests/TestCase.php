<?php

namespace Tests;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    public function actingAs(Authenticatable $user, $guard = null)
    {
        $guard ??= $this->app['auth']->getDefaultDriver();
        $auth = $this->app['auth']->guard($guard);
        if ($auth instanceof SessionGuard) {
            // actingAs() skips login(), which normally records this value.
            $this->withSession(['password_hash_'.$guard => $auth->hashPasswordForCookie($user->getAuthPassword())]);
        }

        return parent::actingAs($user, $guard);
    }
}
