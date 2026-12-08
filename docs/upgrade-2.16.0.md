# Upgrade notes — WBSJ ACC 2.16.0

## Database migration
- The existing `sales_returns` table receives two additive columns: `tax_amount` and `adjustment_amount` (both unsigned integer Rials, default `0`).
- No new database table is introduced; the expected WBSJ ACC table count remains 46.
- Existing return records retain their original `amount`, `refundable_amount`, `refunded_amount`, journal references, and stock movements. New columns default to zero for legacy rows.
- The plugin version bump invokes the existing `WBSJ_ACC_Database::activate()` / `dbDelta()` upgrade path and re-verifies transactional InnoDB storage.
- No product prices, stock quantities, invoices, payments, customer balances, or historic monetary amounts are bulk-converted.

## WooCommerce refund integration
- The WooCommerce bridge remains optional and only registers its hooks when WooCommerce is active.
- Refund snapshots are captured before WooCommerce's stock-restock routine. After the refund is created, WBSJ compares the saved `_reduced_stock` and `_restock_refunded_items` metadata deltas before restoring inventory.
- If the snapshot is missing or cannot be read, WBSJ holds that refund for manual review instead of guessing whether stock should be returned.
- Gateway-confirmed refunds are posted as WBSJ refund outflows when the setting is enabled. Offline/manual WooCommerce refunds create a customer credit and are not represented as a bank withdrawal.

## Installation
1. Back up the WordPress database and plugin files.
2. Replace the previous `wbsj-acc` plugin directory with the package contents (do not delete database tables).
3. Activate the plugin; allow the additive database upgrade to complete.
4. Open WBSJ ACC → WooCommerce connection and verify product/order/refund settings.
5. Test with a staging order and a small partial refund before enabling the workflow for live sales.
