#!/usr/bin/env bash
# Packs AgenDAV for the online demo into public/demo/agendav.zip.
#
# Requires Composer, and the frontend build in the main folder:
#   npm run build:assets
#
# The PHP packages are installed into a temporary folder: exactly the versions
# of composer.lock and no development packages, whatever is in vendor/.
# The files are listed one by one, so no local settings or secrets get in.

set -euo pipefail

cd "$(dirname "$0")/../.."

for build_result in resources/public/assets/dist/app resources/public/assets/dist/css/agendav.css; do
  [[ -e "$build_result" ]] || { echo "Missing $build_result. Run 'npm run build:assets' in the main folder first." >&2; exit 1; }
done

ZIP="$PWD/docs/website/public/demo/agendav.zip"
mkdir -p "$(dirname "$ZIP")"
rm -f "$ZIP"

zip -qr9 "$ZIP" \
  app bin migrations.yml src \
  config/default.settings.php \
  public/index.php public/assets \
  resources/private/lang resources/private/templates

PACKAGES=$(mktemp -d)
trap 'rm -rf "$PACKAGES"' EXIT
cp composer.json composer.lock "$PACKAGES"
# PHP 8.5 runs in the browser, the local PHP version does not matter
composer install --working-dir="$PACKAGES" --no-dev --prefer-dist --ignore-platform-reqs --no-interaction --quiet
(cd "$PACKAGES" && zip -qr9 "$ZIP" vendor -x '*/.git/*' '*/tests/*' '*/Tests/*')

echo "Created $ZIP ($(du -h "$ZIP" | cut -f1))"
