# Luminary Chat development

Source authority: this repository. Serve public/ only. Use synthetic test data. Never commit .env or runtime data. Keep versions, changelog, installers and tests consistent. Platinum denotes active development. The historical Gold assessment covers v2.1.1 only. Use a branch and CI for subsequent releases.

## Conversation tools

Branches use a distinct character identity so cross-mode recall cannot pull later turns from the original. Restore is additive to a fresh account and never updates identity or permissions.


## Memory controls

The per-turn allowlist filters the same ranked entry block used for preview. It never adds unauthorized entries. Automatic extraction links the most recent user turn as context, not an exact quote. Branch transfers are limited to directly related chats owned by the same user.

## 2.2.0 verification

Back up the database, run php artisan migrate and open Memory preview from a chat. Existing branches without parent references stay separate. The entry preview excludes summaries and transcripts. Retiring or expiring a fact does not erase history. Token estimates depend on the selected model and the input rate you enter. Live provider billing was not tested.
