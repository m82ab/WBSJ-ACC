# WBSJ ACC — Architecture Notes

## Runtime boundary

The plugin registers its pages only in the WordPress administration area. It does not register public shortcodes, public templates, anonymous AJAX actions, or public REST routes.

## Main components

- `wbsj-acc.php`: plugin bootstrap, constants, includes, activation hooks.
- `includes/class-database.php`: namespaced table naming, schema installation, initial accounts and default warehouse, administrator capabilities.
- `includes/class-services.php`: business operations, invoice posting, stock movements, journal posting, payments, expenses and audit events.
- `includes/class-finance.php`: chart of accounts, balanced manual journals, trial balance, ledgers, treasury accounts, cheque lifecycle, and fiscal-period controls.
- `includes/class-admin.php`: admin menus, forms, views, request handlers and capability checks.
- `admin/assets/`: isolated admin styling and small interaction helpers.

## Main data groups

- Contacts: `customers`, `suppliers`.
- Catalog: `products`.
- Inventory: `warehouses`, `stock`, `stock_movements`.
- Sales and purchases: `invoices`, `invoice_items`.
- Cash flow: `payments`, `expenses`.
- Double-entry ledger: `accounts`, `journal_entries`, `journal_lines`.
- Treasury: `cash_bank_accounts`, `treasury_transactions`.
- Cheques: `checks`, linked registration/settlement/reversal journal entries.
- Fiscal control: `accounting_periods`.
- Traceability: `audit_logs`.

All tables use the active WordPress database prefix plus `wbsj_acc_`.

## Supported posting flow

1. A sales or purchase invoice is first saved as a draft. Drafts do not change stock or create journal entries.
2. The user explicitly posts the invoice.
3. A sale optionally checks and decreases stock in the selected warehouse. A purchase increases stock for stock-tracked products.
4. A balanced journal entry is created in the same database transaction.
5. A payment locks the invoice row, checks the current remaining balance, records the payment and posts the corresponding journal entry in one transaction. If a treasury subaccount is selected, the payment is posted directly to its chart account and recorded in treasury history.
6. Expenses create an expense record and a balanced journal entry in one transaction; selected treasury withdrawals are checked against the current ledger balance.
7. Manual journals, cash/bank deposits, withdrawals and internal transfers use the finance ledger module. Internal transfers post a debit to the destination treasury account and a credit to the source account.
8. Cheque registration moves the party balance to the appropriate cheque control account; clearing posts the bank/cash leg. Bounced or void cheques are corrected with reversal entries and, where linked, the invoice balance is restored.
9. Once fiscal periods are defined, journalized operations must fall within an open period. Closing a period locks the period row and prevents further postings in that date range.

Monetary values are stored as integer Rial values. The display unit can be switched between Rial and Toman without rewriting stored amounts. Quantities use three decimal places. Quantity-to-money calculations use integer arithmetic after converting quantity to thousandths.

## Security controls

- Admin-only menu registration and `admin_post` handlers.
- Capability checks on page rendering and request handlers.
- WordPress nonces on write operations.
- Input sanitization and context-appropriate output escaping.
- Prepared SQL for user-supplied values.
- No anonymous endpoints or public financial data output.
- Database transactions for invoice posting, payment posting, expense posting and stock adjustment.
- Audit events for key writes.
- Newly entered bank account numbers and IBANs are stored as authenticated AES-256-GCM ciphertext using a key derived from the WordPress AUTH salt; changing salts requires a controlled data-key migration.

## Current boundaries

Version 1.5.0 adds operational chart-of-accounts, manual journals, trial balance, account ledger, multiple cash/bank accounts, treasury movements, cheque lifecycle with invoice linkage, and fiscal-period locks. The financial summary is a preliminary ledger-derived view; it is not yet a full statutory balance sheet, income statement or classified cash-flow statement. Fiscal-period closing currently locks posting dates but does not yet create year-end closing entries or transfer balances to a new year.

Still outside this release: bank statement reconciliation, cheque image/document attachments, formal year-end closing/opening entries, returns, full financial statement exports, Persian-calendar conversion, PDF/Excel report exports, Telegram, AI services, 2FA, automated backup/restore, tax integrations, advanced role management, and complete production integration testing.

## Product import and export (1.1.0)

- `includes/class-importer.php` handles CSV/XLSX parsing, legacy XLS conversion where a trusted local converter/library exists, header mapping, normalization, duplicate detection, preview storage and import transactions.
- `templates/product-import-template.xlsx` and `templates/product-import-template.csv` provide the supported column layout.
- `import_batches` stores batch summaries and row-level diagnostics.
- Imported quantities are never written directly without traceability. The importer calculates a signed difference and records it in `stock_movements` with the import batch as its reference.
- Empty stock cells are treated as "no change". Explicit zero is treated as a real quantity. The selected stock mode is either exact synchronization, addition, or no stock update.
- Legacy XLS requires PhpSpreadsheet or a local LibreOffice/soffice executable. CSV and XLSX have built-in readers.


