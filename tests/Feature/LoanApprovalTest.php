<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoanApprovalTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_member_loan_only_counts_toward_debt_after_super_admin_approval(bool $isAdmin): void
    {
        $member = $this->createUser(1, $isAdmin);
        $this->actingAs($member)->from('/home')->post(route('loan_create'), [
            'user_id' => $member->id,
            'loan' => '1,250',
            'is_proved' => '1',
            'proved_by' => 'Submitted name',
        ])->assertSessionHasNoErrors();

        $loan = $member->Loan()->sole();
        $this->assertEquals(0, $loan->is_proved);
        $this->assertNull($loan->proved_by);
        $this->post(route('loan_confirm', $loan))->assertForbidden();
        $this->assertEquals(0, $member->summary()->debt);

        $superAdmin = $this->createUser(2, true, true);
        $this->actingAs($superAdmin)->post(route('loan_confirm', $loan))->assertRedirect();
        $this->assertSame($superAdmin->l_name, $loan->refresh()->proved_by);
        $this->assertEquals(1250, $member->summary()->debt);
    }

    public function test_super_admin_can_create_pending_or_approved_loans_for_a_member(): void
    {
        $member = $this->createUser(1);
        $superAdmin = $this->createUser(2, true, true);
        $this->actingAs($superAdmin)->from(route('user', $member));

        $this->post(route('loan_create'), ['user_id' => $member->id, 'loan' => 200])->assertSessionHasNoErrors();
        $this->assertNull($member->Loan()->sole()->proved_by);
        $this->post(route('loan_create'), [
            'user_id' => $member->id, 'loan' => 500, 'force' => 1, 'is_proved' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('loans', [
            'user_id' => $member->id, 'loan' => 500, 'is_proved' => 1, 'proved_by' => $superAdmin->l_name,
        ]);
        $this->assertEquals(0, $member->summary()->debt);
        $this->assertEquals(500, $member->summary()->debt_force);
    }

    #[TestWith(['-1,000'])]
    #[TestWith([0])]
    #[TestWith([null])]
    #[TestWith(['1.5'])]
    public function test_creation_and_editing_require_a_positive_whole_amount(mixed $amount): void
    {
        $user = $this->createUser(1, true, true);
        $this->actingAs($user)->from('/home');
        $input = $amount === null ? [] : ['loan' => $amount];
        $this->post(route('loan_create'), $input + ['user_id' => $user->id])->assertSessionHasErrors('loan');
        $this->assertDatabaseCount('loans', 0);

        $loan = $user->Loan()->create(['loan' => 100, 'date_time' => '1405-01-01', 'is_proved' => 1]);
        $this->post(route('edit_loan', $loan), $input)->assertSessionHasErrors('loan');
        $this->assertEquals(100, $user->summary()->debt);
    }

    public function test_legacy_negative_loan_must_be_corrected_before_approval(): void
    {
        $user = $this->createUser(1, true, true);
        $loan = $user->Loan()->create(['loan' => -100, 'date_time' => '1405-01-01']);
        $this->actingAs($user)->post(route('loan_confirm', $loan))
            ->assertRedirect(route('edit_loan_form', $loan))->assertSessionHasErrors('loan');
        $this->assertEquals(0, $loan->refresh()->is_proved);

        $this->post(route('edit_loan', $loan), ['loan' => '1,000'])->assertSessionHasNoErrors();
        $this->post(route('loan_confirm', $loan))->assertRedirect();
        $this->assertEquals(1000, $user->summary()->debt);
    }

    public function test_loan_report_includes_the_whole_end_date_and_excludes_the_next_day(): void
    {
        $admin = $this->createUser(1, true);
        $admin->Loan()->createMany([
            ['loan' => 100, 'date_time' => '1405-01-31 12:00:00', 'is_proved' => 1],
            ['loan' => 200, 'date_time' => '1405-01-31 23:59:59', 'is_proved' => 1, 'force' => 1],
            ['loan' => 300, 'date_time' => '1405-02-01 00:00:00', 'is_proved' => 1],
        ]);

        $this->actingAs($admin)->get(route('loan_report', ['start_date' => '1405-01-31', 'end_date' => '1405-01-31']))
            ->assertOk()->assertViewHas('end_date', '1405-01-31')
            ->assertViewHas('loans', fn ($loans) => $loans->pluck('loan')->all() === [100])
            ->assertViewHas('loans_force', fn ($loans) => $loans->pluck('loan')->all() === [200]);
    }

    private function createUser(int $account, bool $isAdmin = false, bool $isSuperAdmin = false): User
    {
        return User::create([
            'username' => "user{$account}", 'acc_id' => $account,
            'f_name' => 'Test', 'l_name' => "User{$account}", 'phone_number' => '00000000000',
            'password' => bcrypt('test-only'), 'is_admin' => $isAdmin, 'is_super_admin' => $isSuperAdmin,
        ]);
    }
}
