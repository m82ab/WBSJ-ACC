# WBSJ ACC 2.20.0 QA notes

## Scope
- Service invoices for installers/service providers.
- Manual invoice line confirmation before finalizing a sales invoice.
- Live searchable customer/supplier and product/service selectors.

## Accounting and inventory behavior
- Service invoices use supplier-side accounts and outgoing payments.
- Service invoices do not require a warehouse and do not write stock movements.
- Service invoice line totals are posted to service expense with the supplier payable credited.
- Manually typed sales lines are stored with `product_id=0` until the user decides during finalization.
- Choosing "add to product catalog" creates or links a catalog item without inventing opening stock. It is not treated as an opening stock receipt.
- Choosing "keep only on invoice" preserves the line snapshot without adding a product record.
- Programmatic integrations that issue manual lines without an admin dialog keep them invoice-only.

## UI behavior
- Added a dedicated service-invoice submenu and list.
- Added live search inputs for customer/supplier and product/service selectors.
- Dropdown result panels render in the viewport layer to avoid clipping by scrollable invoice tables.
- Added a per-line confirmation modal with explicit add/keep choices.

## Validation performed
- PHP syntax check across all plugin PHP files.
- JavaScript syntax check.
- Existing smoke/contract suite.
- New static contract test for service invoices, manual-line decisions, and live selectors.

## Environment limitation
- No live WordPress site, WooCommerce installation, production database, or browser session was available in the development container. End-to-end behavior must be confirmed on the user's staging site before production use.
