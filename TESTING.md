# Testing

Run php artisan test against in-memory SQLite, then npm ci && npm run build. Smoke-test fresh installation, home, registration/login/logout, reset, admin denial, own-record changes and cross-account isolation. Configure and verify HTTPS, secure cookies and SMTP before public hosting. Never use real production data in tests.

## Conversation tools

Run php artisan test --filter StudioToolsTest against in-memory SQLite. Test the sample without a provider, cross-account denial, branch cutoffs, Unicode matches, explicit promotion and a round trip into an empty account.


## Memory controls

Run php artisan test --filter StudioToolsTest for expiry, zero budget, cross-account denial and independent branch adoption. Provider integration requires a separate operator test.
