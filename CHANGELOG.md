## 2.23.14 — Print-only layout and pagination correction
- Corrected print media behavior across standard, official and reference invoice layouts without changing screen styling or template design.
- Restricted responsive/mobile breakpoints to screen media so narrow print-preview viewports no longer collapse invoice grids or summaries.
- Normalized printed page geometry to the selected A4/A5 size and portrait/landscape orientation, with explicit printable-width handling and repeating table headers.
- Reworked print fitting to measure both page width and height, after document assets settle, and apply scaling only to print output for compact invoices that can remain legible on one page.
- Preserved multi-page flow for invoices that cannot reasonably fit on one page; no invoice values, stock, accounting logic, database schema, or on-screen appearance changed.

## 2.23.13 — Adaptive one-page invoice printing
- Improved print fitting for short invoices in both standard and official invoice layouts; compact invoices with up to eight line items now automatically scale to the printable page height instead of refusing to fit when the required reduction exceeds the previous threshold.
- Removed unused blank handwriting rows from the official form only in compact print mode; actual invoice rows and all financial values remain unchanged.
- Kept longer invoices on their existing multi-page flow and preserved A4/A5, portrait/landscape, invoice templates, signatures, totals, and the existing print/PDF workflow.
- No database schema, invoice data, stock, accounting, or business logic changes.

## 2.23.11 — Enforced cashier purchase-price confidentiality
- Added a server-side hard-deny rule preventing the WBSJ ACC Cashier profile from viewing product purchase prices, even when the same WordPress user also has another role or an administrator/manager fallback.
- Applied the restriction consistently to product edit forms, purchase-price history, inventory cost columns, invoice product metadata, import previews, product import preservation, and Telegram product lookup.
- Locked the purchase-price capability in the cashier role-permissions screen and reject attempts to grant it through a forged or stale role override; existing cashier overrides are cleaned during capability refresh.
- Preserved purchase-price data and all inventory/accounting calculations; this change affects visibility only and introduces no database schema changes.

## 2.23.10 — Product-level warehouse stock entry and clean quantity display
- Added a stock-management panel to each product's edit screen for users with stock-document permissions.
- Added warehouse selection and two explicit modes: add a quantity to current stock, or set the warehouse's final counted quantity.
- Product-level stock changes are posted through the existing inventory-document transaction and immutable stock-movement ledger; no direct stock-table update or schema change was introduced.
- Accepted whole and decimal quantities up to three decimal places, including Persian and Arabic numerals and decimal separators.
- Removed insignificant trailing zeros from stock quantities throughout product lists, stock documents, reservations, stock summaries, stock ledgers, and bundle-capacity displays.
- Existing invoices, product data, warehouse balances, settings, and other features remain unchanged.

## 2.23.9
- Added a centralized activity LOG page with search by keyword, event, object and date range.
- Reused the existing `audit_logs` table; no new business tables or schema migration were introduced.
- Added configurable retention by age and maximum record count with scheduled cleanup.
- Added encrypted Discord webhook configuration, webhook validation and test delivery.
- Added database-only, database+Discord, and Discord-only audit storage modes.
- Routed existing service audit events through the new logger and added warehouse update logging.
- Added dedicated view/manage capabilities and a dashboard shortcut.

## 2.23.8 — Automatic invoice amount in Persian words
- Added automatic Persian amount-in-words output to all 50 standard invoice styles, the official invoice form, and all nine custom reference invoice layouts.
- The written amount is generated from the final invoice total after discounts, tax, and shipping; it updates automatically whenever the invoice total changes.
- The wording follows the configured display currency (Rial or Toman). A fractional Toman is represented exactly by its Rial remainder rather than rounded away.
- Replaced the old empty QR-template placeholder and removed a hard-coded sample amount from the green summary template.
- No database schema, stored invoice, setting, inventory, or accounting data is changed.

## 2.23.2 — WordPress menu capability compatibility
- Added an early `user_has_cap` compatibility filter so WordPress administrator capability fallbacks are applied before submenu authorization, including the suppliers page.
- Granted the dedicated WBSJ ACC Manager role plugin capabilities without granting WordPress `manage_options`.
- Kept ordinary WBSJ ACC profiles and WordPress roles isolated from privilege escalation.
- Preserved page-level `require_cap()` authorization checks.
- No database schema or financial/inventory data changes.

## 2.23.1 — Runtime capability repair and administrator access hotfix
- Repaired missing WBSJ ACC capabilities for the current authenticated WordPress administrator or assigned WBSJ ACC profile before admin submenu registration; ordinary WordPress users do not receive elevated permissions.
- Added capability-cache refresh after a repair and preserved explicit fine-grained role overrides when rebuilding WBSJ profile capabilities.
- Allowed WordPress administrators with `manage_options` to use the access-management page, matching the page's stated administrator policy; the dedicated WBSJ ACC Manager role continues to work without `manage_options`.
- Aligned all WBSJ ACC page guards and dashboard shortcut visibility with a shared authorization helper; `manage_options` is accepted only as the WordPress administrator-level fallback.
- Added runtime tests for administrator repair, WBSJ manager repair, non-privileged user isolation, and fine-grained overrides.
- No financial data, inventory, invoices, or database tables are modified.

