<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Receipt;
use Shetabit\Payment\Facade\Payment as ZPayment;
use Tests\TestCase;

class PaymentReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'payment.drivers.zarinpal.merchantId' => 'test-merchant']);
        Http::preventStrayRequests();
    }

    public function test_get_and_unauthorized_posts_never_contact_the_gateway(): void
    {
        Http::fake();
        $this->get('/unverified')->assertStatus(405);
        $this->postJson('/unverified')->assertUnauthorized();

        $this->actingAs($this->user(1))->post('/unverified')->assertForbidden();
        $this->actingAs($this->user(2, admin: true))->post('/unverified')->assertForbidden();
        $this->get('/home')->assertDontSee('action="'.route('unverified').'"', false);
        Http::assertNothingSent();
    }

    public function test_manual_submission_requires_csrf_and_is_limited_across_super_admins(): void
    {
        // Enable the real web CSRF checks in this test.
        $this->app->instance('env', 'local');
        Http::fake(['*' => Http::response(['data' => ['code' => 100, 'authorities' => []]])]);
        $this->actingAs($this->user(1, superAdmin: true));
        $this->get('/home')->assertOk()->assertSee('method="POST" action="'.route('unverified').'"', false);
        $this->post('/unverified')->assertStatus(419);
        Http::assertNothingSent();

        $token = session()->token();
        $this->from('/home')->post('/unverified', ['_token' => $token])
            ->assertRedirect('/home')->assertSessionHas('reconciliation_status', 'تراکنش تایید نشده ای از سمت زرین پال اعلام نشد');
        $this->actingAs($this->user(2, admin: true, superAdmin: true))
            ->post('/unverified', ['_token' => $token])->assertTooManyRequests();
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->post('/unverified', ['_token' => $token])->assertRedirect();
        Http::assertSentCount(2);
    }

    public function test_both_entry_points_skip_a_run_when_the_shared_lock_is_held(): void
    {
        Http::fake();
        $lock = Cache::lock('zarinpal:reconciliation', 3600);
        $this->assertTrue($lock->get());
        $this->artisan('payments:reconcile')->expectsOutput('بررسی تراکنش‌ها در حال انجام است.')->assertSuccessful();
        $this->actingAs($this->user(1, superAdmin: true))->from('/home')->post('/unverified')
            ->assertRedirect('/home')->assertSessionHas('reconciliation_status', 'بررسی تراکنش‌ها در حال انجام است.');
        $this->get('/home')->assertSee('بررسی تراکنش‌ها در حال انجام است.');
        Http::assertNothingSent();
        $this->assertTrue($lock->release());
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_only_gateway_verified_payments_are_approved(bool $valid): void
    {
        $payment = $this->user(1)->Payment()->create(['payment' => 1000, 'date_time' => '1405-01-01']);
        $online = $payment->onlinepayment()->create(['amount' => 1000, 'authority' => str_pad('42', 36, '0', STR_PAD_LEFT)]);
        $online->delete();
        $url = config('payment.drivers.zarinpal.unverifiedApiPurchaseUrl');
        Http::fake([$url => Http::response(['data' => ['code' => 100, 'authorities' => [['authority' => '42']]]])]);
        ZPayment::shouldReceive('amount')->once()->with(100)->andReturnSelf();
        ZPayment::shouldReceive('transactionId')->once()->with($online->authority)->andReturnSelf();
        $verification = ZPayment::shouldReceive('verify')->once();
        if ($valid) {
            $verification->andReturn(new Receipt('zarinpal', '12345'));
        } else {
            $verification->andThrow(new InvalidPaymentException());
        }

        $this->artisan('payments:reconcile')->assertSuccessful();
        Http::assertSent(fn ($request) => $request->url() === $url && $request['merchant_id'] === 'test-merchant');
        $this->assertSame($valid, (bool) $payment->refresh()->is_proved);
        $this->assertSame($valid ? '12345' : null, $payment->proved_by);
        $this->assertSame($payment->proved_by, $online->refresh()->refid);
        $this->assertSame(!$valid, $online->trashed());
    }

    public function test_a_failed_gateway_request_releases_the_lock_for_the_next_run(): void
    {
        Http::fakeSequence()->pushStatus(503)->push(['data' => ['code' => 100, 'authorities' => []]]);
        $this->artisan('payments:reconcile')->assertFailed();
        $this->artisan('payments:reconcile')->assertSuccessful();
        Http::assertSentCount(2);
    }

    private function user(int $account, bool $admin = false, bool $superAdmin = false): User
    {
        return User::create([
            'username' => "member{$account}", 'acc_id' => $account, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'),
            'is_admin' => $admin, 'is_super_admin' => $superAdmin,
        ]);
    }
}
