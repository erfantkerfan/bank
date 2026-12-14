<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class MemberExportTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->member = User::create([
            'username' => 'member', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'),
        ]);
    }

    public function test_downloaded_running_balance_counts_only_approved_capital_at_each_payment(): void
    {
        $this->member->Payment()->createMany([
            ['description' => 'First deposit', 'date_time' => '1405-01-01', 'payment' => 1000, 'is_proved' => 1],
            ['description' => 'Pending deposit', 'date_time' => '1405-01-02', 'payment' => 500, 'is_proved' => 0],
            ['description' => 'Latest deposit', 'date_time' => '1405-01-03', 'payment' => 200, 'is_proved' => 1],
        ]);

        $sheet = $this->downloadSheet();
        $rows = $sheet->rangeToArray('D1:E'.$sheet->getHighestDataRow('D'), null, false, false);
        $firstRow = array_search('Latest deposit', array_column($rows, 0), true);
        $this->assertNotFalse($firstRow);
        $this->assertSame([
            ['Latest deposit', 1200],
            ['Pending deposit', 1000],
            ['First deposit', 1000],
        ], array_slice($rows, $firstRow, 3));
    }

    public function test_downloaded_summary_shows_each_value_under_its_heading(): void
    {
        $this->member->Payment()->create([
            'date_time' => '1405-01-02', 'is_proved' => 1, 'payment' => 12_500_000,
            'delay' => 3, 'payment_cost' => 67, 'loan_payment' => 100, 'loan_payment_force' => 25,
        ]);
        $this->member->Payment()->create([
            'date_time' => '1405-01-03', 'is_proved' => 0, 'payment' => 500, 'delay' => -2,
        ]);
        $this->member->Loan()->createMany([
            ['date_time' => '1405-01-01', 'is_proved' => 1, 'loan' => 450, 'force' => 0],
            ['date_time' => '1405-01-01', 'is_proved' => 1, 'loan' => 300, 'force' => 1],
        ]);
        $expected = [
            'مجموع امتیاز ها' => '4.25',
            'امتیاز واریز' => '1.25',
            'امتیاز پرداخت به موقع' => '3',
            'کل پرداخت بابت هزینه های صندوق' => '67',
            'کل بدهی' => '625',
            'کل قرض الحسنه ضروری دریافتی' => '300',
            'کل قرض الحسنه عادی دریافتی' => '450',
            'سرمایه' => '12,500,000',
        ];

        $sheet = $this->downloadSheet();
        $rows = $sheet->rangeToArray('A1:H'.$sheet->getHighestDataRow('A'));
        $header = array_search(array_key_first($expected), array_column($rows, 0), true);
        $this->assertNotFalse($header);
        $this->assertSame(array_keys($expected), $rows[$header]);
        $this->assertEquals(array_values($expected), $rows[$header + 1]);
    }

    private function downloadSheet(): Worksheet
    {
        $response = $this->actingAs($this->member)->get(route('full_export', $this->member))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            $response->assertDownload('Test Member.xlsx');
            return IOFactory::load($path)->getActiveSheet();
        } finally {
            unlink($path);
        }
    }
}
