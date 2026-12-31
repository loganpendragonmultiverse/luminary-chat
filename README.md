# Luminary Chat

**[★ Platinum Star Project](https://www.loganpendragonforge.com/open-source/?platinum=1)**

Luminary Chat is in active development. The latest release is [v2.2.0](https://github.com/loganpendragonmultiverse/luminary-chat/releases/tag/v2.2.0). See the [changelog](CHANGELOG.md) for features available on the main branch. The earlier Gold assessment applies to v2.1.1.

Luminary Chat is a character chat app you can host yourself. It uses your own Venice or OpenRouter keys and includes separate characters, conversations, editable memory, rooms, import and export, and a 3D companion home.

Luminary Chat began as a Forge lab. I tried to market it, but it wasn't gaining traction. With so many character chat options already out there, I couldn't justify the time it would take to keep pushing it, so I decided to open-source it.

## 2.2.0 · Memory controls and branch comparison

Choose a source message, scope, pin and expiry for a saved fact. Limit ranked memory per chat and review entries, estimated tokens and optional cost before sending. Compare related branches and copy one eligible fact into a conversation without linking future edits.

Back up the database, run php artisan migrate and open Memory preview from a chat. Existing branches without parent references stay separate.

The entry preview excludes summaries and transcripts. Retiring or expiring a fact does not erase history. Token estimates depend on the selected model and the input rate you enter. Live provider billing was not tested.

## Install

Requires PHP 8.3+, which matches the locked dependencies and CI-tested runtime. Requires PDO SQLite, mbstring, OpenSSL, fileinfo, DOM/XML, curl, Composer 2 and Node.js 22.12+ with npm. Linux, macOS and Windows with those runtimes are supported.

```sh
git clone https://github.com/loganpendragonmultiverse/luminary-chat.git
cd luminary-chat
php install.php
php artisan app:create-admin
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://localhost:8000. Shell and PowerShell launchers are supplied. Installation creates a new encryption key and empty SQLite database. No default account is shipped. An existing .env and key are preserved; review configuration before rerunning migrations.

## Deploy

Serve public/ only. Set APP_ENV=production, APP_DEBUG=false, APP_URL to your HTTPS origin, SESSION_SECURE_COOKIE=true, CONTACT_EMAIL and Laravel SMTP settings in private .env. Grant the service user write access to storage/ and bootstrap/cache. Keep database/ private and backed up. Run php artisan storage:link for uploads. Build with npm ci && npm run build. Customize instance policies and contact details before public hosting.

MAIL_MAILER=log is a local default: reset/verification messages appear in private storage/logs. Configure SMTP before accepting public users. No email is delivered by default.

Enter your own provider keys in Account settings. They are encrypted using APP_KEY. External chat/image calls may cost money and need an available model. Luminary, Mira and Aurora are generic fictional adult defaults with no private history or pre-existing relationship. Companion Mode requires WebGL and a modern browser.

## Development

```sh
php artisan test
npm run build
```

See DEVELOPMENT.md, TESTING.md, PRIVACY.md, SECURITY.md, CHANGELOG.md and THIRD_PARTY_NOTICES.md.
Application code is MIT; attributed assets retain their own licenses.

## Conversation tools

Try /sample without a key. It is an interactive, prewritten conversation. Open Setup & recovery in chat to check local requirements and preview an exported chat JSON before import. Provider readiness means a key is stored. No paid request is made by the checks.

Branch here copies the text through the selected message into a separate character with fresh memory. Shared lore stays with the profile. Attachments, room state, summaries and later turns stay behind. Memory preview ranks saved entries for a draft, with character-wide promotion available for unlocked chat entries. Model context can additionally include room history, summaries and cross-mode context.

## Restoring account content

Back up the database, uploads and encryption key privately before upgrading. On the new installation, create a fresh account with the original email and no chats. Keep the export outside the public directory. Preview with php artisan luminary:restore /private/account.json user@example.org. Repeat with --apply to restore characters, conversations, text messages, summaries and active saved memories in a transaction. Only use your own trusted export. Set provider keys separately.

This content transfer excludes login credentials, privileges, uploaded media, companion world state, revision histories, folders and room layouts. Use an instance backup for those. Older exports lack some character associations. Unlinked memories stay in the original file.


## Memory controls

Run php artisan migrate after upgrading. In Memory preview, set an entry budget, scope facts to this conversation or character, adjust expiry and source, and submit a reviewed draft with selected entries. Token costs use your input rate and an approximate four characters per token. Compare new branches and copy a fact without linking future edits.
