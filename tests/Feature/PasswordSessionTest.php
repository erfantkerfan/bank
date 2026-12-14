<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Testing\TestResponse;
use Shetabit\Multipay\Receipt;
use Shetabit\Payment\Facade\Payment as Gateway;
use Tests\TestCase;

class PasswordSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
    }

    public function test_changing_password_preserves_this_browser_and_revokes_its_old_cookie_and_the_other_browser(): void
    {
        $member = $this->user('member', 1);
        $laptop = $this->login($member, remember: true);
        $phone = $this->login($member, remember: true);
        $remember = Auth::getRecallerName();
        $this->visit('GET', '/setpassword', [$remember => $laptop[$remember]])->assertOk();

        $change = $this->visit('POST', '/setpassword', $laptop, [
            'oldpassword' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();
        $current = $this->cookies($change);
        $this->visit('GET', '/setpassword', $current)->assertOk();
        $this->visit('GET', '/setpassword', $phone)->assertRedirect(route('login'));
        $this->assertSignedOut($laptop);
        $this->assertSignedOut([$remember => $phone[$remember]]);
        $this->login($member, password: 'new-password');
    }

    public function test_resetting_a_members_password_revokes_their_sessions_and_preserves_the_admin_session(): void
    {
        $member = $this->user('member', 1);
        $admin = $this->user('admin', 2, admin: true);
        $laptop = $this->login($member);
        $phone = $this->login($member, remember: true);
        $adminCookies = $this->login($admin);
        $url = route('user_edit', $member);
        $form = $member->only(['username', 'f_name', 'l_name', 'acc_id', 'phone_number', 'is_admin', 'is_super_admin']);
        $form['active'] = 1;

        $this->visit('POST', $url, $adminCookies, $form + ['password' => ''])
            ->assertRedirect(route('user', $member))->assertSessionHasNoErrors();
        $this->visit('GET', '/setpassword', $laptop)->assertOk();
        $this->visit('POST', $url, $adminCookies, $form + [
            'password' => 'reset-password', 'password_confirmation' => 'reset-password',
        ])->assertRedirect(route('user', $member))->assertSessionHasNoErrors();

        $this->visit('GET', '/setpassword', $laptop)->assertRedirect(route('login'));
        $this->assertSignedOut($phone);
        $remember = Auth::getRecallerName();
        $this->assertSignedOut([$remember => $phone[$remember]]);
        $this->visit('GET', $url, $adminCookies)->assertOk();
        $this->login($member, password: 'reset-password');
    }

    public function test_a_super_admin_can_change_their_own_password_in_the_admin_form(): void
    {
        $admin = $this->user('admin', 1, admin: true);
        $current = $this->login($admin);
        $other = $this->login($admin);
        $url = route('user_edit', $admin);
        $form = $admin->only(['username', 'f_name', 'l_name', 'acc_id', 'phone_number', 'is_admin', 'is_super_admin']);

        $changed = $this->visit('POST', $url, $current, $form + [
            'active' => 1, 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect(route('user', $admin))->assertSessionHasNoErrors();

        $this->visit('GET', $url, $this->cookies($changed))->assertOk();
        $this->assertSignedOut($other);
        $this->assertSignedOut($current);
    }

    public function test_an_existing_login_without_a_password_hash_requires_a_fresh_login(): void
    {
        $member = $this->user('member', 1);
        $browser = $this->login($member, remember: true);
        session()->forget('password_hash_web');
        session()->save();

        $this->visit('GET', '/setpassword', $browser)->assertRedirect(route('login'));
        $this->visit('GET', '/login')->assertOk();
        $this->login($member);
    }

    public function test_the_public_payment_callback_can_verify_a_payment_when_the_browser_session_has_expired(): void
    {
        $member = $this->user('member', 1);
        $browser = $this->login($member, remember: true);
        $remember = Auth::getRecallerName();
        $restored = $this->visit('GET', '/verify', [$remember => $browser[$remember]])->assertNotFound();
        $this->visit('GET', '/setpassword', $this->cookies($restored))->assertOk();

        $member->update(['password' => bcrypt('reset-password')]);
        $payment = $member->Payment()->create(['date_time' => '1405-01-01', 'payment' => 1000]);
        $online = $payment->onlinepayment()->create(['amount' => 1000, 'authority' => str_pad('42', 36, '0', STR_PAD_LEFT)]);
        Gateway::shouldReceive('amount')->once()->with(100)->andReturnSelf();
        Gateway::shouldReceive('transactionId')->once()->with($online->authority)->andReturnSelf();
        Gateway::shouldReceive('verify')->once()->andReturn(new Receipt('zarinpal', '12345'));

        $this->visit('GET', route('verify', ['Authority' => $online->authority]), $browser)
            ->assertRedirect(route('home'));
        $this->assertSame('12345', $online->fresh()->refid);
        $this->assertTrue((bool) $payment->fresh()->is_proved);
        $this->assertSignedOut($browser);
    }

    public function test_a_missing_new_password_keeps_the_password_and_other_session_valid(): void
    {
        $member = $this->user('member', 1);
        $laptop = $this->login($member);
        $phone = $this->login($member);

        $this->visit('POST', '/setpassword', $laptop, ['oldpassword' => 'old-password'])
            ->assertSessionHasErrors('password');
        $this->visit('GET', '/setpassword', $phone)->assertOk();
        $this->login($member);
    }

    private function user(string $name, int $account, bool $admin = false): User
    {
        return User::create([
            'username' => $name, 'acc_id' => $account, 'f_name' => 'Test', 'l_name' => $name,
            'phone_number' => '00000000000', 'password' => bcrypt('old-password'),
            'is_admin' => $admin, 'is_super_admin' => $admin,
        ]);
    }

    private function login(User $user, bool $remember = false, string $password = 'old-password'): array
    {
        $response = $this->visit('POST', '/login', [], [
            'username' => $user->username, 'password' => $password, 'remember' => $remember,
        ])->assertRedirect($user->is_admin ? '/admin' : '/home')->assertSessionHasNoErrors();

        return $this->cookies($response);
    }

    private function cookies(TestResponse $response): array
    {
        $cookies = [];
        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }
        return $cookies;
    }

    private function assertSignedOut(array $cookies): void
    {
        $this->visit('GET', '/setpassword', $cookies, headers: ['HTTP_ACCEPT' => 'application/json'])
            ->assertUnauthorized();
    }

    private function visit(string $method, string $url, array $cookies = [], array $data = [], array $headers = []): TestResponse
    {
        // Keep server-side sessions, but authenticate each request from its own browser cookies.
        Auth::forgetGuards();
        Cookie::flushQueuedCookies();
        session()->flush();

        return $this->call($method, $url, $data, $cookies, [], $headers);
    }
}
