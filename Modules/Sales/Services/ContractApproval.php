<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\Log;
use Modules\Masters\Entities\Unit;
use Modules\Sales\Entities\SalesEnquiry;
use Modules\Sales\Entities\Tenant;
use Modules\Sales\Entities\TenantContract;

/**
 * Final approval of a renting enquiry (stage 108): contract approved, tenant
 * active, unit occupied - then the tenant goes to Dynamics AX.
 *
 * AX used to be called between "contract approved" and "tenant active", with no
 * error handling, so an AX failure left an approved contract with an Inactive
 * tenant and no stage-history row (TAG2600830, user 26/10/2026). The PLMS side
 * now finishes first; an AX failure is logged and reported back.
 * PHP 7.1-compatible (live runs PHP 7.3).
 */
class ContractApproval
{
    /**
     * @return array ['is_revoke' => bool, 'direct' => bool, 'ax_error' => string|null]
     */
    public static function approve($enquiryId)
    {
        TenantContract::where('sale_enquiry_id', '=', $enquiryId)->update([
            'work_flow_processes_code' => 108, 'tenant_contract_status' => 1, 'is_direct_contract_pending' => 1,
        ]);
        SalesEnquiry::where('id', $enquiryId)->update(['work_flow_processes_code' => 108]);

        $result = ['is_revoke' => false, 'direct' => false, 'ax_error' => null];
        foreach (TenantContract::where('sale_enquiry_id', '=', $enquiryId)->where('tenant_contract_status', '=', 1)->get() as $contract) {
            Tenant::where('id', $contract->tenant_id)->update(['tenant_status' => 1]);
            Unit::where('id', $contract->unit_id)->update(['unit_vaccant_status' => 1]);
            if ($contract->tenant_contract_is_revoke == 1) {
                TenantContract::where('sale_enquiry_id', '=', $enquiryId)->where('tenant_contract_is_revoke', '=', 1)
                    ->update(['tenant_contract_is_revoke' => 2]);
                $result['is_revoke'] = true;
            } elseif ($contract->tennat_contract_direct_indirect_status == 1) {
                $result['direct'] = true;
            }
        }

        $first = TenantContract::where('sale_enquiry_id', '=', $enquiryId)->first();
        if ($first && AX_ENABLE_DISABLE == 1) {
            $result['ax_error'] = self::pushTenantToAx(Tenant::where('id', $first->tenant_id)->first());
        }
        return $result;
    }

    /** Create the tenant as an AX customer if it is not there yet. @return string|null error message */
    private static function pushTenantToAx($tenant)
    {
        try {
            if (\Dynamics::TenantIsExitAxPushData('isTenantExistFunc', $tenant) == false
                && \Dynamics::TenantAxPushData('AXTenant', $tenant) == 'Error') {
                return 'Dynamics AX did not accept the tenant.';
            }
            return null;
        } catch (\Throwable $e) {
            Log::error('AX tenant push failed for tenant ' . ($tenant ? $tenant->id : '?') . ': ' . $e->getMessage());
            return 'Dynamics AX could not be reached: ' . mb_substr($e->getMessage(), 0, 150);
        }
    }
}
