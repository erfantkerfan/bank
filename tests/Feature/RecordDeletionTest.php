<?php

namespace Tests\Feature;

use App\Loan;
use App\Onlinepayment;
use App\Payment;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RecordDeletionTest extends TestCase
{
    use RefreshDatabase;

    private Loan $loan;
    private Payment $payment;
    private Onlinepayment $receipt;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->createUser(1);
        $this->actingAs($owner);
        $this->loan = $owner->Loan()->create(['loan' => 100, 'date_time' => '1405-01-01']);
        $this->payment = $owner->Payment()->create(['payment' => 100, 'date_time' => '1405-01-01']);
        $this->receipt = $this->payment->onlinepayment()->create(['amount' => 100, 'authority' => 'test']);
    }

    public function test_owner_cannot_delete_approved_records_even_after_the_payment_wait(): void
    {
        $this->loan->update(['is_proved' => 1]);
        $this->payment->update(['is_proved' => 1]);
        $this->travel(3)->hours();

        $this->delete(route('loan_delete', $this->loan))->assertForbidden();
        $this->delete(route('payment_delete', $this->payment))->assertForbidden();
        $this->assertNotSoftDeleted($this->loan);
        $this->assertNotSoftDeleted($this->payment);
        $this->assertNotSoftDeleted($this->receipt);
    }

    public function test_owner_can_delete_pending_records_once_eligible(): void
    {
        $this->delete(route('loan_delete', $this->loan))->assertRedirect();
        $this->assertSoftDeleted($this->loan);

        $this->delete(route('payment_delete', $this->payment))->assertRedirect()->assertSessionHas('alert');
        $this->assertNotSoftDeleted($this->payment);
        $this->assertNotSoftDeleted($this->receipt);

        $this->travel(3)->hours();
        $this->delete(route('payment_delete', $this->payment))->assertRedirect();
        $this->assertSoftDeleted($this->payment);
        $this->assertSoftDeleted($this->receipt);
    }

    public function test_other_member_cannot_delete_pending_records(): void
    {
        $this->actingAs($this->createUser(2));
        $this->travel(3)->hours();

        $this->delete(route('loan_delete', $this->loan))->assertForbidden();
        $this->delete(route('payment_delete', $this->payment))->assertForbidden();
        $this->assertNotSoftDeleted($this->loan);
        $this->assertNotSoftDeleted($this->payment);
        $this->assertNotSoftDeleted($this->receipt);
    }

    public function test_super_admin_can_delete_another_members_approved_records(): void
    {
        $this->loan->update(['is_proved' => 1]);
        $this->payment->update(['is_proved' => 1]);
        $this->actingAs($this->createUser(2, true));

        $this->delete(route('loan_delete', $this->loan))->assertRedirect();
        $this->delete(route('payment_delete', $this->payment))->assertRedirect();
        $this->assertSoftDeleted($this->loan);
        $this->assertSoftDeleted($this->payment);
        $this->assertSoftDeleted($this->receipt);
    }

    #[TestWith([-1])]
    #[TestWith([0])]
    public function test_only_a_super_admin_can_delete_an_approved_member_request(int $type): void
    {
        $owner = auth()->user();
        $request = $owner->request()->create(['type' => $type, 'date_time' => '1405-01-01']);
        $superAdmin = $this->createUser(2, true);
        $this->actingAs($superAdmin)->post(route('request_confirm', $request))->assertRedirect();
        $this->assertEquals(1, $request->refresh()->is_proved);
        $this->assertSame('Test Member2', $request->proved_by);

        $url = route('request_delete', $request);
        $this->actingAs($owner)->delete($url)->assertForbidden();
        $this->assertNotSoftDeleted($request);

        $owner->update(['is_admin' => true]);
        $this->get(route('user', $owner))->assertOk()->assertDontSee('action="'.$url.'"', false);
        $this->delete($url)->assertForbidden();
        $this->assertNotSoftDeleted($request);

        $this->actingAs($superAdmin)->delete($url)->assertRedirect();
        $this->assertSoftDeleted($request);
    }

    #[TestWith([-1])]
    #[TestWith([0])]
    public function test_only_the_owner_or_a_super_admin_can_remove_a_pending_request(int $type): void
    {
        $owner = auth()->user();
        $request = $owner->request()->create(['type' => $type, 'date_time' => '1405-01-01']);
        $url = route('request_delete', $request);

        $this->actingAs($this->createUser(2))->delete($url)->assertForbidden();
        $this->assertNotSoftDeleted($request);
        $this->actingAs($owner)->delete($url)->assertRedirect();
        $this->assertSoftDeleted($request);

        $this->actingAs($this->createUser(3, true))->post(route('request_confirm', $request))->assertNotFound();
        $this->assertEquals(0, $request->refresh()->is_proved);
    }

    private function createUser(int $accountNumber, bool $superAdmin = false): User
    {
        return User::create([
            'username' => "member{$accountNumber}",
            'acc_id' => $accountNumber,
            'f_name' => 'Test',
            'l_name' => "Member{$accountNumber}",
            'phone_number' => '00000000000',
            'password' => bcrypt('test-only'),
            'is_super_admin' => $superAdmin,
        ]);
    }
}
