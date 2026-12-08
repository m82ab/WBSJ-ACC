# WBSJ ACC 1.4.0 — Release Notes

## Added

- Invoice line unit selection with stored unit ID, unit name, conversion factor and normalized base quantity.
- Integer-based quantity conversion to avoid floating-point arithmetic for unit normalization.
- Purchase stock receipts and weighted average cost calculations normalized to the product base unit.
- Sales stock issues and COGS calculations normalized to the product base unit.
- Automatic unit-price suggestion scaling when changing the invoice unit; manually overridden prices are preserved on subsequent unit changes.
- Recursive bundle expansion during sales stock posting, with cycle and maximum-depth protection.
- Purchase invoice serial capture and registration into the selected warehouse, linked to the source purchase invoice.
- Sales invoice serial capture, warehouse/status validation and invoice linkage, committed within the invoice transaction.
- Invoice form barcode scanning for primary and alternate product barcodes.
- Local SVG barcode label printing for EAN-13, EAN-8 and UPC-A, including checksum validation.
- Invoice detail display of invoice unit, normalized base quantity and entered serial numbers.

## Database migration

`dbDelta` adds the following fields without dropping existing invoice or serial records:

- `invoice_items.unit_id`
- `invoice_items.unit_name`
- `invoice_items.unit_factor`
- `invoice_items.base_quantity`
- `invoice_items.serial_numbers`
- `product_serials.purchase_invoice_id`
- `product_serials.sold_invoice_id`

Old invoice rows remain valid. If `base_quantity` is empty/zero, posting falls back to the original invoice quantity as base quantity.

## Test results in the build environment

- PHP syntax lint: all PHP files passed.
- JavaScript syntax check (`node --check`): passed.
- Product catalogue normalization smoke tests: 7 normalization cases and 8 method checks passed.
- Inventory quantity smoke tests: 8 passed.
- Unit conversion and barcode generation/checksum smoke tests: 11 passed.
- Source integration contract checks: 11 passed.
- ZIP integrity: verified after packaging.

## Not verified in this environment

- Installation and activation on a live WordPress/MySQL site.
- Database migration against an existing production database.
- Real scanner and physical printer behavior.
- Concurrent sales against a live InnoDB database.
- Full purchase/sales posting end-to-end with live WordPress database tables.

## Known scope limits

- Alternate-unit selection is integrated with purchase/sales invoices. Independent stock documents still accept base-unit quantities only.
- Barcode label generation currently supports EAN-13, EAN-8 and UPC-A. CODE128, QR and custom barcode formats are not rendered.
- Serial tracking is linked to purchase and sale invoices. Serial-aware sales returns and automatic warranty policy handling remain future work.
- Bundle component stock expansion is applied to sales posting; purchase posting of a preassembled bundle is not automatically decomposed into components.
