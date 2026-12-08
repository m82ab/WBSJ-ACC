# QA — WBSJ ACC 2.16.0 WooCommerce refunds and returns

## Implemented behavior
- WooCommerce remains optional. The bridge initializes only when WooCommerce is active.
- `woocommerce_create_refund` captures the explicit WooCommerce restock choice and the exact original order-item quantities selected for restocking.
- `woocommerce_order_refunded` maps refund line items to the original WooCommerce order items and their WBSJ invoice-item IDs, then creates one WBSJ sales-return document per WooCommerce refund.
- Partial item refunds are quantity-limited by the original WBSJ invoice line and by already-posted return quantities.
- Refund item net amounts and refunded tax are converted to canonical Rials using the order's stored currency mode. Shipping and fee refunds are posted as return adjustments.
- Returned tax debits the tax-payable ledger; the net return debits sales returns; the gross return credits customer receivables.
- WBSJ stock is restored only when the matching WooCommerce refund explicitly requested and WooCommerce's post-refund stock metadata confirms that restocking actually occurred. Non-restocked refunds create no stock-in movement.
- After return stock movements, the resulting WBSJ stock quantity is pushed back to linked WooCommerce products.
- Gateway-confirmed refunds are recorded as WBSJ cash/bank outflows. The original payment's treasury is reused when no treasury override is selected. Manual/offline WooCommerce refunds remain customer credit and are not falsely recorded as a bank withdrawal.
- Idempotency markers prevent duplicate WBSJ return documents and duplicate refund outflows on repeated WooCommerce events or retries.
- Refund errors are stored on the refund, noted on the parent order, and can be retried from WooCommerce order actions.
- New `tax_amount` and `adjustment_amount` fields are added to the existing `sales_returns` table using dbDelta; no new table is added.

## Safety conditions
- Refunds without mapped order/invoice line items, refunds with unmatched totals, and serial-tracked returns without mapped WBSJ serial IDs are stopped and marked for manual review.
- A refund's restock decision is not guessed. If the pre-refund snapshot is missing/failed, or WooCommerce did not actually update its restock metadata, WBSJ does not increase its stock and the refund is held for review when the snapshot cannot be trusted.
- If a gateway refund is confirmed but the WBSJ treasury balance is insufficient, the return document remains posted while the cash-out posting is marked as an error for retry/reconciliation. If pushing restored stock back to WooCommerce fails, the refund is also marked for retry; idempotency prevents a duplicate cash-out.
- Currency values are converted to canonical Rials; no existing monetary records are bulk-converted.

## Not verified in this build environment
- No live WordPress/WooCommerce database, HPOS order store, payment gateway, or stock-managed product is connected in this build environment.
- Actual `woocommerce_create_refund` and `woocommerce_order_refunded` execution, gateway refunds, WooCommerce stock restocking, and live WBSJ treasury balances require staging-site validation.
- Tax allocation uses the refund line's tax totals; unusual tax plugins that rewrite refund line totals or return tax data in a non-standard format may require an adapter.
- Serial-tracked products require WBSJ serial IDs to be copied into `_wbsj_acc_serial_ids` order-item metadata before automatic return can proceed.

## Recommended staging tests
1. Pay a test order with one stock-managed simple product; create a partial refund for one unit with Restock enabled; confirm one WBSJ return, one stock-in movement, and matching WooCommerce stock.
2. Repeat the same refund event/retry; confirm no duplicate return, refund payment, or stock movement.
3. Create a refund with Restock disabled; confirm WBSJ records the return but does not increase stock.
4. Refund a shipping or fee amount; confirm it is recorded as an adjustment and tax is posted to account 2100.
5. Create a gateway-confirmed refund; confirm WBSJ posts one treasury withdrawal using the original payment treasury or the configured override.
6. Create an offline/manual refund; confirm no cash withdrawal is posted and the customer credit remains available in the WBSJ returns page.
7. Test a partial refund followed by another partial refund; confirm cumulative returned quantity cannot exceed the original invoice quantity.
8. Test a serial-tracked item without serial mapping; confirm the integration stops safely and marks the refund for manual review.
9. Test a refund with amount/line mismatch; confirm no WBSJ return is posted and an actionable order note is added.
10. Disable WooCommerce; confirm WBSJ ACC continues without dependency notices or fatal errors.

## Build checks recorded
- PHP syntax validation for all 63 plugin/test PHP files.
- All 45 standalone smoke/contract tests passed, including WooCommerce hook, refund idempotency, and actual-restock delta checks.
- ZIP integrity validation.
- Live WooCommerce database, HPOS order store, payment gateway, and real stock synchronization were not available in the build environment.
