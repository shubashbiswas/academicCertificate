# Academic Certificate Manager for OJS

[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](LICENSE)
[![OJS](https://img.shields.io/badge/OJS-3.5%20LTS-green.svg)](https://pkp.sfu.ca/ojs/)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](https://www.php.net/)
[![Version](https://img.shields.io/badge/version-1.8.0.0-orange.svg)](CHANGELOG.md)

**Version:** 1.8.0.0 · **Plugin Directory:** `academicCertificate` · **Target Platform:** Open Journal Systems 3.5 LTS

---

## Table of Contents

1. [Overview](#overview)
2. [Plugin Identity](#plugin-identity)
3. [Features](#features)
4. [Requirements](#requirements)
5. [Installation](#installation)
6. [Configuration](#configuration)
7. [Certificate Types & Templates](#certificate-types--templates)
8. [My Certificates Navigation Menu](#my-certificates-navigation-menu)
9. [Verification & Endpoints](#verification--endpoints)
10. [Development & Testing](#development--testing)
11. [Troubleshooting](#troubleshooting)
12. [License & Credits](#license--credits)

---

## Overview

**Academic Certificate Manager for OJS** is a generic plugin for [Open Journal Systems 3.5 LTS](https://pkp.sfu.ca/ojs/) that generates and manages personalized PDF certificates for **peer reviewers**, **authors** (article acceptance and publication), and **editors**. Each certificate includes a unique verification code, optional QR code verification, structured certificate numbering, and a role-aware **My Certificates** page.

Originally derived from Serhiy O. Semerikov's open-source [Reviewer Certificate](https://github.com/ssemerikov/reviewerCertificate) project and extended by [Holistence Publication](https://holistence.com/) into a multi-type academic certificate manager, this repository is structured and tested specifically for **OJS 3.5 LTS**.

---

## Plugin Identity

| Field | Value |
|---|---|
| **Display Name** | Academic Certificate Manager for OJS |
| **Publisher** | [Holistence Publication](https://holistence.com/) |
| **Developers** | Cumali Yaşar, Mehmet Sahin |
| **Contact** | contact@holistence.com |
| **Product Key** | `academicCertificate` |
| **PHP Class** | `APP\plugins\generic\academicCertificate\AcademicCertificatePlugin` |
| **Database Key** | `academiccertificateplugin` |
| **License** | GNU GPL v3.0 |

---

## Features

### Certificate Types

| Type | Key | Recipient | Trigger / Issuance |
|---|---|---|---|
| **Reviewer Certificate** | `reviewer` | Peer Reviewers | Completed review assignment (or batch issuance) |
| **Article Acceptance Certificate** | `acceptance` | Authors | Editorial acceptance decision (or manual issuance by submission ID) |
| **Author Publication Certificate** | `author` | Authors | Published article |
| **Editorial Contribution Certificate** | `editor` | Editors | Editorial service records |

Each certificate type supports its own **header, body, and footer templates**, optional **per-type background image**, and **drag-and-drop layout positioning**.

### Visual Layout Designer

- **A4 Landscape** preview (`297 × 210 mm`), recommended background `3508 × 2480 px` (300 DPI)
- Drag-and-drop positioning for **Header**, **Body**, **Footer**, and **Verification Code** blocks
- Font family (`Helvetica`, `Times New Roman`, `Courier`, `DejaVu Sans`), font size, and RGB color configuration
- Automatic **DejaVu Sans** fallback for non-Latin scripts (Cyrillic, Arabic, CJK, etc.)
- Settings access restricted to Journal Managers (`ROLE_ID_MANAGER`)

### My Certificates (`/certificate/myCertificates`)

- Role-aware certificate listing for reviewers, authors, and editors
- Filter by certificate type (`reviewer`, `acceptance`, `author`, `editor`)
- Configurable Navigation Menu item type (`NMI_TYPE_ACM_MY_CERTIFICATES`)
- Optional blind-review privacy toggle to hide submission titles on reviewer certificates

### Administration & Security

- **Batch certificate generation** for eligible reviewers
- **Manual acceptance certificate issuance** by submission ID
- **Usage statistics**: total issued certificates, total downloads, unique reviewers
- **Structured numbering**: `{PREFIX}-{TYPE}-{YEAR}-{SEQ}` (e.g. `ACM-REV-2026-000001`)
- **Public verification**: `/certificate/verify/{code}` and optional embedded QR code
- **Security**: `context_id` multi-journal isolation on SQL queries, CSRF validation, user-level download authorization, escaped Smarty output (`|escape`), and HTML tag stripping (`strip_tags()`) for PDF titles
- **Localization**: 31 OJS 3.5 LTS languages using Gettext `.po` files (`locale/<code>/locale.po`)

---

## Requirements

| Component | Requirement |
|---|---|
| **OJS** | 3.5 LTS (`3.5.0.x`) |
| **PHP** | 8.2 or higher (`8.2`, `8.3`, `8.4`, `8.5`) |
| **PHP Extensions** | `gd`, `mbstring`, `mysqli` / `pgsql`, `xml`, `zip` |
| **PDF Engine** | `tecnickcom/tcpdf` (`^6.7`, installed via Composer / bundled in release archives) |

---

## Installation

### Option 1: Upload Release Archive via OJS Admin (Recommended)

1. Build or download `academicCertificate-{VERSION}-3_5.tar.gz` (includes bundled `vendor/tecnickcom/tcpdf/`).
2. Log in to OJS as Site Administrator or Journal Manager.
3. Go to **Settings → Website → Plugins → Upload A New Plugin**.
4. Upload the `.tar.gz` file and click **Save**.
5. Find **Academic Certificate Manager for OJS** under **Generic Plugins** and click **Enable**.

### Option 2: Git Clone / Source Installation

```bash
cd /path/to/ojs/plugins/generic/
git clone <your-repo-url> academicCertificate
cd academicCertificate
composer install --no-dev
```

Set permissions if required on Linux/macOS, then enable **Academic Certificate Manager for OJS** under **Settings → Website → Plugins**.

Database tables (`reviewer_certificates`, `reviewer_certificate_templates`, `reviewer_certificate_settings`) are created and upgraded automatically via Laravel migrations (`classes/migration/AcademicCertificateInstallMigration.php` and `AcademicCertificateUpgradeMigration.php`).

---

## Configuration

1. Open **Certificates** in the OJS backend sidebar (or **Settings → Website → Plugins → Academic Certificate Manager for OJS → Settings**) to launch **Certificate Studio**.
2. Enable the desired certificate types (Reviewer, Acceptance, Author, Editorial).
3. Configure templates, font family/size/color, page orientation, and minimum completed reviews.
4. Upload a default background image (and optional per-type overrides) and position text blocks in the layout designer.
5. Click **Preview Certificate** to inspect the generated PDF before saving.

---

## Certificate Types & Templates

Available template variables:

| Variable | Description |
|---|---|
| `{{$reviewerName}}` | Recipient full name |
| `{{$reviewerFirstName}}` | Recipient first name |
| `{{$reviewerLastName}}` | Recipient last name |
| `{{$journalName}}` | Journal localized name |
| `{{$journalAcronym}}` | Journal acronym |
| `{{$submissionTitle}}` | Manuscript title (HTML tags stripped for PDF) |
| `{{$submissionId}}` | Submission ID |
| `{{$reviewDate}}` | Review completion date (or decision/publication date) |
| `{{$reviewYear}}` | Year of review completion |
| `{{$currentDate}}` | Current date |
| `{{$currentYear}}` | Current year |
| `{{$certificateCode}}` | Unique verification code |
| `{{$dateIssued}}` | Certificate issue date |

---

## My Certificates Navigation Menu

To add **My Certificates** to a journal menu:

1. Go to **Settings → Website → Navigation Menus**.
2. Edit the **User** or **Primary** navigation menu.
3. Add a menu item of type **My Certificates** (`NMI_TYPE_ACM_MY_CERTIFICATES`).
4. Save the menu. The link automatically displays only for logged-in users.

---

## Verification & Endpoints

| Endpoint | Access | Purpose |
|---|---|---|
| `/certificate/download/{reviewId}` | Authenticated Reviewer / Recipient | Download PDF certificate |
| `/certificate/myCertificates` | Authenticated User | Browse & filter issued certificates (`?type=reviewer\|acceptance\|author\|editor`) |
| `/certificate/verify/{code}` | Public | Verify certificate authenticity by 8–32 character hex code |
| `/certificate/preview` | Journal Manager | Preview template PDF |
| `/certificate/generateBatch` | Journal Manager | Batch-issue reviewer certificates |

---

## Development & Testing

```bash
# Install dependencies (including PHPUnit 11)
COMPOSER_NO_BLOCKING=1 COMPOSER_NO_SECURITY_BLOCKING=1 composer install

# Run all PHPUnit test suites (Unit, Integration, Compatibility, Security, Locale)
composer test:all

# Or run PHPUnit directly
vendor/bin/phpunit

# Run OJS 3.5 LTS compatibility validation script
php tests/scripts/validate_ojs35_compatibility.php

# Build OJS 3.5 LTS distribution archive
./release.sh 1.8.0
```

See [tests/README.md](tests/README.md) and [AGENTS.md](AGENTS.md) for detailed test and architecture documentation.

---

## Troubleshooting

- **Missing translations (`##key##`):** Ensure your OJS 3.5 locale directory exists under `locale/<code>/locale.po` (e.g., `locale/en/locale.po`, `locale/tr/locale.po`) and clear OJS data/template caches.
- **TCPDF / PDF class not found:** Run `composer install --no-dev` inside `plugins/generic/academicCertificate/` or install from a built `-3_5.tar.gz` release package.
- **Missing database tables:** Enable the plugin via the OJS Plugins grid (or visit **Certificate Studio**) to trigger `ensurePluginSchema()`.

---

## License & Credits

- **License:** GNU General Public License v3.0 ([LICENSE](LICENSE))
- **Academic Certificate Manager (v1.8.0):** Cumali Yaşar, Mehmet Sahin — [Holistence Publication](https://holistence.com/)
- **Original Reviewer Certificate Plugin (≤ v1.7.0):** Serhiy O. Semerikov
