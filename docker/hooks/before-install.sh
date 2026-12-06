#!/bin/bash
# Runs once, before the dev container's first Nextcloud install.
# Photos ships with Nextcloud release builds and isn't on the app store, so the dev
# image's server checkout doesn't have it. Clone the matching branch so that
# NEXTCLOUD_AUTOINSTALL_APPS can enable it.
set -euo pipefail

WEBROOT="${WEBROOT:-/var/www/html}"
PHOTOS_DIR="$WEBROOT/apps/photos"

if [ ! -d "$PHOTOS_DIR" ]; then
  echo "📷 Cloning Photos (${SERVER_BRANCH:-master})"
  git clone --depth 1 --branch "${SERVER_BRANCH:-master}" https://github.com/nextcloud/photos.git "$PHOTOS_DIR"
  composer install --no-dev --no-interaction --working-dir="$PHOTOS_DIR"
  chown -R www-data:www-data "$PHOTOS_DIR"
fi
