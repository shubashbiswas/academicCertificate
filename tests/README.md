# Academic Certificate Manager — PHP & E2E Test Suite (OJS 3.5 LTS)

**Version:** 1.8.0.0  
**OJS Target:** OJS 3.5 LTS (`3.5.0.x`)  
**PHP Target:** PHP 8.2+ (tested on 8.2–8.5 with PHPUnit 11)

---

## Overview

This directory contains automated tests for the Academic Certificate Manager plugin targeting **OJS 3.5 LTS**.

## Test Structure

```text
tests/
├── README.md                                  # This file
├── TestCase.php                               # Base PHPUnit test case and OJS mock factories
├── bootstrap.php                              # PHPUnit bootstrap (defaults OJS_VERSION=3.5)
├── Unit/                                      # Unit tests (Certificate, CertificateDAO, CertificateGenerator)
├── Integration/                               # End-to-end mocked certificate workflow tests
├── Compatibility/                             # OJS 3.5 LTS API & class loading checks
├── Security/                                  # Authorization, context isolation, XSS/SQLi input tests
├── Locale/                                    # OJS 3.5 PO locale validation (31 languages, 183 keys each)
├── e2e/                                       # Playwright E2E specs for OJS 3.5
├── fixtures/                                  # Test fixtures
├── manual/                                    # Manual testing checklists
├── mocks/                                     # In-memory DB & OJS 3.5 class mocks
└── scripts/                                   # Standalone validation/diagnostic scripts
```

## Running Tests

```bash
# Run all PHPUnit suites
composer test:all

# Run a single suite
vendor/bin/phpunit --testsuite "Compatibility Tests"
vendor/bin/phpunit --testsuite "Locale Tests"

# Run standalone OJS 3.5 compatibility validator
php tests/scripts/validate_ojs35_compatibility.php
```
