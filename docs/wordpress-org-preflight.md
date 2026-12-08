# WordPress.org submission preflight — WBSJ ACC 2.23.12

## Completed in this package

- Main plugin header and readme stable tag both identify version 2.23.12.
- `readme.txt` has a WordPress.org-compatible structure and a short description below 150 characters.
- GPL-2.0-or-later is declared in the main plugin header and readme; the full GPL-2 text is included as `LICENSE`.
- Optional external services and their data flows are disclosed in the readme.
- All PHP files pass the local PHP syntax check.
- All 64 bundled CLI smoke/contract tests pass.
- Test scripts are restricted to CLI execution.
- Application PHP modules, admin JavaScript, CSS, database schema, and business workflows were not functionally refactored in this packaging pass.

## Must be confirmed before submission

1. Confirm that `wbsj` is the exact WordPress.org account username for every listed contributor.
2. Run the official WordPress.org Plugin Check plugin against this ZIP on a clean WordPress installation and resolve all errors/warnings.
3. Test activation, upgrade from 2.23.11, deactivation, uninstall data retention, and the main invoice/inventory/finance flows on a disposable WordPress site.
4. Verify the bundled XLSX template and every other bundled asset is original or GPL-compatible and that any required attribution is present.
5. Confirm the current terms/privacy documentation for the chosen SMS provider and add its policy links if required by the provider/review team.
6. Add real screenshots to the readme only after capturing the current UI; no screenshots have been fabricated or included in this package.
7. WordPress.org approval is determined by the Plugin Review Team; packaging checks cannot guarantee acceptance.

## Compatibility note

The readme declares WordPress 7.1 as the latest stable tested branch available at packaging time and PHP 7.4 as the declared minimum. The automated checks here are static syntax checks and the included standalone contract/smoke tests; they are not a full live WordPress compatibility matrix.
