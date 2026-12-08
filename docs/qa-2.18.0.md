# QA report — WBSJ ACC 2.18.0

## Scope
- Added a separate PDF-download action to the sales invoice detail page.
- Added PDF-download and print actions to standard and official invoice print pages.
- Signed invoice URLs, expiry validation, and noindex behavior remain unchanged.
- Download mode opens the browser-native print dialog after invoice fonts and image assets are ready. Users choose "Save as PDF" in the destination list.
- Added compact print mode toggle for standard and official invoice pages. It defaults on for invoices with up to eight line items.
- Added conservative one-page scaling for short invoices only. Scaling is not applied below 78%; longer invoices are allowed to paginate.
- Official invoice blank rows are reduced dynamically for shorter invoices.

## Automated checks
- PHP syntax: 65/65 files passed.
- PHP contract/smoke tests: 47/47 passed.
- Inline invoice print JavaScript: both standard and official scripts passed `node --check`.
- ZIP integrity: checked at release packaging.

## Not covered by automated checks
- No real WordPress database or browser-based end-to-end test was run against the user's live website.
- No server-side PDF rendering library is bundled. The "Download PDF" action uses the browser's native print-to-PDF workflow and requires the user to confirm "Save as PDF".
- Exact one-page fit depends on the selected browser, printer/PDF driver, font availability, and page-size settings. The compact mode makes a best-effort fit for short invoices; it does not force long invoices onto one page or make text illegible.

## Data integrity
- No database tables or columns were added.
- No invoice, customer, product, inventory, payment, or accounting values were rewritten.
- Existing A4/A5 and portrait/landscape settings, logo, currency display, invoice templates, and WooCommerce integration were retained.
