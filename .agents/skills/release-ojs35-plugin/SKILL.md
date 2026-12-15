---
name: release-ojs35-plugin
description: >-
  Runs pre-release verification and builds the OJS 3.5 LTS plugin distribution archive.
  Use this skill when preparing a release package, verifying version.xml, or computing MD5 checksums for OJS Plugin Gallery.
---

# Release OJS 3.5 LTS Plugin Package

Builds `academicCertificate-{VERSION}-3_5.tar.gz` with production TCPDF bundled and verifies OJS 3.5 LTS compatibility.

## Steps

1. Confirm `version.xml` has the target `<release>` (format `X.Y.Z.0`) and `<compatibility><version>3.5.0.0</version></compatibility>`.
2. Run all automated PHPUnit and OJS 3.5 compatibility checks:
   ```bash
   composer test:all
   php tests/scripts/validate_ojs35_compatibility.php
   ```
3. Build the release archive (Git Bash / WSL / Linux / macOS):
   ```bash
   ./release.sh <VERSION>
   ```
4. Verify the generated `academicCertificate-<VERSION>-3_5.tar.gz`:
   - Extracts under top-level `academicCertificate/`
   - Includes `AcademicCertificatePlugin.php`, `version.xml`, `index.php`, `vendor/tecnickcom/tcpdf/`, and `locale/*/locale.po`
   - Does **not** include `compat_autoloader.php`, `tests/`, or dev dependencies (`vendor/phpunit/`)
5. Compute MD5 checksum for `plugins.xml` / release notes:
   - Linux/macOS: `md5sum academicCertificate-<VERSION>-3_5.tar.gz`
   - Windows PowerShell: `Get-FileHash academicCertificate-<VERSION>-3_5.tar.gz -Algorithm MD5`
6. Re-install dev dependencies locally if continuing development (`COMPOSER_NO_BLOCKING=1 COMPOSER_NO_SECURITY_BLOCKING=1 composer install`).
