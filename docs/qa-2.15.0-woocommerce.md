# QA — WBSJ ACC 2.15.0 WooCommerce Bridge

## Automated checks
- PHP syntax validation for all plugin PHP files.
- WooCommerce bridge smoke test without WordPress/WooCommerce: optional no-op, currency conversion, unknown currency rejection, and hook contracts.
- Existing inventory, finance, idempotency, backup, Telegram and database smoke/contract tests.
- ZIP integrity validation.

## Integration behavior
- WooCommerce is not a required plugin. If inactive, the bridge registers no hooks, no admin submenu and no dependency notice.
- Products are mapped by WooCommerce product metadata and SKU; stock is mirrored only through the configured WBSJ warehouse.
- Paid orders are converted to issued WBSJ sale invoices, stock is deducted by the WBSJ invoice transaction, and the paid amount is recorded through the WBSJ payment service.
- Invoice and payment UUIDs prevent duplicate posting on repeated WooCommerce payment/status hooks.
- Failed posting is stored on the order and can be retried from WooCommerce order actions.

## Not verified in this build environment
- No live WordPress/WooCommerce database or payment gateway is connected in the build environment. Therefore product save hooks, HPOS order screens, actual payment callbacks, stock synchronization under concurrent checkout, and the selected treasury ledger require staging-site validation.
- WooCommerce refunds/returns, subscription renewals, third-party multi-currency conversion, and tax-authority submission are not included in this milestone.

## Recommended staging tests
1. Create a simple WooCommerce product with SKU, price, and managed stock; confirm one WBSJ product is created with the same SKU and price converted to Rial.
2. Edit the WooCommerce stock quantity manually; confirm a WBSJ count document updates the configured warehouse.
3. Pay a test order; confirm one issued WBSJ invoice, one payment, one stock deduction, and a matching WooCommerce stock quantity.
4. Trigger the payment-complete event again or retry the order action; confirm no duplicate invoice, payment, or stock movement.
5. Test a failed order, unpaid order, and cancelled unpaid order; confirm no issued invoice is created.
6. Test a variable product with shared stock and a variable product with individually managed variations.
7. Test a Toman (IRT) store and a Rial (IRR) store, then test explicit currency override for custom currency codes.
8. Disable WooCommerce; confirm WBSJ ACC continues without notices or fatal errors.

## Build checks recorded
- PHP files linted: 61
- PHP smoke/contract scripts passed: 43 / 43
- JavaScript syntax: passed
