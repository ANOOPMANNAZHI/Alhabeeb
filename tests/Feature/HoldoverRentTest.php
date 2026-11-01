<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Modules\BackOffice\Services\RentDues;
use Modules\BackOffice\Services\RentOutstanding;

/**
 * Holdover (user, 01/11/2026): a contract still active after its end date, with no
 * termination, owes rent up to the as-on date - the same on the reports (RentDues)
 * and the termination / legal screens (RentOutstanding).
 */
class HoldoverRentTest extends TestCase
{
    /** an active, approved contract in an active building, ended over 3 months ago, never terminated, not legal */
    private function heldOver()
    {
        return DB::selectOne("
            SELECT tc.id, b.building_name, tc.tenant_contract_effective_date::date AS eff,
                   tc.tenant_contract_valid_to_date::date AS vto, tc.tenant_contract_rent::numeric AS rent
              FROM tenant_contracts tc JOIN buildings b ON b.id = tc.building_id AND b.building_status = '1'
             WHERE tc.work_flow_processes_code = 108 AND tc.tenant_contract_status = '1'
               AND tc.tenant_contract_rent::numeric > 0
               AND tc.tenant_contract_valid_to_date::date < current_date - 100
               AND NOT EXISTS (SELECT 1 FROM termination t WHERE t.contract_id = tc.id)
               AND NOT EXISTS (SELECT 1 FROM legal l WHERE l.tenant_contract_id = tc.id)
             ORDER BY tc.id DESC LIMIT 1");
    }

    public function test_report_charges_rent_after_the_end_of_an_active_contract()
    {
        $c = $this->heldOver();
        if (!$c) {
            $this->markTestSkipped('no held-over contract in this database');
        }
        $today = date('Y-m-d');
        $d = (new RentDues)->forDate($today, $today, ['building_name' => $c->building_name])[$c->id];
        $this->assertSame('1', (string) $d->status);
        $value = (float) str_replace(',', '', (string) $d->value);
        $this->assertGreaterThan($value > 0 ? $value : 0, $d->ledger['due']);
        // the last line is due within the last month: rent runs to today
        $this->assertGreaterThan(date('Y-m-d', strtotime('-32 days')), end($d->ledger['lines'])['due_date'] ?: $today);
    }

    public function test_termination_screens_show_the_same_rent_as_the_report()
    {
        $c = $this->heldOver();
        if (!$c) {
            $this->markTestSkipped('no held-over contract in this database');
        }
        $today = date('Y-m-d');
        $d = (new RentDues)->forDate($today, $today, ['building_name' => $c->building_name])[$c->id];
        $this->assertEquals($d->ledger['due'], RentOutstanding::forContract($c->id)['rent_due'], '', 0.0005);
    }
}
