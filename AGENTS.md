---
description: Workspace rules and OJS 3.5 LTS constraints for Academic Certificate Manager for OJS
---

# Academic Certificate Manager for OJS (OJS 3.5 LTS)

This repository is the **Academic Certificate Manager for OJS** (`academicCertificate` v1.9.1.0) generic plugin targeting **Open Journal Systems 3.5 LTS (`3.5.0.x`)** and **PHP 8.2+**.

## Architecture & Namespace

- Root PSR-4 namespace: `APP\plugins\generic\academicCertificate\` → `./` (configured in `composer.json` and natively autoloaded by OJS 3.5 LTS).
- Plugin entry point: `AcademicCertificatePlugin.php` (`namespace APP\plugins\generic\academicCertificate`), instantiated via `index.php`.
- Do **not** reintroduce `compat_autoloader.php`, `AcademicCertificatePluginCore.php`, OJS 3.3 `HookRegistry` / `AppLocale` workarounds, or `locale.xml` files.

## Mandatory OJS 3.5 LTS Rules

1. **No `ReviewAssignmentDAO`**: OJS 3.5 removed `ReviewAssignmentDAO`. Query `review_assignments` via direct SQL joined with `submissions`.
2. **Multi-journal `context_id` isolation**: Every SQL query touching `review_assignments` or `reviewer_certificates` MUST filter by `context_id` so reviewers/authors in one journal cannot access another journal's records.
3. **Submission titles & XSS protection**:
   - Read localized titles via `$submission->getCurrentPublication()->getLocalizedTitle()` (or localized `publication_settings` / `submission_settings` queries).
   - Always apply `strip_tags()` before rendering submission titles into TCPDF PDFs.
   - Always escape dynamic variables in Smarty templates with `|escape`.
4. **Database insert IDs**: Use `Illuminate\Support\Facades\DB::getPdo()->lastInsertId()`, not removed `DAO::_getInsertId()`.
5. **Email system**: Use `AcademicCertificateMailable` (`Mailer::Mailables` hook) for OJS 3.5+ mail integration.
6. **Locale loading & Unicode PDFs**:
   - Call `$this->addLocaleData()` in hook handlers before rendering templates that use `{translate}`.
   - Preserve automatic `dejavusans` font switching in `CertificateGenerator` when text contains non-Latin characters.
   - Display `review_assignments.date_completed` (with `reviewer_certificates.date_issued` fallback) on My Certificates and verification pages.
7. **Localization format**: All 31 languages live under `locale/<code>/locale.po` using OJS 3.5 LTS locale codes (`en`, `tr`, `uk`, `zh_Hans`, etc.) and must remain in exact key parity (183+ keys).

## Verification Requirements

After modifying PHP, template, or locale files, always run:

```bash
composer test:all
php tests/scripts/validate_ojs35_compatibility.php
```

And check syntax on any edited PHP files with `php -l <file>`.

## Available Workspace Skills

- `sync-ojs35-locales`: Use when adding, renaming, or auditing translation keys across the 31 OJS 3.5 `.po` locale files.
- `release-ojs35-plugin`: Use when building or verifying the `academicCertificate-{VERSION}-3_5.tar.gz` release archive.
