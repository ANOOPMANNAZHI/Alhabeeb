<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Modules\BackOffice\Services\RentDues;

/**
 * Legal Receivable V2 uses the Tenant Receivable V2 calculation (RentDues / RentLedger),
 * legal cases only (user, 01/11/2026). The old database function dropped contracts whose
 * only receipt was a deposit (TAG2302298).
 */
class LegalReceivableV2ReportTest extends TestCase
{
    public function test_legal_only_lists_legal_cases_only()
    {
        $today = date('Y-m-d');
        $dues = (new RentDues)->forDate($today, $today, ['legal_only' => 1]);
        $this->assertNotEmpty($dues);
        $notLegal = DB::table('tenant_contracts')->whereIn('id', array_keys($dues))
            ->whereNotExists(function ($q) { $q->select(DB::raw(1))->from('legal')->whereRaw('legal.tenant_contract_id = tenant_contracts.id'); })
            ->count();
        $this->assertSame(0, $notLegal);
    }

    public function test_legal_case_whose_only_receipt_is_a_deposit_is_listed()
    {
        $c = DB::selectOne("
            SELECT tc.id, b.building_name FROM tenant_contracts tc
              JOIN buildings b ON b.id = tc.building_id AND b.building_status = '1'
             WHERE tc.work_flow_processes_code = 108 AND tc.tenant_contract_rent::numeric > 0
               AND tc.tenant_contract_effective_date::date < current_date
               AND EXISTS (SELECT 1 FROM legal l WHERE l.tenant_contract_id = tc.id)
               AND EXISTS (SELECT 1 FROM receipts_generation r WHERE r.tenant_contract_id = tc.id AND r.receipts_generation_type <> '0')
               AND NOT EXISTS (SELECT 1 FROM receipts_generation r WHERE r.tenant_contract_id = tc.id AND r.receipts_generation_type = '0')
               AND NOT EXISTS (SELECT 1 FROM legal_waivers w WHERE w.tenant_contract_id = tc.id)
             ORDER BY tc.id DESC LIMIT 1");
        if (!$c) {
            $this->markTestSkipped('no deposit-only legal case in this database');
        }
        $this->actingAs(User::find(1));
        $res = $this->post(route('legalReceivablesReportPdfV2'), [
            'building_name' => $c->building_name, 'end_date' => date('Y-m-d'), 'download_type' => 'excel',
        ]);
        $res->assertOk();
        $no = DB::table('tenant_contracts')->where('id', $c->id)->value('tenant_contract_no');
        $this->assertContains($no, $this->rowsOf($c->building_name));
    }

    public function test_pdf_download_for_one_building()
    {
        $today = date('Y-m-d');
        $owing = array_filter((new RentDues)->forDate($today, $today, ['legal_only' => 1]), function ($d) { return $d->ledger['balance'] > 0; });
        if (!$owing) {
            $this->markTestSkipped('no legal case owing in this database');
        }
        $this->actingAs(User::find(1));
        $res = $this->post(route('legalReceivablesReportPdfV2'), [
            'building_name' => reset($owing)->building_name, 'end_date' => $today, 'download_type' => 'pdf',
        ]);
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
    }

    /** Contract numbers the report lists for a building (the controller's rows). */
    private function rowsOf($building)
    {
        $c = app(\Modules\BackOffice\Http\Controllers\BackOfficeReportController::class);
        return array_column(array_map(function ($r) { return (array) $r; }, $c->legalReceivableRows(date('Y-m-d'), ['building_name' => $building])), 'contract_no');
    }
}