## 2.23.0 — Capability alignment and WBSJ manager access
- Fixed WordPress "Sorry, you are not allowed to access this page" errors caused by submenu capabilities not matching the capabilities enforced by the corresponding page callbacks.
- Added derived page capabilities for invoice viewing/creation, product viewing, payments, expenses, reports, and treasury; each is synchronized from the underlying fine-grained role permissions.
- Aligned submenu and dashboard shortcut capabilities with the actual page guards for invoices, new invoices, products, payments, expenses, reports, accounting ledgers, treasury, checks, and access management.
- Added `wbsj_acc_manage_access` to the dedicated WBSJ ACC Manager role so it can manage WBSJ ACC roles and permissions without receiving WordPress `manage_options` or broader site administration privileges.
- Updated role-permission saves to refresh derived capabilities immediately, so changed role settings take effect without waiting for another plugin update.
- Preserved administrator access and kept sensitive WordPress-level operations, such as database storage repair, restricted to WordPress administrators.
- No database tables or financial records are changed; the version migration only refreshes role capabilities.

## 2.22.0 — Secure MeliPayamak SMS integration
- Added an optional SMS section with MeliPayamak username, API Key, sender line, optional provider-authorized domain, connection/credit test, and paid test-send action. The plugin remains quiet when no SMS credentials are configured.
- Added AES-256-GCM encrypted API Key storage and fixed HTTPS provider requests with TLS verification, bounded timeouts, disabled redirects, and no secret values in logs.
- Added editable Persian templates for marketing campaigns, outstanding invoice reminders, due-check reminders, invoice short links, and payment receipts.
- Added customer marketing-consent and global SMS opt-out fields; existing customers are not automatically enrolled in marketing. Campaigns only target opted-in customers and include `لغو11`.
- Added queued campaign processing in small batches, per-recipient audit logs, delivery-status lookup where a provider RecId is returned, and no automatic retry for ambiguous network outcomes.
- Added short invoice URLs using 192-bit random bearer tokens; only SHA-256 token hashes are stored, raw tokens are redacted from SMS logs, links expire and can be revoked, and public access is read-only, noindex, no-cache, rate-limited, and restricted to issued sales invoices.
- Added SMS invoice-send action to invoice details and a dashboard shortcut. Invoice links use MeliPayamak SendWithDomain when a provider-authorized domain is configured.
- Added debt and registered customer receivable-check reminder lists. A separate installment schedule is not present in the current accounting schema, so the module does not invent installment dates.
- Added three InnoDB tables and safe customer-consent column migrations. Existing invoices, prices, balances and stock are not rewritten.

## 2.21.0 — Compact navigation and categorized dashboard
- Reduced the visible WBSJ ACC sidebar to the daily workflow: dashboard, invoices, new invoice, customers, products, warehouses, payments, reports, and settings.
- Kept less-frequent tools registered and directly accessible while removing their individual sidebar entries; they are now discoverable from categorized dashboard shortcuts.
- Added permission-aware dashboard groups for sales/contacts, inventory, finance/accounting, reports/projects, and settings/integrations.
- Added responsive shortcut cards with Dashicons, descriptions, keyboard focus states, and collapsible categories; users only see links for capabilities they hold.
- WooCommerce shortcut is displayed only when WooCommerce and the WBSJ ACC integration class are available.
- No database schema changes, data migrations, or changes to invoices, balances, stock, or accounting records.

## 2.20.0 — Service invoices, manual-item confirmation, and live searchable selectors
- Added a dedicated "فاکتور خدمات" section for installer/service-provider labor bills, using supplier records and supplier-payable accounting.
- Service invoices do not require a warehouse and never create stock movements; their line amounts post as service expense and supplier payable, and payments are recorded as outgoing payments.
- Included service invoices in supplier balances, payable summaries, project costs, payment selection, dashboard KPIs, and signed print/PDF views.
- Manual invoice lines are now stored as invoice snapshots with product_id=0; saving a draft no longer silently creates a product record.
- Before a sales invoice is finalized, a custom confirmation dialog asks per manual line whether it should be added to the product catalog or remain only on that invoice. Catalog entries created by this choice start without a fabricated stock quantity or stock tracking; stock must be entered separately through an opening-stock/stock document.
- Added live searchable comboboxes for customer/supplier and product/service selectors, including Persian character normalization, keyboard navigation, and viewport-layer dropdowns that are not clipped by the invoice table.
- No database schema changes, no conversion of historical monetary values, and no rewriting of prior invoices or inventory balances.

## 2.19.0 — Customer date-range statements and exports
- Added date-range statement exports inside each customer financial profile, accepting Jalali or Gregorian dates.
- Added three customer-facing report modes: combined statement, delivered/sold items only, and receipts/refunds only.
- Combined statements include opening balance, period sales, posted sales returns, receipts, refunds, and closing balance; calculations are based on transaction dates and issued/posted records only.
- Item reports list invoice number/date, product, quantity, unit, unit price, line discount, and line total; posted returned items are shown separately with disposition.
- Payment reports list customer receipts and refunds separately, including method, reference, linked invoice/return, and transaction date.
- Added a print-friendly A4 document with company logo and identity; PDF saving uses the browser print dialog and does not claim to create a server-side PDF.
- Export is read-only and permission/nonce protected; no database schema changes or financial/inventory writes were introduced.

