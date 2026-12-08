# Invoice amount in Persian words — 2.23.8

- Source amount: canonical invoice `total` stored in Rial.
- Display unit: current WBSJ ACC currency setting (`ریال` or `تومان`).
- Amount in words is recalculated at print/render time; it is not stored separately.
- For Toman display, a non-zero remainder of 1–9 Rials is written explicitly after the Toman amount.
- Coverage: 50 standard styles, the official 11-column form, and all nine custom reference layouts.
- Existing invoices and settings are read-only for this feature; no schema migration is required.
