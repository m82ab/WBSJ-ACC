# WBSJ ACC 2.23.0 — Capability alignment

## User-visible fixes
- Resolve page-denial errors caused by menu capabilities differing from the capability checks inside page callbacks.
- Give the WBSJ ACC Manager role access to the plugin's own role and permission manager, without granting WordPress `manage_options`.
- Keep WordPress administrator privileges required for site-wide operations.

## Capability mapping
- Invoice list: view sales OR view purchases.
- New invoice: create sales OR create purchases; the selected invoice type is still checked by the form.
- Products: view stock OR manage products.
- Payments: create payments OR view finance.
- Expenses: create expenses OR view finance.
- Reports: reports AND profit visibility.
- Treasury: finance visibility AND treasury access.
- Chart and journals: manage accounting.
- Trial balance: view accounting.
- Checks: manage checks.
- Access management: WBSJ ACC manager capability.

## Migration
The plugin version upgrade calls the existing role-capability refresh routine. It does not create or alter financial tables and does not rewrite invoices, balances, stock or customer data. Derived capabilities are recomputed from each role's current fine-grained permissions.

## Validation scope
Static PHP syntax checks and repository contract tests are run locally. A live WordPress user-role matrix test is still required on the customer's site, because actual user roles and any custom role-cap overrides are stored in that site's database.
