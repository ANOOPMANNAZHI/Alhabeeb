<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

/**
 * Tenant Aging leaves out Al Habib's own office leases, In House Properties and
 * every building marked Handed over (user, 26/10/2026).
 */
class TenantAgingExclusionsTest extends TestCase
{
    use DatabaseTransactions;

    private function excelText()
    {
        $this->actingAs(User::find(1));
        $res = $this->post(route('tenantAgingReportPdf'), ['end_date' => date('Y-m-d'), 'download_type' => 'excel']);
        $res->assertOk();
        $text = '';
        foreach (\PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getAllSheets() as $sheet) {
            foreach ($sheet->toArray(null, true, false, false) as $row) {
                $text .= implode('|', array_map('strval', $row)) . "\n";
            }
        }
        return $text;
    }

    public function test_office_leases_in_house_and_handed_over_buildings_are_left_out()
    {
        $handedOver = DB::table('buildings')->where('building_name', 'ilike', 'Bank Dhofar-Ansab%')->value('id');
        if (!$handedOver) {
            $this->markTestSkipped('Bank Dhofar-Ansab is not in this database');
        }
        DB::table('buildings')->where('id', $handedOver)->update(['building_handed_over' => true]);

        $text = $this->excelText();

        $this->assertNotContains('Al Habib Office Leases', $text);
        $this->assertNotContains('In House Properties', $text);
        $this->assertNotContains('Bank Dhofar-Ansab', $text);
        $this->assertContains('Aashirwad', $text, 'other buildings are still listed');
    }
}
