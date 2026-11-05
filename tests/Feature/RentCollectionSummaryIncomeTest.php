<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use ReflectionMethod;
use Modules\Masters\Entities\Building;
use Modules\BackOffice\Http\Controllers\BackOfficeReportController;
use Modules\BackOffice\Http\Controllers\RentCollectionSummaryController;

/**
 * Rent Collection Summary: the Income column is the "Income as per Rental
 * Agreement" of the Normal Management report (user, 05/11/2026). The two have
 * separate queries, so a change of rule on one side must fail here.
 */
class RentCollectionSummaryIncomeTest extends TestCase
{
    private function summaryRows($month, $year, $buildingName = '')
    {
        $controller = app(RentCollectionSummaryController::class);
        $method = new ReflectionMethod($controller, 'summaryRows');
        $method->setAccessible(true);
        return $method->invoke($controller, $month, $year, $buildingName);
    }

    /** First 10 Normal buildings, to stay quick; all of them matched when this was built. */
    public function test_income_matches_the_normal_management_report()
    {
        $this->actingAs(User::find(1));
        $report = app(BackOfficeReportController::class);

        $rows = array_filter($this->summaryRows(9, 2026), function ($r) {
            return $r->management_types_name === 'Normal' && (float) $r->income > 0;
        });
        if (!$rows) {
            $this->markTestSkipped('No Normal building has income for Sep 2026 in this database');
        }

        foreach (array_slice(array_values($rows), 0, 10) as $row) {
            $data = $report->buildNormalManagementMonthData(Building::find($row->id), 2026, [9]);
            $income = 0.0;
            foreach ($data[9]['units'] as $unit) {
                $income += (float) ($unit->income_amount ?? 0);
            }
            $this->assertEqualsWithDelta($income, (float) $row->income, 0.011, $row->building_name);
        }
    }

    public function test_income_covers_every_building_type_and_pending_is_gone()
    {
        $rows = $this->summaryRows(9, 2026);
        if (!$rows) {
            $this->markTestSkipped('No rent activity for Sep 2026 in this database');
        }

        $types = [];
        foreach ($rows as $row) {
            $this->assertObjectNotHasAttribute('pending', $row);
            if ((float) $row->income > 0) {
                $types[$row->management_types_name] = true;
            }
        }
        $this->assertArrayHasKey('Comprehensive', $types);
        $this->assertArrayHasKey('Normal', $types);
    }
}
