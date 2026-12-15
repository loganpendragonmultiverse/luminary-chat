# Luminary Chat development

Source authority: this repository. Serve public/ only. Use synthetic test data. Never commit .env or runtime data. Keep versions, changelog, installers and tests consistent. Platinum denotes active development. The historical Gold assessment covers v2.1.1 only. Use a branch and CI for subsequent releases.

## Conversation tools

Branches use a distinct character identity so cross-mode recall cannot pull later turns from the original. Restore is additive to a fresh account and never updates identity or permissions.
