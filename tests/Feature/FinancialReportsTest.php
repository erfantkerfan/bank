<?php

namespace Tests\Feature;

use App\Expense;
use App\Exports\TransactionsExport;
use App\Loan;
use App\Payment;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    private function member(int $account, bool $admin = false): User
    {
        return User::create([
            'username' => 'user'.$account, 'acc_id' => $account, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'), 'is_admin' => $admin,
        ]);
    }

    public function test_report_summaries_match_member_records_and_the_export_query_count_is_constant(): void
    {
        $member = $this->member(20, true);
        $empty = $this->member(10);
        $approved = ['date_time' => '1405-01-01', 'is_proved' => 1];
        $member->Payment()->create(['payment' => 400, 'payment_cost' => 13, 'delay' => -2,
            'loan_payment' => 40, 'loan_payment_force' => 90] + $approved);
        $member->Payment()->create(['payment' => 99, 'is_proved' => 0] + $approved);
        $member->Payment()->create(['payment' => 800] + $approved)->delete();
        $member->Loan()->createMany([
            ['loan' => 150, 'force' => 0] + $approved, ['loan' => 70, 'force' => 0] + $approved,
            ['loan' => 90, 'force' => 1] + $approved, ['loan' => 20, 'is_proved' => 0] + $approved,
        ]);
        $member->Loan()->create(['loan' => 900] + $approved)->delete();
        $this->member(30)->delete();

        $legacy = $member->summary($member->Payment()->proved()->get(), $member->Loan()->proved()->orderBy('id')->get());
        $legacy->debt_all = $legacy->debt + $legacy->debt_force;
        $page = $this->actingAs($member)->get('/admin/transaction?sort=debt_all')->assertOk()->viewData('users');
        $this->assertSame([$member->id, $empty->id], $page->pluck('id')->all());
        $this->assertEquals($legacy, $page->first()->summary);
        $this->assertEquals(150, $page->first()->summary->loan);
        $this->assertSame('تسویه شده', $page->first()->summary->loan_force);
        $this->assertEquals(0, $page->last()->summary->payments);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $export = (new TransactionsExport())->view();
        $export->render();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(2, $queryCount);
        $exportUsers = $export->getData()['users'];
        $this->assertSame([$member->id, $empty->id], $exportUsers->pluck('id')->all());
        $this->assertEquals($legacy, $exportUsers->first()->summary);
    }

    public function test_fund_totals_keep_approval_loan_type_and_soft_deletion_rules(): void
    {
        $admin = $this->member(1, true);
        $former = $this->member(2);
        $date = ['date_time' => '1405-01-01'];
        $this->assertEquals(array_fill(0, 7, 0), array_values((array) Payment::all_payment_summary()));
        $this->assertEquals(array_fill(0, 4, 0), array_values((array) Loan::all_loan_summary()));
        $admin->Payment()->create(['payment' => 100, 'is_proved' => 1, 'payment_cost' => 8,
            'loan_payment' => 15, 'loan_payment_force' => 9] + $date);
        $admin->Payment()->create(['payment' => 70, 'payment_cost' => 3, 'loan_payment_force' => 17] + $date);
        $former->Payment()->create(['payment' => 50, 'payment_cost' => 4, 'is_proved' => 1] + $date);
        $admin->Payment()->create(['payment' => 900, 'payment_cost' => 800, 'is_proved' => 1] + $date)->delete();
        $admin->Loan()->createMany([
            ['loan' => 125, 'is_proved' => 1] + $date, ['loan' => 43] + $date,
            ['loan' => 74, 'is_proved' => 1, 'force' => 1] + $date, ['loan' => 33, 'force' => 1] + $date,
        ]);
        $admin->Loan()->create(['loan' => 250, 'is_proved' => 1] + $date)->delete();
        $former->delete();
        $expense = ['user_id' => $admin->id, 'expense' => 7] + $date;
        Expense::create($expense);
        Expense::create($expense)->delete();

        $dashboard = $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertEquals([
            'payments_p' => 150, 'payments_np' => 70, 'payments_cost_np' => 3, 'loan_payments_p' => 15,
            'loan_payments_np' => 0, 'loan_payments_force_p' => 9, 'loan_payments_force_np' => 17,
        ], (array) $dashboard->viewData('all_payment_summary'));
        $this->assertEquals(['loans_p' => 125, 'loans_np' => 43, 'loans_force_p' => 74, 'loans_force_np' => 33],
            (array) $dashboard->viewData('all_loan_summary'));
        $this->get('/expense')->assertOk()->assertViewHas('expense', 7)->assertViewHas('payments_cost', 12)
            ->assertViewHas('users', fn ($users) => $users->count() === 1 && $users->first()->payments_cost == 8);
    }

    public function test_both_member_pages_show_the_running_balance_across_a_tied_timestamp(): void
    {
        $member = $this->member(10);
        $admin = $this->member(20, true);
        $approved = ['is_proved' => 1, 'date_time' => '1405-01-02'];
        for ($i = 0; $i < 11; $i++) {
            $member->Payment()->create(['payment' => 10, 'date_time' => '1405-01-03'] + $approved);
        }
        $boundary = $member->Payment()->create(['payment' => 100] + $approved);
        $pending = $member->Payment()->create(['payment' => 70, 'is_proved' => 0, 'loan_payment' => 8] + $approved);
        $member->Payment()->create(['payment' => 20] + $approved);
        $member->Payment()->create(['payment' => -4, 'date_time' => '1405-01-01'] + $approved);
        $member->Payment()->create(['payment' => 900] + $approved)->delete();
        $admin->Payment()->create(['payment' => 1000] + $approved);

        foreach ([['/home', $member], ['/admin/'.$member->id, $admin]] as [$url, $viewer]) {
            $first = $this->actingAs($viewer)->get($url)->assertOk()->viewData('payments');
            $this->assertSame(15, $first->total());
            $this->assertCount(12, $first);
            $this->assertSame('226', $first->first()->momentary);
            $this->assertSame($boundary->id, $first->last()->id);
            $this->assertSame('116', $first->last()->momentary);
            $second = $this->get($url.'?payments=2')->assertOk()->viewData('payments');
            $this->assertSame($pending->id, $second->first()->id);
            $this->assertSame(['16', '16', '-4'], $second->pluck('momentary')->all());
            $this->assertSame(['78', '20', '-4'], $second->pluck('sum')->all());
            $this->assertCount(0, $this->get($url.'?payments=3')->assertOk()->viewData('payments'));
        }
    }
}
