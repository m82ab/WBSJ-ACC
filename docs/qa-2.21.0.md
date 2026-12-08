# WBSJ ACC 2.21.0 — QA report

## Scope
This release is an admin navigation and dashboard presentation update only.

## Changes verified
- Main WBSJ ACC sidebar is reduced to nine everyday entries: dashboard, invoices, new invoice, customers, products, warehouses, receipts/payments, reports, and settings.
- Twenty-two less-frequent submenu links are removed from the visible sidebar.
- Their WordPress submenu page registrations and callbacks are retained; dashboard cards link to their existing page slugs.
- Five collapsible dashboard categories are present: sales/contacts, inventory, finance/accounting, reports/projects, and settings/integrations.
- Each card is filtered by its capability. The invoices shortcut supports either sales-view or purchase-view capability.
- The WooCommerce card is conditional on WooCommerce and the WBSJ ACC integration class being available.
- Dashicons are explicitly enqueued and the cards have responsive layouts for desktop, tablet, and narrow screens.

## Validation
- PHP syntax: all 69 PHP files passed `php -l`.
- Automated PHP contract/smoke tests: 51 of 51 passed.
- ZIP archive integrity: CRC check passed.
- No database schema changes or data migrations were added.

## Deployment note
Take a database backup before replacing the plugin ZIP. After installation, sign in with administrator and at least one restricted WBSJ ACC role to verify that the dashboard only shows links permitted by each role.
