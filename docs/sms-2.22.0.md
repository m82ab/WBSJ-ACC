# WBSJ ACC 2.22.0 — MeliPayamak SMS integration

## Included
- Optional MeliPayamak integration; no warning or dependency if not configured.
- Username, API Key, sender line, optional provider-approved domain for link SMS.
- AES-256-GCM encrypted API Key storage, derived from the WordPress auth salt.
- Connection check through the documented REST `SendSMS/GetCredit` method.
- Real test-send action, with explicit warning that it consumes SMS credit.
- Editable templates for marketing, debt reminders, check due reminders, invoice links and payment receipts.
- Reminder lists for outstanding sales invoices and registered customer receivable checks due within 14 days or overdue.
- Customer marketing consent and global SMS opt-out fields. Existing customers default to no marketing consent.
- Campaign queue with per-recipient logs, batches of ten, manual queue processing and delivery-status lookup.
- Secure invoice short links: 192-bit random token, SHA-256 hash stored in database, expiry, revocation, noindex/no-cache, read-only rendering of issued sales invoices and per-token rate limiting.

## Provider API methods reviewed
Official MeliPayamak documentation:
- `SendSMS/GetCredit` — connection and credit check.
- `SendSMS/SendSMS` — one-recipient REST send.
- `SendSMS/GetDeliveries2` — delivery-status refresh.
- `SendWithDomain` — SOAP method for messages that contain a link, using a domain configured/authorized in the MeliPayamak panel.

The provider's REST examples use `username` and `password` fields; the documentation notes that API Key must be used instead of the account password. Accordingly, the plugin sends the API Key in the `password` field.

Provider documentation:
- https://www.melipayamak.com/api/getcredit/
- https://www.melipayamak.com/api/sendsimplesms2/
- https://www.melipayamak.com/api/getdelivery/
- https://www.melipayamak.com/api/sendwithdomain/
- https://www.melipayamak.com/api/get-patterns/

## Security decisions
- All outbound provider calls use fixed HTTPS endpoints, TLS verification, no redirects and bounded timeouts.
- The API Key is never shown again after saving and is not written to SMS logs.
- Campaign messages are sent only to customers whose marketing-consent flag is enabled; marketing text adds `لغو11`.
- A separate opt-out flag suppresses all SMS types.
- Campaign recipients are capped at 1,000 per campaign and processed in batches of ten.
- Each recipient is sent in a separate request; ambiguous `sending` records are not automatically resent to avoid duplicate charges.
- Invoice short-link tokens are random and only their SHA-256 hashes are stored in the link table; the SMS audit log redacts the bearer token. Links expire (1–30 days), can be revoked, and reveal only an issued sales invoice. The public route is read-only, rate-limited and marked noindex/no-referrer.
- No arbitrary callback URL or API endpoint can be configured from the admin UI.

## Important boundaries
- A connection check validates credentials/credit; it does not prove that the sender line is approved for every message type. The optional test-send action checks actual sending.
- SendWithDomain returns `1` for acceptance rather than a delivery record ID; delivery lookup is therefore available for REST SendSMS records that return a RecId, but not for SendWithDomain.
- Link SMS may require MeliPayamak to authorize the sender line and the domain. The plugin uses `SendWithDomain` when a domain is configured; provider approval is external.
- The current WBSJ ACC schema does not contain a separate installment schedule table. The reminder page therefore targets outstanding issued sales invoices and registered customer receivable checks; it does not claim to know installment dates that have not been recorded.
- The short link opens the existing print-ready invoice view. The customer can use the browser's print/save-as-PDF function; this module does not add a server-side PDF rendering engine.
- WordPress salts must remain stable. If the auth salt is rotated, re-enter the API Key to re-encrypt it.
- A live connection test requires the site's MeliPayamak username, API Key, sender line, server outbound HTTPS access and any IP whitelist configured in the provider panel.
