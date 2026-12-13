<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MemberExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_downloaded_running_balance_counts_only_approved_capital_at_each_payment(): void
    {
        $member = User::create([
            'username' => 'member', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'),
        ]);
        $member->Payment()->createMany([
            ['description' => 'First deposit', 'date_time' => '1405-01-01', 'payment' => 1000, 'is_proved' => 1],
            ['description' => 'Pending deposit', 'date_time' => '1405-01-02', 'payment' => 500, 'is_proved' => 0],
            ['description' => 'Latest deposit', 'date_time' => '1405-01-03', 'payment' => 200, 'is_proved' => 1],
        ]);

        $response = $this->actingAs($member)->get(route('full_export', $member))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            $response->assertDownload('Test Member.xlsx');
            $sheet = IOFactory::load($path)->getActiveSheet();
            $rows = $sheet->rangeToArray('D1:E'.$sheet->getHighestDataRow('D'), null, false, false);
            $firstRow = array_search('Latest deposit', array_column($rows, 0), true);
            $this->assertNotFalse($firstRow);
            $this->assertSame([
                ['Latest deposit', 1200],
                ['Pending deposit', 1000],
                ['First deposit', 1000],
            ], array_slice($rows, $firstRow, 3));
        } finally {
            unlink($path);
        }
    }
}
