# Currency handling in WBSJ ACC 2.13.2

- The database's canonical monetary unit is Rial.
- Existing monetary records are not multiplied, divided, rewritten, or migrated.
- During the one-time 2.13.2 upgrade, the legacy forced display unit is set to Rial because existing stored values are already Rial.
- The Settings page offers Rial and Toman as display/input units.
- When Rial is selected, stored values are displayed as Rial.
- When Toman is selected, stored Rial values are displayed divided by 10.
- New amounts entered while Toman is selected are multiplied by 10 before storage.
- Explicit Rial/Toman suffixes in imported product-price cells take precedence over the current setting.
- Product CSV exports include the selected unit on price values for safe re-import.
- Bank-statement CSV amounts remain Rial because the source file represents bank ledger values; manual opening/closing balances use the selected unit.
- Telegram messages, invoice print views, reports, and account screens use the selected display unit.

Changing the setting only changes presentation and input conversion. It never rewrites existing prices, invoices, payments, customer balances, or accounting entries.
