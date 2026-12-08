# QA — WBSJ ACC 2.19.0

## Scope
- Customer profile date-range exports with Jalali/Gregorian date normalization.
- Combined activity statement, goods-only report, and receipts/refunds-only report.
- Combined opening/closing customer balance calculation includes issued sales, posted returns, incoming payments, and refund outflows.
- Item-level sales and return details are linked to original invoice/return references.
- Read-only export endpoint requires the customer-management capability and a WordPress nonce.
- A4 landscape print view includes company logo and business identity; print waits for fonts and image assets before opening the browser dialog. Browser-native Save as PDF is used; no server-side PDF library is claimed.

## Automated checks
- PHP syntax: 67/67 PHP files passed.
- 49 smoke/contract test scripts were executed, including three runtime modes (combined, goods-only, payments-only); 229 explicit PASS assertions were recorded and no FAIL output was produced.
- Runtime renderer smoke tests verified customer identity, company logo, date range, print-to-PDF control, item rows, receipts, refunds, and opening/closing balance arithmetic using fixture data.

## Data integrity
- No database tables or columns were added.
- No financial, inventory, customer, invoice, payment, return, or refund records are written or modified by export.
- Only issued invoices and posted sales returns are included; draft and void invoices are excluded.

## Manual verification still required
- Test the three export modes with a customer having multiple invoices, partial payments, returns, and refunds.
- Verify Jalali and Gregorian date ranges on the live WordPress site.
- Verify browser print-to-PDF output with the active Persian font and logo.
- No live production database or browser test was performed during this build.