## 2.18.0 — Invoice PDF download workflow and print-page optimization
- Added a dedicated "دانلود فاکتور PDF" action beside invoice preview/print on the sales invoice detail screen.
- Added matching PDF-download actions to standard and official invoice print views; the signed download link opens the browser's native print dialog so users can choose "Save as PDF" without exposing invoice data through a public endpoint.
- Added an automatic print trigger for signed download links and waits for web fonts and invoice images/logos before opening the print dialog.
- Added a user-controllable compact / one-page print mode for standard and official invoices; it defaults on for invoices with up to eight line items and can be retained when paper/orientation settings are applied.
- Added conservative page-fit scaling in the browser print layout for short invoices; invoices that cannot fit at 78% scale or larger are not forcibly shrunk and continue across pages naturally.
- Optimized the official 11-column form with dynamic blank rows (4/6/8 based on item count) and compact print spacing for short invoices.
- Retained A4/A5, portrait/landscape, invoice templates, logo display, signed-link expiry, and all stored financial values; no database schema changes or monetary rewrites.

## 2.17.0 — WooCommerce order lifecycle and coupon audit
- Added terminal-order reconciliation for cancelled and refunded WooCommerce orders, with clear order statuses and de-duplicated order notes.
- Paid orders cancelled after invoice issuance are not silently voided: WBSJ keeps the issued invoice, receipt and stock ledger intact until an explicit WooCommerce Refund is processed and synchronized.
- Orders cancelled/refunded before invoice issuance are marked without creating an invoice, payment, or stock movement.
- Full and partial refund states are distinguished; full refund status is considered recorded only when each WooCommerce Refund has a corresponding WBSJ return document state.
- Blocked retry invoice issuance for orders that remain in WooCommerce cancelled/refunded states; reopening an order to a paid status clears only the lifecycle review marker and does not mutate prior accounting documents.
- Captured coupon codes, coupon discount totals and discount-tax totals in WooCommerce order metadata and WBSJ invoice notes for audit visibility. These are informational snapshots only; discounts are not subtracted twice because WooCommerce line totals already include them.
- Added Persian lifecycle status labels and coupon details to the WooCommerce order admin panel.
- No database tables or columns were added; no historical invoices, payments, stock quantities, or product prices were rewritten.
- WooCommerce remains optional and no hooks are registered when it is inactive.

# Changelog

## 2.16.0 — WooCommerce returns and refunds
- Added automatic synchronization of WooCommerce refunds into WBSJ ACC sales-return documents, using the original order-to-invoice item mapping.
- Added partial-quantity returns, line-net overrides, returned tax allocation to the tax-payable ledger, and shipping/fee refund adjustments.
- Captured pre-refund stock metadata and verified WooCommerce's post-refund `_reduced_stock` / `_restock_refunded_items` deltas; WBSJ stock is restored only for quantities WooCommerce actually restocked, and the resulting WBSJ stock is pushed back to linked WooCommerce products.
- Added gateway-confirmed refund outflows to WBSJ ACC, with treasury selection inherited from the original order payment when no override is configured; manual WooCommerce refunds remain customer credit until settled.
- Added idempotency markers for WooCommerce refund-to-return and refund-payment posting, refund status/error metadata, order notes, and an order-action retry workflow.
- Added tax and adjustment columns to sales-return records; the schema upgrade is additive and retains existing return rows.
- WooCommerce remains optional; no dependency notice or integration hooks are registered when inactive.
- No existing product prices, stock quantities, invoices, payments, or customer balances are bulk-converted or rewritten.

## 2.15.0
- Added optional WooCommerce integration, loaded only when WooCommerce is active.
- Added product and variation mapping to WBSJ ACC catalogue using WooCommerce product metadata and SKU matching.
- Added manual bulk synchronization for existing WooCommerce products and stock into a selected WBSJ warehouse.
- Added paid-order to sales-invoice workflow with customer matching, order-line snapshots, tax/discount/shipping reconciliation, stock deduction, and payment posting.
- Added idempotent order/invoice/payment identifiers, order notes, sync status, and a manual retry order action.
- Added WBSJ-to-WooCommerce stock synchronization after invoice and inventory-document postings.
- Added optional WooCommerce settings for warehouse, treasury account, and Rial/Toman currency interpretation.
- WooCommerce remains optional; no install notice or integration hooks are registered when it is inactive.
- No new database tables or bulk monetary migrations.


## 2.14.1 — Company logo upload reliability fix
- Fixed the silent no-op in the company logo picker: the picker button now always has a click handler and reports a clear fallback message if WordPress Media is unavailable.
- Enqueued the WordPress Media modal on the exact settings page and made the admin script depend on the media editor script to guarantee load order.
- Added direct image-file upload as a fallback in the settings form (PNG/JPG/GIF/WebP), saved into the WordPress Media Library and stored by attachment ID.
- Added server-side upload capability, upload-error, and image-attachment validation; invalid non-image attachments are removed and existing settings are not overwritten on upload failure.
- Added live local preview and explicit save guidance; no invoice, inventory, customer, or financial data is changed.

## 2.14.0
- Expanded the invoice design library to 50 selectable original template presets while retaining the existing 10 styles.
- Added a dedicated Persian "فاکتور رسمی" print layout based on the user's supplied sample, including seller/buyer identity panels, 11-column item grid, totals, payment status, notes, and signature/stamp areas.
- Added a searchable visual template gallery in settings and a template selector in the signed invoice print view.
- Added company logo selection through the WordPress Media Library; the attachment ID is stored in settings and logo rendering uses aspect-ratio-preserving standard print bounds (small/medium/large).
- Applied logo branding to standard and official invoice layouts; retained A4/A5 and portrait/landscape controls.
- Preserved canonical Rial storage and did not modify existing monetary records.

