# Luminary Chat development

Source authority: this repository. Serve public/ only. Use synthetic test data. Never commit .env or runtime data. Keep versions, changelog, installers and tests consistent. Gold means the owner released this scope as-is; it is not a future support promise. Use a branch and CI for subsequent releases.

## Conversation tools

Branches use a distinct character identity so cross-mode recall cannot pull later turns from the original. Restore is additive to a fresh account and never updates identity or permissions.
