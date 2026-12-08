# WBSJ ACC Telegram Foundation — 2.7.0

## Included

- Encrypted Bot Token storage (AES-256-GCM).
- `getMe`, `setWebhook`, and `deleteWebhook` API operations.
- HTTPS-only webhook registration.
- Verification of `X-Telegram-Bot-Api-Secret-Token` before processing updates.
- Private-chat-only interaction.
- Duplicate `update_id` rejection.
- One-time linking codes, ten-minute expiry, single-use claim, and WordPress-user association.
- Linked-user revocation and administrative event log.
- Dedicated data tables for users, link codes, sessions, logs, updates, and outbox.

## Setup

1. Update WBSJ ACC to 2.7.0 and open **WBSJ ACC → اتصال تلگرام**.
2. Paste the Bot Token created with BotFather and save it. The token is encrypted and never rendered back into the form.
3. Click **آزمایش ارتباط** and confirm the bot username is returned.
4. Confirm the WordPress site uses HTTPS, then click **فعال‌سازی Webhook**.
5. Generate a one-time link code for a WordPress user who already has `wbsj_acc_access` or `manage_options`.
6. In the Telegram private chat, send `/start`, then `/link CODE`.
7. Confirm the linked identity and its numeric Telegram User ID in the administration page.

## Security notes

- A Telegram username is descriptive only; numeric Telegram User ID is the identity key.
- Group chats are rejected; only private chats are processed.
- The webhook endpoint is public by design but rejects requests without the configured Telegram Secret Token.
- Rotating the Bot Token disables the stored webhook state; register the webhook again for the new bot.
- Link codes are stored as SHA-256 hashes, expire after ten minutes, and are claimed once.
- Telegram accounts do not inherit administrator privileges merely by linking. Later command handlers must check both the linked WordPress user's current capabilities and explicit Telegram permissions.

## Not yet implemented

Financial dashboards, sales/purchase reports, product lookup, stock changes, invoice creation, payment/expense posting, PDF delivery, scheduled reports, notification fan-out, and AI-assisted accounting are intentionally not exposed in 2.7.0. The current authenticated bot reply explicitly states this limitation.

## Deployment validation still required

The PHP syntax and automated contract tests can be run in the build environment. A real Telegram Bot API connection, webhook delivery, server HTTPS/proxy configuration, and live WordPress user linking must be verified on the target website using the owner's Bot Token.