## 2.13.2
- Added a selectable Rial/Toman display unit in settings.
- Kept Rial as the canonical storage unit; no existing product prices, invoices, payments, balances, or accounting records are multiplied or rewritten.
- Added one-time migration to set the legacy forced display unit to Rial for existing installations.
- Converted money values consistently in product forms, invoices, customers, finance, stock documents, reports, exports, invoice print views, and Telegram.
- Converted new Toman inputs to Rials at the input boundary; explicit Rial/Toman suffixes are honored in product imports.
- Product CSV exports include the selected unit on price values for safe round-tripping.

# Changelog

## 2.13.1 — Database schema hotfix

- Fixed the `bank_statement_lines` CREATE TABLE definition by removing a trailing comma that caused MySQL/MariaDB to reject table creation.
- Added an explicit expected-table inventory to transactional-storage verification so missing plugin tables are named in the admin notice instead of reporting only a table-count mismatch.
- Version bump forces the normal WordPress plugin schema-upgrade path to run `dbDelta()` again and create the missing table; existing financial and inventory tables are not dropped or recreated.
- Existing invoice paper-size features (A4/A5 and portrait/landscape) remain unchanged.

## 2.13.0 — A4/A5 invoice paper formats

- Added A4 and A5 paper-size settings for all ten invoice themes.
- Added portrait and landscape page orientation controls, with A4 portrait as the default.
- Added a paper-size and orientation selector to the signed invoice print page so each invoice can be printed in A4 or A5 without changing the saved default.
- Added page-aware preview dimensions, print margins, and compact A5 table/layout rules to improve fit and readability.
- Kept the existing signed-link verification and invoice data access checks unchanged; paper-format query parameters do not grant access to invoice data.
- PDF output remains browser-based Print / Save as PDF; server-side binary PDF generation and direct PDF attachment to Telegram are not included.

## 2.12.0 — Customer ledgers, manual invoice lines and invoice presentation

- Added manual customer/supplier entry when creating an invoice; the entered party is saved as a contact and linked to the invoice.
- Added manual invoice item name and unit fields. Manual lines are stored as non-stock service catalog records so historical invoice rows retain a stable product reference and do not deduct physical stock.
- Added customer search by name, company and phone; customer lists rank highest receivables first and include a debtors-only filter.
- Added a customer financial file with issued invoice numbers/dates, totals, payments, balances and computed credit surplus.
- Added product search by name, SKU and barcode.
- Added safe product archival from the active inventory list; archival is blocked while physical stock or active reservations remain, and all historical references are preserved.
- Added deletion of draft invoices only. Issued invoices remain protected from physical deletion to preserve accounting and stock audit trails.
- Added ten invoice presentation themes, configurable font family and text size, seller identity fields, and buyer identity/contact fields to the printable A4 invoice.
- Added a signed invoice print link in invoice details and a manual Telegram action that queues the secure print link for linked accounts with invoice notifications enabled.
- Extended Telegram invoice workflows to create a new customer when a search has no match and to add a manually named, unit-priced non-stock line when a product search has no match.
- Added Telegram `/customer` and `/productsearch` workflows for customer balances/invoice history and warehouse stock lookup.
- Added Telegram `/deletedraft` and `/archiveproduct` confirmation workflows with role checks and stock/reservation safeguards.
- PDF delivery remains browser-based Print / Save as PDF; a binary PDF file is not generated server-side or attached directly to Telegram in this release.

## 2.11.0 — Operational alerts, group delivery and queue recovery

- Added daily low-stock alerts using the product minimum-stock threshold and a per-product daily de-duplication cursor.
- Added reminders for received/payable checks that are due or overdue, with a configurable look-ahead window and per-check daily de-duplication.
- Added recurring overdue-receivable reminders for issued sales invoices with outstanding balances. The age threshold is measured from invoice date because invoices do not store a separate due date; reminders are repeated at most weekly per invoice.
- Added per-linked-user preferences for low-stock, check-due and overdue-debt notifications.
- Added admin-configured outbound group destinations (up to 10 negative Telegram chat IDs) and independent group notification preferences.
- Added daily management report delivery to configured groups.
- Added `/lowstock`, `/checks` and `/overdue` Telegram reports with WordPress capability checks.
- Added Bot API/Webhook health diagnostics and a WordPress admin action to run them.
- Added per-message retry controls for failed outbox rows.
- Added admin configuration for alert time, check look-ahead days and overdue invoice age.
- Added de-duplication columns to existing products, checks, invoices and telegram_users tables; no new database table is introduced.
- Inbound group messages remain blocked; configured groups are outbound-only destinations.
- Direct PDF file attachment is not included; the existing signed print page and browser Save as PDF workflow remain available.

## 2.10.0 — Telegram notifications and scheduled delivery

- Added per-linked-user preferences for invoice, payment, expense, stock-adjustment and daily-summary notifications.
- Added post-commit domain events in the core service layer for invoice issue, payment, expense and stock adjustment.
- Added queued Telegram delivery using the existing `telegram_outbox` table.
- Added a five-minute outbox worker, bounded retries with exponential backoff, and recovery of stale `sending` rows.
- Added daily management report scheduling in the WordPress site timezone.
- Added per-user report time and a daily send cursor to the existing `telegram_users` table.
- Added admin controls to manage notification preferences for each linked Telegram account.
- Added cron cleanup on plugin deactivation.
- Telegram delivery failures do not roll back accounting operations.

## 2.9.0 — Telegram operational workflows

