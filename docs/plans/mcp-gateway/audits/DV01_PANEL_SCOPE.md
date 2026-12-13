# Audit — DV01-03 panel authorization and view composer scope

## Scope and expected behavior

The [contract](../CONTRACT.md#2-whatsapp-administration--dios-vivo) and [DV01-03](../phases/DV01_WHATSAPP_INTEGRATION.md#tasks) require enabled administrators to be authorized server-side, CSRF for browser mutations, and recent password confirmation for sensitive operations. [Execution rules](../EXECUTION.md#security-and-compatibility) require preserving unrelated HTTP and Blade behavior.

## Findings

### AUD-001 — The role mapping is an implementation choice

- **Status:** Confirmed documentation gap. `AppServiceProvider.php:42–47` defines the Gate using `is_enabled`, `trashed()`, and role IDs `[1, 2]`. The panel route enforces the Gate through middleware; the sidebar uses the same ability for visibility.
- Enabled status is explicit in the contract. The plan does not prescribe a Gate, an explicit soft-delete check, or the role IDs. `RolSeeder.php:19–27` creates the super admin and administrator roles in that order; the existing `User::isAdmin()` (`User.php:71–73`) checks only role `1`. `WhatsAppPanelTest.php:35–69` encodes access for both roles and denial for disabled and soft-deleted users; those assertions are implementation evidence, not approval of the mapping.
- Confirm which existing roles may operate the panel before accepting the policy. Keep server-side enforcement and verify direct access and menu visibility against the confirmed mapping.

### AUD-002 — The global composer has two undocumented exceptions

- **Status:** Confirmed scope gap. `AppServiceProvider.php:49–55` skips the wildcard composer for the WhatsApp panel and the shared `password.confirm` route. The plan requires recent confirmation for sensitive operations but does not prescribe either composer exception.
- `Business::getBusiness()` (`Business.php:20–27`) can insert an empty row when none exists. The exceptions avoid that side effect during rendering; the panel test asserts an empty `businesses` table after the GET. The route-based exception also affects password confirmation when reached from another flow.
- If the panel must avoid that write, keep the adjustment scoped to the panel unless a shared confirmation change is approved. Verify the panel GET and shared confirmation separately.

## Verification

Static documentation, code, and test inspection only. No runtime tests or changes to application code. DV01-03 remains unchecked.
