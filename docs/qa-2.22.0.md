# QA — WBSJ ACC 2.22.0

- PHP syntax lint: 72 PHP files passed `php -l`.
- Automated checks: all 53 smoke, contract and runtime test files passed.
- New SMS static contracts: 24 checks passed.
- New SMS runtime smoke: AES-256-GCM encrypt/decrypt round-trip, Iranian mobile normalization, GetCredit JSON parsing, REST SendSMS response parsing, SendWithDomain success/rejection code parsing, and HTTPS/TLS request options passed using mocked provider responses.
- Database schema: 49 expected plugin tables match 49 declared `dbDelta` schemas; three new InnoDB tables are included in the canonical table list.
- Customer consent migration: adds `sms_marketing_consent` and `sms_opt_out` with safe defaults; existing customers are not automatically enrolled in marketing.
- Live provider verification is intentionally not claimed: no customer MeliPayamak credentials, approved sender line or provider-authorized link domain were available in the development environment.
- Before production sending, save credentials, run GetCredit connection check, send one real test SMS, then test one opted-in recipient and one invoice share link.