- Added role-filtered Telegram actions for sales invoice drafts, customer receipts, expenses, and stock adjustments.
- Added multi-step, 30-minute Telegram sessions with `/cancel`, candidate-ID validation, Persian/Arabic digit normalization, and confirmation previews.
- Added a sales invoice draft workflow using the existing core `save_invoice()` service, then a separate explicit confirmation using `issue_invoice()`.
- Added a separate permission check for invoice issuance; a user who can create but cannot issue leaves the invoice as a draft.
- Added a receipt workflow limited to issued sales invoices with outstanding balances, using `add_payment()` and the core invoice balance validation.
- Added an expense workflow using `add_expense()` and the existing cash/bank treasury controls.
- Added a stock-adjustment workflow using `adjust_stock()`, with warehouse, direction, quantity, and reason.
- Set the linked WordPress user as the current request user before invoking core services so creator attribution and audit logs retain the actual user ID.
- Added request UUID idempotency to invoice draft creation and stock adjustment, backed by nullable unique request keys on invoices and stock documents.
- Added signed, expiring invoice print pages for Telegram-created sales invoices. The page can be printed or saved as PDF by the recipient's browser; no binary PDF is generated or uploaded by the bot.
- Updated the Telegram administration page and command catalog to document the operational workflows and permissions.

## 2.8.0 — Telegram management reports

- Added a Persian reply-keyboard menu with report options filtered by the linked WordPress user's capabilities.
- Added daily and current-month management summaries using the existing WBSJ ACC reporting service.
- Added current inventory valuation, slow-moving stock summary, and products at or below their configured minimum stock.
- Added customer receivables ranking using the existing party-balance report; the response explicitly notes that invoice `due` is current rather than historical.
- Added top-selling products for the trailing 30-day window using the existing product-performance report.
- Registered the bot's slash commands with Telegram after successful webhook registration.
- Revalidated the linked WordPress account's base WBSJ ACC access on each message and checked each report permission at execution time.
- Financial overview reports are restricted to users with report/finance permissions; sales-only accounts do not receive cash, profit, expense, or receivable totals.
- No write operations are exposed through Telegram in this release.

## 2.7.0 — Telegram foundation

- Added the Telegram integration foundation as a native WBSJ ACC module.
- Added dedicated tables for linked Telegram identities, one-time link codes, sessions, webhook update idempotency, audit logs, and the outbound message queue.
- Added encrypted Bot Token storage using AES-256-GCM and WordPress authentication salts as key material.
- Added Telegram `getMe`, `setWebhook`, and `deleteWebhook` integration with HTTPS enforcement and Telegram Secret Token verification.
- Added a private-chat-only webhook handler, update de-duplication, basic rate limiting, one-time account linking, and revocation.
- Added an administration page for connection settings, webhook control, account linking, linked-user review, and Telegram event logs.
- Financial commands, inventory operations, scheduled reports, notification dispatch, and AI assistant functions are not enabled in this release.

## 2.6.0

- Added a transactional fiscal year-end workflow with a pre-close preview.
- Added closing journals that zero revenue and expense balances into retained earnings.
- Added opening journals that carry forward asset, liability, and equity balances to the next fiscal period.
- Required the next open accounting period to start exactly one day after the closing period.
- Added pre-close journal-balance validation and duplicate closing-entry protection.
- Stored closing/opening journal entry IDs and year-end processing status on accounting periods.
- Excluded year-end closing entries from period profit-and-loss reporting.
- Updated balance-sheet accumulated profit to include only activity after the latest completed year-end.
- Added a dedicated retained earnings account (code 3100) to the default chart of accounts.

## 2.5.0

- Added a non-destructive bank statement CSV preview and explicit commit step using a short-lived, user-bound WordPress transient.
- Added Persian/Arabic digit normalization, stable reference-based fingerprints, in-file duplicate detection, and compatibility checks for previously imported lines.
- Added bank statement import batches with source file SHA-256, statement period, source row numbers, row counts, and opening/closing balance reconciliation.
- Added closing-balance validation using opening balance + deposits - withdrawals; duplicate rows from earlier imports remain included in statement totals.
- Added bulk high-confidence automatic matching by bank account or import batch, while ambiguous and low-confidence candidates remain for human review.
- Added match reversal and unmatched-line corrections with before/after append-only audit logging; no underlying treasury transaction or journal entry is modified by reconciliation.
- Added reconciliation summary metrics, bank/status/date filters, recent batch history, and unmatched-lines CSV export with spreadsheet-formula injection protection.
- Added schema migrations for bank statement batch linkage and bank import metadata.
- Added compatibility for 2.3.0 and 2.4.0 backup archives after bank statement/import batch schema extensions.
- Added a visible recent reconciliation audit panel and preserved both operational `audit_logs` and backup `backup_logs` as append-only histories during restore.
- Added bank reconciliation preview logic and source-contract tests.

## 2.4.0

- Added S3-compatible object storage using AWS Signature Version 4.
- Added single-request uploads and multipart upload for large backup files.
- Added path-style and virtual-hosted-style S3 addressing.
- Added SFTP transport with password or SSH public/private key authentication.
- Added mandatory SHA-256 SSH host-key fingerprint pinning (OpenSSH base64 or 64-character hexadecimal form).
- Added AES-256-GCM encryption for stored remote credentials; secrets are never rendered back into the admin form.
- Added scheduled automatic remote upload and manual upload/retry for existing backups.
- Added provider configuration snapshots to each backup record without storing credentials in those snapshots.
- Added remote archive verification, SHA-256 comparison, and direct remote restore.
- Added remote object deletion and coordinated local/remote retention behavior.
- Added compatibility for 2.3.0 backup archives after the backup-log schema extension.
- Preserved current remote connection credentials when restoring a 2.3.0 archive.
- Fixed restore behavior to keep backup audit history append-only and reschedule WP-Cron after restoring backup settings.
- Added S3 signing, multipart, encrypted-settings, credential-preservation, and remote-storage contract tests.

