<?php

namespace Tests\Feature;

use App\Loan;
use App\Onlinepayment;
use App\Payment;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function createUser(int $accountNumber, bool $superAdmin = false): User
    {
        return User::create([
            'username' => "member{$accountNumber}",
            'acc_id' => $accountNumber,
            'f_name' => 'Test',
            'l_name' => 'Member',
            'phone_number' => '00000000000',
            'password' => bcrypt('test-only'),
            'is_super_admin' => $superAdmin,
        ]);
    }
}
