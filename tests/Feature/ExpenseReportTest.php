<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_and_fund_fee_totals_count_payments_when_approved(): void
    {
        $admin = User::create([
            'username' => 'admin', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Admin',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'), 'is_admin' => true,
        ]);
        $admin->Payment()->create([
            'date_time' => '1405-01-01', 'payment' => 1000, 'payment_cost' => 100, 'is_proved' => 1,
        ]);
        $pending = $admin->Payment()->create([
            'date_time' => '1405-01-02', 'payment' => 500, 'payment_cost' => 60, 'is_proved' => 0,
        ]);

        $this->actingAs($admin)->get(route('expense'))->assertOk()
            ->assertViewHas('payments_cost', 100)
            ->assertViewHas('users', fn ($users) => $users->find($admin->id)->payments_cost == 100);

        $pending->update(['is_proved' => 1]);
        $this->get(route('expense'))->assertOk()
            ->assertViewHas('payments_cost', 160)
            ->assertViewHas('users', fn ($users) => $users->find($admin->id)->payments_cost == 160);
    }
}
