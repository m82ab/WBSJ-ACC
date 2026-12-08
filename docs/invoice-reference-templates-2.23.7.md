# WBSJ ACC 2.23.7 — Reference invoice templates

- Baseline: WBSJ ACC 2.23.6.
- Only reference template 1 (`ref_official_classic`) received a visual/layout refinement in this release.
- Its layout now includes the numbered 11-column header, seller and buyer information blocks, proportional allocation of invoice discount/tax/shipping across line items, payment terms and notes, configured active treasury bank details, and signature blocks.
- A4 and orientation defaults are assigned per reference template on the server; explicit URL selections continue to override defaults.
- No unrelated feature, setting, database schema, permission, or existing template was removed.
- Bank account values are decrypted only for the signed invoice print response using the existing AES-256-GCM storage format.
