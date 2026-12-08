# QA — WBSJ ACC 2.14.1

## Static checks
- PHP syntax lint across all plugin PHP files.
- JavaScript syntax check for admin media picker and template gallery.
- ZIP integrity test.
- Contract tests for template count, official form structure, logo settings, print selectors, and retained A4/A5 handling.

## Scope of verification
Static and contract checks are performed in the build environment. The plugin has not been installed against the user's live WordPress site or live MySQL database in this build session. Browser print appearance, Media Library upload, and Telegram delivery require confirmation on the live WordPress installation.

## Data integrity
No migration updates, SQL writes, price conversion, invoice updates, stock changes, or financial ledger modifications are introduced by this release. Template and logo preferences are stored in the existing `wbsj_acc_settings` option only.

## 2.14.1 logo-upload fix
- Media modal is enqueued using the explicit `page=wbsj-acc-settings` slug and the admin script declares `media-editor` as a dependency.
- Logo picker click handler is bound even if `wp.media` is unavailable; in that case it reports the issue and opens the direct file input.
- Settings form uses multipart encoding; uploaded images are inserted into the WordPress Media Library and their attachment ID is saved.
- Server validates upload permission, PHP upload status, and that the resulting attachment is an image. Invalid non-image uploads are deleted.
- Browser preview is provided before saving.
- Live Media Library modal and actual hosting upload limits still require confirmation on the target WordPress site.