## 2.3.0

- Added encrypted, plugin-scoped database backup and restore in WordPress Admin.
- Added AES-256-CBC chunk encryption with HMAC-SHA256 authentication and PBKDF2 key derivation.
- Added a consistent REPEATABLE READ database snapshot for all WBSJ ACC tables.
- Included approved WBSJ ACC settings and role-capability overrides in the archive.
- Added integrity verification for archive authentication, gzip stream, table set, column schema, and row structure.
- Restricted restore to WordPress administrators and required explicit confirmation.
- Added a mandatory pre-restore safety backup and transactional table replacement with rollback on insert failure.
- Added daily WP-Cron backups, retention settings, and pruning after successful scheduled backups.
- Added backup audit records, download controls, verification, deletion, and restore history.
- Stored backup archives outside the public document root; backup creation fails closed when a private writable path is unavailable.
- Added a dedicated backup-management capability to the WBSJ ACC manager role and role permission matrix.
- Added cryptographic round-trip and tamper-detection smoke tests.

## 2.2.0

- Added an incremental migration that converts every WBSJ ACC-owned table to InnoDB and verifies the resulting storage engine.
- Added a persistent storage-readiness status, throttled retry for failed conversions, and a WordPress admin warning.
- Blocked WBSJ ACC write actions when transactional storage cannot be verified.
- Added checked transaction begin/commit helpers across invoice, payment, expense, product, inventory, finance, operations, catalogue and bulk-import workflows.
- Added a row-locked yearly invoice sequence table to prevent concurrent invoice-number collisions and preserve historical numbering.
- Locked draft invoice headers during edit and issuance to prevent concurrent edit/issue races.
- Checked invoice-line replacement, stock-row seeding, purchase unit-cost updates, and transaction commit outcomes.
- Applied checked transaction boundaries to stock-document posting and stock reservations.
- Added unique request keys and payload fingerprints to payments and expenses to make repeated form submissions idempotent.
- Changed manual stock adjustments to create a formal stock document, document line and linked movement in the same transaction.
- Added replay detection and conflicting-payload rejection for reused payment/expense request tokens.
- Preserved the existing seven-role permission matrix and purchase-cost protections from 2.1.0.

## 2.1.0

- Added granular role capabilities for sales, purchasing, finance, inventory, accounting, cost visibility, profit visibility, and exports.
- Added a WordPress-administrator-only role permission matrix with nonce and capability validation.
- Persisted role capability overrides across future plugin migrations.
- Restricted invoice lists, invoice details, draft creation/editing, and finalization by invoice type and operation.
- Masked dashboard KPIs and invoice lists according to the user's data-visibility permissions.
- Separated payment/expense entry from access to transaction history.
- Added invoice-type checks to payment submission to prevent cross-module payment actions.
- Hid purchase cost from unauthorized product forms, invoice-form DOM attributes, and advanced price history.
- Preserved existing purchase prices when unauthorized users edit or bulk-import products.
- Hid average/unit purchase costs from unauthorized stock-ledger users and ignored forged unit-cost values in stock-document submissions.
- Restricted product export to users authorized to export data and view purchase prices.
- Restricted accounting, check, treasury, and report access to their relevant granular capabilities.
- Removed legacy broad catalog/report grants from sales and project-manager roles during migration.
- Kept the entire accounting interface inside WordPress Admin; no public-facing routes were introduced.

## 2.0.0

- Added seven dedicated WBSJ ACC roles: system manager, accountant, sales operator, purchasing operator, warehouse manager, project manager and cashier.
- Added a role assignment screen restricted to WordPress administrators.
- Separated payment-entry and expense-entry permissions so cashiers can receive payments without being granted expense or general finance access.
- Role assignment preserves each user's existing WordPress roles and replaces only WBSJ ACC-specific roles.
- Prevented changing the plugin role of WordPress administrators through the role assignment screen.
- Added an audit log entry for every role assignment.
- Roles grant only the selected WBSJ ACC capabilities; they do not grant WordPress site administration privileges.
- Existing administrator capabilities are retained and extended with the current WBSJ ACC capability set.
- Existing users and financial data are retained; roles are created/updated during the normal plugin version migration.

# Changelog

## 1.5.0

- Expanded the chart of accounts with parent-child hierarchy, four account levels, account nature, normal balance and active status.
- Added balanced manual journal posting with integer monetary arithmetic, account validation, period-date checks and transaction rollback on failure.
- Added journal list, trial balance, account ledger and a preliminary financial summary for assets, liabilities, equity, income, expenses and cash movement.
- Added multiple cash and bank accounts linked to chart-of-account subaccounts, with opening-balance journal entries.
- Added cash/bank deposits, withdrawals and internal transfers; transfers are posted as balance-sheet movements rather than income or expense.
- Added row locking and available-balance checks for treasury withdrawals, transfers, supplier payments and expenses routed to a selected treasury account.
- Added treasury movement history and linked existing invoice payments and expenses to an optional cash/bank account.
- Added encrypted storage for newly entered bank account numbers and IBANs using authenticated AES-256-GCM with an installation-derived key; plaintext columns are left empty for new records.
- Added received and payable check registration with double-entry recognition, optional invoice linkage, invoice-balance updates, clearing entries, bounced/void reversal entries and status history in the audit log. Reversals restore linked invoice balances and reverse both cheque recognition and settlement entries.
- Added fiscal-period creation, overlap validation, period locking, and protection against posting journalized operations outside an open period once periods have been defined.
- Added accounting, treasury, checks and fiscal-period capabilities for administrators.
- Added schema migrations for chart hierarchy, treasury accounts, treasury movements, checks and accounting periods; existing rows are retained.
- Added finance source-contract smoke tests. Live WordPress/MySQL transaction, permission and race-condition tests remain required before production use.

