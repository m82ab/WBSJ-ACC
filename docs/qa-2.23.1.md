# WBSJ ACC 2.23.1 — Capability repair QA

## Root cause addressed
The previous release relied on the custom `wbsj_acc_manage_access` capability being present before WordPress registered the admin submenu. The access-page callback also required that custom capability even though its denial message explicitly said WordPress administrators were allowed. If the logged-in account's role capability cache or stored role grants were out of sync, WordPress blocked the page before the callback could explain or repair the mismatch.

## Changes
- Repair missing WBSJ ACC capabilities for the current authenticated administrator or assigned WBSJ ACC profile at the beginning of `admin_menu`, before WordPress checks submenu capabilities.
- Refresh the current user's role-capability cache only when a repair was required.
- Preserve explicit fine-grained overrides for sales, purchasing, finance, warehouse, accounting, and backup capabilities.
- Allow WordPress administrators (`manage_options`) to access WBSJ ACC pages, matching the existing role model in which administrators receive the complete WBSJ capability set.
- Keep the dedicated WBSJ ACC Manager role independent from WordPress `manage_options`.
- Register the access-management page with `read` at the WordPress menu layer and enforce the actual authorization in its callback and POST handlers. Unauthorized logged-in users still receive HTTP 403.
- Apply the same administrator fallback to the WBSJ ACC page guards and dashboard shortcut visibility.

## Tests
- Administrator missing-capability repair.
- WBSJ ACC Manager profile repair without WordPress administrator privileges.
- Ordinary editor remains without WBSJ capabilities.
- Explicit fine-grained sales overrides remain in force.
- Existing menu/callback alignment contract updated.
- PHP syntax and ZIP integrity checks.

## Data safety
No database tables, invoices, stock quantities, customer balances, or monetary values are changed. Only missing role capability grants for the authenticated privileged role may be restored.
