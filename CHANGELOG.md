# Changelog

## 2.2.0 - 2026-12-30

- Choose a source message, scope, pin and expiry for a saved fact. Limit ranked memory per chat and review entries, estimated tokens and optional cost before sending.
- Compare related branches and copy one eligible fact into a conversation without linking future edits.
- Add conversation branches, a provider-free sample, setup checks and memory preview.
- Rank multilingual matches in bounded batches and support chat import preview and account content recovery.
- Refresh PHP, Node and workflow dependencies.

## 2.1.3 - 2026-11-16

- Update locked Laravel and Symfony dependencies to patched versions. Composer audit reports no advisories.



## 2.1.2 — 2026-10-27

- Update the locked Node build dependency follow-redirects to 1.16.1, addressing two high-severity advisories.
- Require PHP 8.3 to match the locked dependencies and tested runtime.
- Explain the decision to open-source this former Forge lab and clarify the introduction; application behavior and the as-is release scope are unchanged.

## 2.1.1 — 2026-10-17

- Preserve empty runtime directory markers in the source archive while rejecting logs, databases and private configuration.

## 2.1.0 — 2026-10-17

- Standalone open-source release with installation and deployment documentation.
- No production accounts, content, credentials, analytics or Forge integrations in distribution.
- Gold: released as-is; future maintenance and features are discretionary.