## 1.4.0

- Applied alternate-unit conversion to invoice quantities using integer arithmetic; each invoice line retains its entered quantity, selected unit, conversion factor and normalized base quantity.
- Purchase inventory receipts and weighted-average unit costs now use normalized base quantities; sales stock issues and cost-of-goods calculations use the same base-unit quantities.
- Added bundle expansion during sales stock posting. Revenue remains on the bundle invoice line while component stock and cost are processed from the bundle definition, including nested bundles with cycle/depth protection.
- Added serial-number capture on purchase and sales invoice lines. Purchase posting registers serials into the selected warehouse and links the source purchase invoice; sales posting validates availability, assigns serials to the invoice and changes their lifecycle status inside the invoice transaction.
- Added sold-invoice linkage to serial records for warranty and sales traceability.
- Added invoice-form barcode scanning support using primary and alternate barcodes, with product resolution from the loaded active catalogue. Suggested prices are scaled by the selected unit factor and update when the unit changes unless the operator has manually overridden the price.
- Added print-ready EAN-13, EAN-8 and UPC-A barcode labels generated locally as SVG; unsupported barcode symbologies are rejected with a clear message rather than printed as fake bars.
- Added invoice detail display of entered unit, normalized base quantity and associated serial numbers.
- Added schema migration for invoice unit metadata, normalized quantities, serial input and sold-invoice linkage without removing prior records.
- Added standalone conversion and barcode checksum/render smoke tests.

## 1.3.0

- Added hierarchical product categories with parent-child relationships and assignment from the product editor.
- Added per-product alternate units with conversion factors to the product base unit and purchase/sale availability flags.
- Added multiple product barcodes with barcode-type metadata, unique barcode enforcement and optional primary barcode synchronization.
- Added structured technical attributes for electrical and lighting products, including wattage, voltage, current, color temperature, light color, IP rating, CRI, beam angle, dimming, material, dimensions and weight.
- Added product serial registration with warehouse association, lifecycle status and calculated warranty end dates.
- Added product bundle definitions with component quantities; bundle products are marked non-stock-tracked to avoid treating a bundle as an independent physical item.
- Added product price history for manual product creation/edits and CSV/XLS/XLSX product imports.
- Added product editing from the product list and links to each product's advanced catalogue profile.
- Added versioned database tables and the catalogue management capability without deleting existing product, inventory or financial records.
- At 1.3.0, alternate-unit conversion, bundle stock deduction and serial-to-invoice integration were catalogue definitions only; these functions are implemented in 1.4.0.


## 1.2.0

- Added transactional stock documents: receipts, issues, inter-warehouse transfers, physical counts, waste and damaged-goods write-offs.
- Added document headers and line items with unique document numbers, source/destination warehouses, operator attribution and immutable movement references.
- Added physical inventory count reconciliation, including explicit zero counts and signed variance movements.
- Added multi-warehouse transfer processing with source and destination stock updates inside one database transaction.
- Added stock reservations with customer association, expiry date, partial fulfilment, release history and available-to-sell calculations.
- Integrated customer reservations into sales invoice stock validation and automatic reservation fulfilment when a matching customer's sale is posted.
- Protected reserved inventory from manual issues, transfers, waste/damage write-offs, stock counts and exact-stock imports.
- Added stock overview with physical, reserved and available quantities, plus a filtered stock ledger.
- Added row-level locking and stable product/warehouse lock ordering for inventory operations.
- Added new database tables through the existing versioned dbDelta migration path; existing financial and inventory records are preserved.


## 1.1.0

- Added product import from CSV and XLSX, with legacy XLS conversion when PhpSpreadsheet or LibreOffice is available.
- Added Persian header detection and manual column mapping.
- Added import preview, row validation, duplicate detection, and configurable skip/update behavior.
- Added inventory synchronization, additive inventory import, and immutable stock movement history for imported quantities.
- Added import batch history and row-level error details.
- Added Excel-compatible UTF-8 CSV export by selected warehouse.
- Expanded product fields for alternate description, category, brand, model, notes, partner/wholesale prices, tax metadata, and unlimited-stock behavior.
- Added an Excel/CSV import template and migration for existing installations.

## 1.0.0

- Initial WBSJ ACC administration interface.
- Customer and supplier records.
- Product and warehouse setup.
- Draft and posted sales/purchase invoices.
- Optional stock deduction on posted sales invoices.
- Stock receipt on posted purchases for stock-tracked products.
- Stock adjustment history.
- Invoice-linked payments and expense recording.
- Double-entry journal foundation for supported operations.
- Admin capability checks, nonces and audit logging.

## 1.6.0
- توسعه پرونده تجاری مشتریان و تأمین‌کنندگان: شرکت، تلفن ثابت، کد پستی، گروه، سقف اعتبار، تخفیف اختصاصی و اطلاعات بانکی.
- امکان ویرایش پرونده اشخاص و مشاهده خلاصه مجموع فاکتورها، پرداخت‌ها و مانده.
- ثبت برگشت جزئی خرید و فروش با کنترل مقدار برگشتی، گردش انبار و سند حسابداری متوازن.
- اصلاح بهای تمام‌شده و موجودی در برگشت فروش کالاهای سالمی که قبلاً از انبار کسر شده‌اند.
- ایجاد پروژه و ثبت هزینه، دستمزد، درآمد و مصرف کالا از انبار با سند حسابداری.
- ورود صورت‌حساب بانکی از CSV و تطبیق خودکار یکتای گردش‌ها با تراکنش خزانه.
- افزودن مجوزهای اختصاصی برگشت، پروژه و تطبیق بانکی.

