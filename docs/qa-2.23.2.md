# WBSJ ACC 2.23.2 — WordPress menu capability compatibility

## Root cause
The 2.23.1 repair refreshed stored role capabilities, but WordPress can still evaluate a submenu's required custom capability against a stale or externally overridden role capability set before the page callback runs. The callback's `manage_options` fallback is too late when the core menu check blocks the request first. The suppliers page is a concrete example: its submenu requires `wbsj_acc_contacts`.

## Changes
- Register a high-priority (`99`) `user_has_cap` compatibility filter as soon as the plugin loads, before WordPress constructs admin menus.
- For WordPress administrators (`manage_options` or the built-in `administrator` role), expose the complete WBSJ ACC capability set to WordPress' menu/page capability resolver, matching the plugin's existing `user_can()` administrator fallback.
- For the dedicated `wbsj_acc_manager` role, expose WBSJ ACC capabilities only; do not grant `manage_options` or any WordPress site-administration privileges.
- Do not alter capabilities for sales, purchasing, warehouse, cashier, accountant, or ordinary WordPress roles.
- Existing page callbacks and `require_cap()` checks remain active. This does not bypass page-level authorization for non-privileged users.

## Validation
- PHP syntax checks for the modified plugin files.
- Runtime smoke test: administrator with missing plugin caps; WBSJ ACC manager without `manage_options`; ordinary sales role; non-privileged user.
- ZIP CRC validation.
- A live test on the customer's WordPress installation is still required because the active account's roles, multisite state, and third-party capability filters are site-specific.

## Data safety
No database tables or financial records are changed. The filter only affects the capability result for WordPress administrators and the dedicated WBSJ ACC Manager role.
