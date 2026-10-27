<?php
/*
 * One-off: create tenants as customers in Dynamics AX (2026-10-27).
 * Uses exactly the same AX calls as contract approval (stage 108):
 *   Dynamics::TenantIsExitAxPushData('isTenantExistFunc', ...) and
 *   Dynamics::TenantAxPushData('AXTenant', ...).
 * No AX code is changed. PHP 7.3-compatible.
 *
 * Copy to the site root (C:\wamp64\www\Plms_new) and run from there:
 *   php ax_push_tenants_2026-10-27.php            -> check only (nothing sent)
 *   php ax_push_tenants_2026-10-27.php --push     -> create the missing ones
 * Delete the file afterwards.
 */

$codes = ['E102-5238', 'R102-6077']; // TAG2602396 Elham Ali Akbar Fahmideh Rad, TAG2602395 Rakesh Edupuganti

require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$push = in_array('--push', $argv);
echo $push ? "MODE: PUSH (creates missing customers in AX)\n\n" : "MODE: CHECK ONLY (nothing is sent to AX)\n\n";

foreach ($codes as $code) {
    $tenant = Modules\Sales\Entities\Tenant::where('tenant_code', $code)->first();
    if (!$tenant) {
        echo "$code: NOT FOUND in PLMS\n";
        continue;
    }
    echo "$code ({$tenant->tenant_name}, id {$tenant->id}): ";
    try {
        if (Dynamics::TenantIsExitAxPushData('isTenantExistFunc', $tenant)) {
            echo "already in AX - nothing to do\n";
            continue;
        }
        if (!$push) {
            echo "NOT in AX\n";
            continue;
        }
        Dynamics::TenantAxPushData('AXTenant', $tenant); // its return value is unreliable (compares with vendor_code)
        echo Dynamics::TenantIsExitAxPushData('isTenantExistFunc', $tenant)
            ? "CREATED in AX (confirmed)\n"
            : "sent, but AX still says it does not exist - check AX\n";
    } catch (\Throwable $e) {
        echo "AX ERROR: " . $e->getMessage() . "\n";
    }
}