## 1.7.0
- بازطراحی گزارش‌های مدیریتی با هشت گزارش تخصصی: خلاصه، سود و زیان، ترازنامه، جریان وجوه نقد، عملکرد کالا، سود فاکتور، مانده اشخاص و ارزش موجودی.
- محاسبه صورت سود و زیان و ترازنامه بر پایه اسناد حسابداری قطعی و کدینگ حساب‌ها.
- افزودن شاخص نقدینگی، سود حسابداری و ارزش موجودی به داشبورد.
- اتصال گردش انبار به ردیف فاکتور با فیلد source_item_id برای انتساب بهای تمام‌شده کالا و اجزای کالای ترکیبی.
- پشتیبانی از تاریخ شمسی و میلادی در فیلتر گزارش‌ها.
- خروجی XLSX در صورت فعال بودن ZipArchive و CSV سازگار با Excel به‌عنوان مسیر جایگزین؛ چاپ گزارش برای ذخیره به PDF از مرورگر.
- شناسایی کالاهای موجود بدون گردش در ۹۰ روز گذشته.

## 1.8.0
- تکمیل چرخه سریال و گارانتی: اتصال سریال به ردیف دقیق فاکتور خرید و فروش، ثبت تاریخچه رویدادها و شروع گارانتی از تاریخ فروش.
- افزودن مدت گارانتی پیش‌فرض به پرونده کالا؛ سریال‌های ورودی از فاکتور خرید این مقدار را دریافت می‌کنند.
- افزودن انتخاب سریال‌های مشخص در برگشت از خرید و فروش و تغییر کنترل‌شده وضعیت آن‌ها.
- پشتیبانی از برگشت سالم کالای ترکیبی با بازگشت اجزای واقعی بسته به انبار، ثبت گردش و بهای تمام‌شده جزءبه‌جزء.
- ثبت جزئیات اجزای برگشتی برای ممیزی و گزارش سود کالا.
- تفکیک برگشت خرید از موجودی و برگشت اقلام بدون کنترل موجودی در سند حسابداری.
- افزودن استرداد وجه به مشتری از حساب صندوق/بانک با کنترل سقف قابل استرداد، سند حسابداری مستقل و ثبت گردش خزانه برای تطبیق بانکی.
- حفظ اطلاعات نسخه‌های قبلی و افزودن migration برای ستون‌ها و جداول جدید.


## 1.9.0
- افزودن اتصال قطعی فاکتورهای خرید و فروش به پروژه از طریق ستون project_id و migration سازگار با داده‌های قبلی.
- افزودن دریافت و پرداخت مستقیم پروژه از صندوق یا بانک، با محدودیت سقف مطالبات/هزینه‌های ثبت‌شده، سند حسابداری و گردش خزانه در یک تراکنش.
- افزودن داشبورد مالی پروژه و گزارش مستقل سودآوری پروژه‌ها شامل درآمد، دریافت‌شده، مطالبات، هزینه مستقیم، پرداخت هزینه، سود، حاشیه سود، مصرف بودجه و جریان نقدی.
- تفکیک تدارکات فاکتورهای خرید از هزینه مصرف‌شده پروژه برای جلوگیری از دوباره‌شماری موجودی و مواد.
- ارتقای تطبیق بانکی: پشتیبانی از تاریخ شمسی، ارقام فارسی، جهت‌های فارسی و انگلیسی، جداکننده CSV کاما/سمی‌کالن و عنوان ستون فارسی؛ لحاظ کردن برگشت فروش و استرداد وجه در گزارش سودآوری پروژه.
- جلوگیری از ورود مجدد ردیف‌های صورت‌حساب با fingerprint یکتا و گزارش تعداد ردیف‌های تکراری.
- ارائه پیشنهاد تطبیق بر اساس مبلغ، جهت، فاصله تاریخ، شماره مرجع و شباهت شرح؛ تأیید دستی و محدودیت اطمینان برای تطبیق خودکار.
- یکپارچه‌سازی ورود تاریخ شمسی یا میلادی در فرم‌های فاکتور، پرداخت، هزینه، چک، خزانه، سند حسابداری، دوره مالی، پروژه، سریال و برگشت؛ ذخیره تاریخ‌ها در دیتابیس همچنان میلادی است.

## 2.23.7
- بازسازی دقیق‌تر قالب اختصاصی تصویر ۱: سربرگ، دو بخش مشخصات فروشنده و خریدار، جدول ۱۱ ستونه با ردیف شماره ستون‌ها، شرایط فروش، توضیحات، اطلاعات حساب بانکی فعال و کادر امضا.
- تعیین پیش‌فرض A4 و جهت صفحه متناسب با هر یک از ۹ قالب مرجع؛ انتخاب دستی کاربر همچنان اولویت دارد.
- اطلاعات بانکی فقط از حساب‌های بانکی فعال موجود در خزانه خوانده می‌شود و هیچ شماره یا داده نمونه‌ای ساخته نمی‌شود.
- سایر امکانات و قالب‌ها بدون تغییر باقی مانده‌اند.
