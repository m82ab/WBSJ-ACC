# WBSJ ACC Catalog and Invoice Operations

## Alternate units

Each product has a base unit. Additional units are defined per product with a positive `factor_to_base` and separate purchase/sale availability flags. Invoice lines retain the entered quantity and unit while also storing a normalized `base_quantity`.

Example: if one carton contains 12 pieces, set the carton factor to `12`. Buying 2 cartons stores 2 cartons on the invoice and receives 24 base pieces into stock. The purchase unit price is interpreted per selected invoice unit; the suggested sale/purchase price is scaled by the selected unit factor, and average inventory cost is normalized per base unit.

The conversion is applied when invoices are posted. Existing invoice lines with no stored conversion metadata fall back to their original quantity as base quantity.

## Barcode scanning

The invoice editor includes a barcode input. Scan a registered primary or alternate barcode and press Enter. The matching active product is placed into an available invoice line. The barcode scan input is admin-only and uses product data already loaded from the protected WordPress admin request.

## Bundle stock posting

When a sales invoice is posted with stock deduction enabled, bundle lines are expanded to their component products for stock and cost processing. The invoice revenue remains on the bundle product line. Nested bundle definitions are expanded with a depth limit and cycle detection. Component quantities are interpreted in component base units.

## Serial numbers

Enter one serial number per line in the serial field on an invoice line.

- On purchase posting, serials are registered as `in_stock` in the selected warehouse and linked to the source purchase invoice.
- On sale posting with stock deduction enabled, each serial must exist for the same product, be `in_stock`, and belong to the selected warehouse or be unassigned to a warehouse.
- The number of serials must equal the normalized base-unit quantity, which must be a whole number.
- Sold serials are marked `sold` and linked to the sales invoice.
- Serial entry on a sale with stock deduction disabled is rejected.

Purchase-created serials start with zero warranty months; warranty duration can be maintained in the serial catalogue. The purchase invoice date is stored as the warranty start date.

## Barcode label printing

The admin menu includes a barcode label page. This build generates scannable EAN-13, EAN-8 and UPC-A SVG symbols locally. Barcode check digits are validated. CODE128, QR and custom values are not falsely rendered as EAN symbols and currently show an unsupported-format message.
