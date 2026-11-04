-- Rent revisal: renewed contracts (renewal status 6) now show in the list (fix 2026-11-04).
-- OPTIONAL. Run ONLY if the AREs should NOT get one email per contract already in the 90-150 day window.
-- Run on live right after uploading RentRevisal.php and before the next 08:00 run.
-- It marks those contracts as "ARE already notified"; they still show in Rent revisal and on the ARE card.
-- Contracts that reach 150 days from tomorrow on are emailed as usual.
-- are_user_id = 1 and email_status = 'skipped' mark these rows as not really emailed.

BEGIN;

INSERT INTO tenant_rent_revisal_notices (tenant_contract_id, are_user_id, email_status, sent_at, created_at, updated_at)
SELECT c.id, 1, 'skipped', NULL, NOW(), NOW()
FROM tenant_contracts c
WHERE c.tenant_contract_status = 1
  AND c.tenant_renewal_termination_status = 6
  AND c.tenant_contract_valid_to_date::date BETWEEN CURRENT_DATE + 90 AND CURRENT_DATE + 150
  AND NOT EXISTS (SELECT 1 FROM tenant_rent_revisal_notices n WHERE n.tenant_contract_id = c.id)
  AND NOT EXISTS (SELECT 1 FROM tenant_rent_revisals r WHERE r.tenant_contract_id = c.id)
  AND NOT EXISTS (SELECT 1 FROM tenant_contracts x
                  WHERE x.tenant_contract_old_no = c.tenant_contract_no AND x.id <> c.id
                    AND x.tenant_renewal_termination_status <> 4);

-- check the row count printed above, then:
COMMIT;
