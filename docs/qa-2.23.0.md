# QA — WBSJ ACC 2.23.0

## Changes under test
- Capability alignment between `add_submenu_page()` and page callbacks.
- Dedicated `wbsj_acc_manage_access` capability for WBSJ ACC Manager.
- Derived capabilities recomputed after role permission changes.
- Dashboard shortcut visibility aligned with page access rules.

## Local validation results
- PHP syntax: 74/74 PHP files pass `php -l`.
- Contract and runtime tests: 55/55 scripts in `tests/*.php` pass, including 11 runtime capability checks.
- ZIP integrity: `ZipFile.testzip()` returns `None`.
- No new tables or financial schema changes.
- No financial or inventory data mutation; the upgrade refreshes WordPress role capabilities only.

## Deployment verification still required
On the target WordPress site, test at least:
1. Administrator.
2. WBSJ ACC Manager.
3. Sales-only role.
4. Purchasing-only role.
5. Warehouse-only role.
6. Accountant.
7. Cashier.
8. Project manager.

For each role, confirm that only permitted dashboard shortcuts appear and opening a permitted page does not return the WordPress access-denied screen. Also confirm that disallowed pages remain denied.
