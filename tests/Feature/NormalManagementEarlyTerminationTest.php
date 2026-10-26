<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use Modules\Masters\Entities\Building;
use Modules\BackOffice\Http\Controllers\BackOfficeReportController;

/**
 * Normal Management Report V2: a tenant who left before the contract end
 * (early termination) is "gone" for the unit rows from the termination date,
 * so a later receipt must show in Old Outstanding. Old Outstanding judged
 * "still running" by the contract end date instead, so the receipt showed in
 * neither section (user, 26/10/2026: Aashirwad 21, CAR2601769, Sep 2026).
 */
class NormalManagementEarlyTerminationTest extends TestCase
{
    private function aashirwad()
    {
        $b = Building::where('building_name', 'ilike', 'Aashirwad%')->first();
        if (!$b) {
            $this->markTestSkipped('Aashirwad is not in this database');
        }
        return $b;
    }

    private function oldRow(array $rows, $unitNo, $tenantLike)
    {
        foreach ($rows as $u) {
            if ((string) $u->unit_no === (string) $unitNo && stripos((string) $u->tenant_name, $tenantLike) !== false) {
                return $u;
            }
        }
        return null;
    }

    /** Aashirwad 21: TAG2502607 to 30/09/2026, terminated 31/08/2026; CAR2601769 OMR 150 on 27/09/2026. */
    public function test_receipt_after_early_termination_shows_in_old_outstanding()
    {
        $b = $this->aashirwad();
        $this->actingAs(User::find(1));
        $data = app(BackOfficeReportController::class)->buildNormalManagementMonthData($b, 2026, [9]);

        $row = $this->oldRow($data[9]['old_outstanding'], '21', 'Harendra');
        $this->assertNotNull($row, 'Aashirwad 21 (Harendra) in September Old Outstanding');
        $this->assertEquals(150.0, (float) $row->collection_amount);
    }

    /** The older Generate path has its own copy of the query: its September sheet shows the 150 too. */
    public function test_generate_excel_shows_the_receipt_after_early_termination()
    {
        $b = $this->aashirwad();
        $this->actingAs(User::find(1));
        $res = $this->post(route('normalManagementReportV2Generate'), ['building_id' => $b->id, 'month' => 9, 'year' => 2026]);
        $res->assertOk();
        $row = null;
        foreach (\PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getAllSheets() as $sh) {
            foreach ($sh->toArray(null, true, false, false) as $r) {
                if (trim((string) $r[0]) === '21' && stripos(implode('|', array_map('strval', $r)), 'Harendra') !== false) {
                    $row = $r;
                    break 2;
                }
            }
        }
        $this->assertNotNull($row, 'Aashirwad 21 (Harendra) row in the September sheet');
        $this->assertContains(150.0, array_map(function ($v) { return is_numeric($v) ? (float) $v : null; }, $row));
    }

    /** A tenant who renewed is still in the unit: the earlier contract stays out of Old Outstanding. */
    public function test_renewed_tenant_is_not_listed_in_old_outstanding()
    {
        $b = $this->aashirwad();
        $this->actingAs(User::find(1));
        $data = app(BackOfficeReportController::class)->buildNormalManagementMonthData($b, 2026, [6]);

        $this->assertNull($this->oldRow($data[6]['old_outstanding'], 'S 713', 'Premier'));
    }
}
