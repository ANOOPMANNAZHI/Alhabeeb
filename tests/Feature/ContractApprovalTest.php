<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\Sales\Services\ContractApproval;

/**
 * Final approval of a renting enquiry (106/107 -> 108). The AX push used to run
 * between "contract approved" and "tenant active / unit occupied / stage row",
 * with no error handling: when AX failed the contract stayed approved but the
 * tenant was never activated (TAG2600830, TAG2503187; user 26/10/2026).
 * phpunit.xml points AX_URL at an unreachable address, so AX fails here for real.
 */
class ContractApprovalTest extends TestCase
{
    use DatabaseTransactions;

    /** TAG2600830, enquiry 19147: contract approved, tenant 17423 left Inactive by a failed AX push. */
    private function enquiry()
    {
        $c = DB::table('tenant_contracts')->where('tenant_contract_no', 'TAG2600830')->first();
        if (!$c) {
            $this->markTestSkipped('TAG2600830 is not in this database');
        }
        return $c;
    }

    public function test_approval_activates_tenant_and_unit_even_when_ax_fails()
    {
        $c = $this->enquiry();
        DB::table('tenant')->where('id', $c->tenant_id)->update(['tenant_status' => 0]);
        DB::table('units')->where('id', $c->unit_id)->update(['unit_vaccant_status' => 0]);

        $result = ContractApproval::approve($c->sale_enquiry_id);

        $this->assertSame(1, (int) DB::table('tenant')->where('id', $c->tenant_id)->value('tenant_status'));
        $this->assertSame(1, (int) DB::table('units')->where('id', $c->unit_id)->value('unit_vaccant_status'));
        $contract = DB::table('tenant_contracts')->where('id', $c->id)->first();
        $this->assertSame(1, (int) $contract->tenant_contract_status);
        $this->assertSame(108, (int) $contract->work_flow_processes_code);
        $this->assertSame(108, (int) DB::table('sales_enquiries')->where('id', $c->sale_enquiry_id)->value('work_flow_processes_code'));
        $this->assertNotNull($result['ax_error'], 'the AX failure is reported, not thrown');
    }

    /** The stage screen's Accept (106 -> 108): history row written and tenant active although AX fails. */
    public function test_accept_from_the_stage_screen_completes_when_ax_fails()
    {
        $c = $this->enquiry();
        DB::table('tenant')->where('id', $c->tenant_id)->update(['tenant_status' => 0]);
        $this->actingAs(User::find(1));

        $res = $this->post(route('moveNextStage'), [
            'enquiryid' => $c->sale_enquiry_id, 'workflow_id' => 106, 'action_key' => 'ACPT',
            'sales_lead_note_name' => 'test',
        ]);

        $res->assertStatus(302);
        $this->assertTrue(DB::table('sales')->where('sales_enquiry_id', $c->sale_enquiry_id)->where('work_flow_processes_code', 108)->exists());
        $this->assertSame(1, (int) DB::table('tenant')->where('id', $c->tenant_id)->value('tenant_status'));
        $res->assertSessionHas('error');
    }

    public function test_renegotiate_is_refused_once_the_contract_is_approved()
    {
        $c = $this->enquiry();
        $this->actingAs(User::find(1));
        $before = DB::table('sales')->where('sales_enquiry_id', $c->sale_enquiry_id)->count();

        $res = $this->post(route('moveNextStage'), [
            'enquiryid' => $c->sale_enquiry_id, 'workflow_id' => 106, 'action_key' => 'RNEG',
            'sales_lead_note_name' => 'test',
        ]);

        $res->assertSessionHas('error');
        $this->assertSame($before, DB::table('sales')->where('sales_enquiry_id', $c->sale_enquiry_id)->count());
    }
}
