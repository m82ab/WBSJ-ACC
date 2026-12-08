# WBSJ ACC 2.23.10 — Product stock entry QA

## Scope

- Product edit screen: per-warehouse stock display and stock adjustment form.
- Stock adjustment modes: add to current quantity (`receipt`) and set final counted quantity (`count`).
- Quantity input: whole numbers and up to three decimal places; Persian/Arabic digits and decimal separators are normalized.
- Quantity display: insignificant trailing zeros are removed in product stock lists, stock documents, reservations, stock summaries, stock ledgers, and bundle-capacity output.

## Data integrity

- No database schema migration or new business table.
- No direct stock-table update from the product-edit handler.
- Stock changes are routed through `WBSJ_ACC_Inventory::create_document()` and its existing transaction, movement ledger, reservation checks, and audit event.
- Existing invoices, stock records, settings, product records, and other modules are not rewritten.

## Verification

- PHP syntax: all 83 PHP files passed `php -l`.
- Test scripts: all 63 scripts under `tests/` passed.
- Quantity formatter cases: `25.000 → 25`, `25.500 → 25.5`, `25.125 → 25.125`, `0.000 → 0`, and `-0.500 → -0.5`.
- Contract checks: 11/11 passed.

## Manual site verification still required

- Confirm the current user's role has `wbsj_acc_manage_stock_documents` permission.
- Test an incoming stock quantity and a final counted quantity against a real active warehouse.
- Confirm the resulting stock document and movement appear in the stock ledger and activity LOG.
