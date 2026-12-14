<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TransactionsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_the_transaction_summary_as_an_excel_workbook(): void
    {
        $admin = User::create([
            'username' => 'admin', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Admin',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'), 'is_admin' => true,
        ]);
        $admin->Payment()->create(['payment' => 750, 'date_time' => '1405-01-01', 'is_proved' => 1]);

        $response = $this->actingAs($admin)->get(route('admin_transaction_export'))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            $response->assertDownload('document.xlsx');
            $sheet = IOFactory::load($path)->getActiveSheet();
            $rows = $sheet->rangeToArray('K1:M'.$sheet->getHighestDataRow('M'), null, false, false);
            $this->assertContains([750, 1, 'Test Admin'], $rows);
        } finally {
            unlink($path);
        }
    }
}