## Inventory operations (1.2.0)

- `includes/class-inventory.php` owns transactional stock documents and reservations.
- `stock_documents` stores immutable document headers; `stock_document_items` stores the product quantities, signed inventory variance and unit cost.
- `stock_reservations` stores milli-unit reservation quantities, fulfilled quantities, party association, expiry and lifecycle state.
- Supported document types: receipt, issue, transfer, physical count, waste and damaged-goods write-off.
- Transfers lock source and destination stock rows in ascending warehouse order and update both warehouses in one transaction.
- Document lines are processed in ascending product ID order to reduce deadlock risk.
- Physical counts accept zero as a valid counted quantity and record only the signed difference as a stock movement.
- Outgoing documents cannot consume reserved quantities. Exact-stock imports cannot reduce physical stock below active reservations.
- Sales invoices calculate sellable stock as physical quantity less active reservations, adding back reservations belonging to the invoice customer. Matching customer reservations are fulfilled in the same invoice transaction.
- The inventory ledger is an operational quantity/cost trail. Accounting treatment for write-offs, damaged goods, consignment, and stock valuation adjustments remains a separate accounting module milestone.


## Advanced product catalogue (1.3.0)

- `includes/class-product-catalog.php` manages product categories, alternate units, additional barcodes, technical attributes, serials/warranty, bundle components and price history.
- New tables: `product_categories`, `product_units`, `product_barcodes`, `product_attributes`, `product_serials`, `product_bundle_items`, and `product_price_history`.
- The products table gains `category_id` and `is_bundle` fields through the existing `dbDelta` migration path.
- Price history is written for manual product creation/edits and import updates.
- Alternate units store a factor expressing how many base units are represented by one alternate unit. The current invoice and stock-document entry flows still use the base unit; conversion integration is a later milestone.
- Bundle components are recorded and nested bundles are rejected to prevent circular/recursive definitions. Bundle stock deduction from component products is not yet connected to invoice posting.
- Serial records track status and warranty dates, but automatic serial allocation/consumption during sales is not yet connected.
- Catalogue pages and write handlers are admin-only and protected by a dedicated WordPress capability and nonces.


## Version 1.3.0 verification boundaries

Automated checks included PHP syntax validation for all plugin PHP files, the existing inventory quantity smoke test, and a standalone product-catalog normalization/method smoke test. JavaScript syntax was checked with Node.js. The container used for this build does not have a WordPress installation or a MySQL PHP driver, so database migrations, wp-admin form submission, actual dbDelta behavior, and transactional operations were not integration-tested against a live WordPress/MySQL site.

Manual staging checks recommended after installation:

1. Create a parent category and a child category; assign a product to the child.
2. Edit a legacy product with a text-only category and confirm the old category label is preserved.
3. Add two alternate units and verify the stored factor is shown against the product base unit.
4. Add a primary and a secondary barcode; try to reuse a barcode on another product and confirm it is rejected.
5. Save electrical attributes and reload the page to confirm persistence.
6. Register serials with short and long month durations, including a start date at month-end; confirm the warranty end date is clamped to the target month's final day.
7. Change serial status and confirm the audit log entry is created without changing stock quantity.
8. Define a bundle with multiple components and verify theoretical capacity per warehouse against physical stock less active reservations.
9. Change each product price manually and through import; confirm only actual changes are added to price history.


## Optional WooCommerce bridge (2.15.0)

- WooCommerce is optional. The bridge initializes only when the WooCommerce plugin is active; no dependency warning or public endpoint is added when it is absent.
- WooCommerce products and variations are mapped to WBSJ ACC products through product post metadata and SKU matching. Variable products with shared parent stock use one parent inventory record; individually stock-managed variations use separate records.
- The selected WBSJ warehouse is the warehouse mirrored to WooCommerce. Initial and admin/REST product stock values are imported through immutable inventory count documents.
- A paid WooCommerce order is converted into one WBSJ ACC sale invoice. Customer records are matched by billing email and then phone. Order line descriptions/SKUs are snapshotted, taxes and the order total are reconciled, the invoice is issued with stock deduction, and the payment is posted to the configured treasury account (or default cash account).
- Order invoice/payment UUIDs and WooCommerce order metadata make retries idempotent. Failures are recorded as order notes and can be retried from WooCommerce order actions.
- WBSJ ACC invoice and inventory-document events push the selected warehouse stock back to linked WooCommerce products. Product stock reduction events from WooCommerce orders are deliberately not imported as manual stock counts, preventing a double deduction.
- Currency mapping supports automatic IRR (Rial) and IRT (Toman) detection, or an explicit Rial/Toman override. No foreign-exchange rate is guessed.
- This milestone does not yet automate WooCommerce refund/return reversal, subscription renewals, multi-currency conversion, or submission to the Iranian tax authority. These require explicit accounting and settlement rules.
