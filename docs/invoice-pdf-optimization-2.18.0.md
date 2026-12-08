# Invoice PDF download and print optimization — 2.18.0

## User-facing behavior
- The sales invoice detail page now exposes separate preview/print and PDF-download actions.
- The PDF-download action opens the existing signed invoice view with `download=1`. The page waits for fonts and image assets, then opens the browser print dialog.
- The user selects **Save as PDF / ذخیره به‌صورت PDF** in the browser's print destination. The page title contains the invoice number, which is used by browsers as the suggested PDF filename.

## Print optimization
- A visible **compact / one-page print mode** toggle is provided in both standard and official print views; it defaults on for invoices with up to eight line items and can be manually turned off or on.
- The print handler measures the rendered invoice in the selected paper/orientation and applies a conservative browser print `zoom` only when the invoice can fit at 78% scale or larger.
- If the invoice is too long to fit legibly, it is not forcibly shrunk; it flows onto subsequent pages.
- The official 11-column layout reduces blank rows according to the item count: 4 rows for up to 2 items, 6 rows for 3–5 items, and 8 rows for 6–8 items. For more than 8 items, no extra blank rows are added.
- Both A4/A5 and portrait/landscape are preserved.

## Security and data integrity
- The existing signed invoice URL and expiry checks remain in place.
- No new public invoice endpoint is added.
- No database tables or columns are added.
- No invoice, customer, product, inventory, payment, or accounting amounts are rewritten.

## PDF engine limitation
This release uses the browser's native print-to-PDF workflow. Browsers do not permit a web page to silently write a PDF file to the user's device; the user must confirm the destination in the print dialog. A bundled server-side PDF renderer is not included in this release.
