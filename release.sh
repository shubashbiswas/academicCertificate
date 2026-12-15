#!/bin/bash
# Build release tar.gz package for OJS 3.5 LTS Plugin Gallery distribution.
# Produces: academicCertificate-{VERSION}-3_5.tar.gz
#
# Bundles vendor/tecnickcom/tcpdf/ since OJS 3.5 LTS does not ship TCPDF
# natively and OJS plugin archive upload has no composer install step.
#
# Usage: ./release.sh 1.8.0

set -euo pipefail

VERSION="${1:?Usage: ./release.sh <version>  (e.g., ./release.sh 1.8.0)}"
PLUGIN_NAME="academicCertificate"
BUILD_DIR="$(mktemp -d)"
trap 'rm -rf "$BUILD_DIR"' EXIT

echo "Building OJS 3.5 LTS release v${VERSION}..."

# Install production dependencies only
COMPOSER_CMD="composer"
if ! command -v composer &>/dev/null; then
  if [ -f "composer.phar" ]; then
    COMPOSER_CMD="php composer.phar"
  else
    echo "Error: composer not found. Install it or place composer.phar in the plugin directory."
    exit 1
  fi
fi
COMPOSER_NO_BLOCKING=1 COMPOSER_NO_SECURITY_BLOCKING=1 $COMPOSER_CMD install --no-dev --no-autoloader --no-interaction
$COMPOSER_CMD dump-autoload --no-dev --optimize 2>/dev/null || $COMPOSER_CMD dump-autoload --no-dev

DEST="${BUILD_DIR}/${PLUGIN_NAME}"
mkdir -p "$DEST"

# Copy plugin source files
cp -r AcademicCertificatePlugin.php version.xml index.php "$DEST/"
cp -r classes/ controllers/ locale/ templates/ "$DEST/"
[ -d css ] && cp -r css/ "$DEST/"
[ -d js ] && cp -r js/ "$DEST/"
[ -d assets ] && cp -r assets/ "$DEST/"

# Copy email templates (required for installEmailTemplates)
[ -f emailTemplates.xml ] && cp emailTemplates.xml "$DEST/"

# Bundle Composer autoloader + TCPDF (required — OJS 3.5 LTS does not ship TCPDF)
mkdir -p "$DEST/vendor"
cp vendor/autoload.php "$DEST/vendor/"
cp -r vendor/composer/ "$DEST/vendor/"
cp -r vendor/tecnickcom/ "$DEST/vendor/"

# Copy metadata files
for f in composer.json README.md LICENSE CHANGELOG.md; do
  [ -f "$f" ] && cp "$f" "$DEST/"
done

# Build archive (OJS Plugin Gallery standard format)
ARCHIVE="${PLUGIN_NAME}-${VERSION}-3_5.tar.gz"
tar -czf "$ARCHIVE" -C "$BUILD_DIR" "$PLUGIN_NAME"
echo "  Created: $ARCHIVE ($(du -h "$ARCHIVE" | cut -f1))"

echo ""
echo "Done. Upload to GitHub Releases as: v${VERSION}-3.5"
