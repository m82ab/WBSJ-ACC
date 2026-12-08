# WBSJ ACC 2.14.0 — Invoice design library

## Template library

The plugin now exposes 50 original invoice style presets, including the 10 previous presets, plus a separate `official_form` layout based on the user's uploaded Persian invoice sample. The 50 style presets are original implementations informed by common print-design approaches such as minimal, editorial, high-contrast, colored header, sidebar, ruled table, striped table, framed, and premium styles. They are not downloaded third-party template files.

The settings screen contains:
- a searchable visual gallery;
- a canonical template select control;
- A4/A5 and portrait/landscape controls;
- the existing font and font-size controls.

The signed invoice print page can temporarily override the template using its `template` query parameter and toolbar select. It does not change the saved default.

## Official form

The dedicated `official_form` renderer follows the supplied sample's information hierarchy:
- serial number and invoice date;
- centered title "صورت‌حساب فروش کالا و خدمات";
- seller and buyer information panels;
- 11 columns for row number, product code, description, quantity, unit, unit price, gross line amount, discount, amount after discount, tax/charges, and amount including tax;
- invoice totals, payment status, notes, and seller/buyer signature and stamp areas.

Invoice-level discount and tax are allocated proportionally across rows for display only; totals continue to use the original invoice values from the database. Shipping is shown separately in the summary. No invoice or ledger data is changed by printing.

## Company logo

The settings screen stores a WordPress image attachment ID (`invoice_logo_id`) and a size preset (`invoice_logo_size`: small, medium, large). The original image aspect ratio is preserved using `object-fit: contain` and bounded print dimensions; the image is not stretched. The logo is included in regular and official invoice print views. If no image is selected, the logo area is omitted.

## Sources and design inspiration

The 50 preset styles are original code-based designs informed by invoice design references and visual conventions. Reference galleries reviewed during this iteration include:
- Canva's collection of 50 invoice design examples: https://www.canva.com/learn/invoice-design-with-samples/
- Canva's printable invoice template library: https://www.canva.com/invoice/templates/
- Dribbble's A4 invoice design gallery: https://dribbble.com/search/a4-invoice
- Behance invoice design collections: https://www.behance.net/search/projects/invoice%20design

Direct Pinterest search pages were not reliably accessible to the research interface in this session; no third-party Pinterest artwork has been copied into the plugin. The supplied sample image was used as the structural reference for the dedicated official form.
