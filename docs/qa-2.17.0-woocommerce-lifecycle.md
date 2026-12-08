# QA — WBSJ ACC 2.17.0 WooCommerce lifecycle and coupon audit

## Implemented behavior
- The optional WooCommerce bridge registers `woocommerce_order_status_cancelled` and `woocommerce_order_status_refunded` lifecycle hooks only while WooCommerce is active.
- An order cancelled/refunded before a WBSJ invoice is linked is marked as terminal without creating an invoice, receipt, journal, or stock movement.
- An order cancelled after an invoice exists is not automatically voided and its receipt/stock are not silently reversed. The order is marked for review and the order note directs the operator to create a proper WooCommerce Refund.
- Fully refunded orders are distinguished from partial refunds; parent terminal state is re-evaluated after automatic and manual refund synchronization to account for WooCommerce hook ordering. A full refund is considered recorded in WBSJ only when all WooCommerce Refund objects have a corresponding WBSJ return state (`synced` or `return_posted`); otherwise the order remains pending sync.
- Retry invoice sync is blocked while the actual WooCommerce order status is `cancelled` or `refunded`.
- If an administrator intentionally reopens a terminal order to a paid/processing/completed status, the lifecycle marker is cleared; existing financial/stock records are not modified.
- Coupon codes, discount total, and discount-tax total are captured in order metadata and invoice notes. Coupon totals are informational; no second discount is applied to the WBSJ invoice.
- The order admin panel displays localized lifecycle status and coupon summary.

## Safety conditions
- No automatic stock restoration occurs merely because an order status changes to cancelled/refunded. Stock restoration follows the explicit WooCommerce Refund restock decision and the existing verified restock-delta logic.
- No automatic cash withdrawal or refund journal is created by a status transition. Only the existing Refund integration can post the relevant return and gateway-confirmed cash-out.
- Idempotent note hashes prevent repeated status hooks from spamming order notes.
- No new tables or columns are introduced; no historical financial or inventory data is rewritten.

## Standalone validation
- PHP syntax validation for all plugin/test PHP files.
- Contract test verifies terminal hooks, coupon audit fields, retry guard, and optional WooCommerce behavior.
- Lifecycle smoke test covers cancellation before invoice, cancellation after invoice, full/partial refund states, duplicate event note de-duplication, and reopening a paid order.
- Existing WooCommerce integration/refund tests are rerun.

## Requires staging validation
- Real WooCommerce status-transition hook ordering with HPOS enabled.
- Payment gateway partial/full refunds and refund retries.
- Admin cancellation followed by deliberate order reopening.
- Coupon stacking, fixed-cart, fixed-product, free-shipping, and tax-inclusive discount orders.
