---
name: sync-ojs35-locales
description: >-
  Syncs and validates Gettext .po translation keys across all 31 OJS 3.5 LTS locale files.
  Use this skill when adding, updating, or auditing UI translation keys in templates or PHP classes.
---

# Sync OJS 3.5 LTS Locales

This plugin stores translations exclusively in Gettext `.po` format under `locale/<code>/locale.po` using OJS 3.5 LTS locale codes (`en`, `tr`, `uk`, `zh_Hans`, etc.).

## Steps

1. Add or update English message strings in `locale/en/locale.po` (the canonical reference locale) and any known translations in their respective `locale/<code>/locale.po` files.
2. Run the helper script to propagate missing keys from `locale/en/locale.po` across all 31 supported locales while preserving existing translations:
   ```bash
   php .agents/skills/sync-ojs35-locales/scripts/sync_locales.php
   ```
   Reference script: [sync_locales.php](./scripts/sync_locales.php).
3. Validate key parity, UTF-8 encoding (no BOM), `Language:` headers, and `{$var}` placeholder preservation across all 31 `.po` files:
   ```bash
   composer test:locale
   ```
4. Confirm all tests in `LocaleValidationTest` pass with zero missing or extra keys.
