#!/bin/bash
# Runs once, after the dev container's first Nextcloud install.
# Seeds two photos for admin, an album containing them, and a frame showing that album.
set -euo pipefail

WEBROOT="${WEBROOT:-/var/www/html}"
SEED_DIR=/shared/seed
USER_ID=admin
ALBUM="Seed album"
FRAME="Seed frame"

occ() { sudo -E -u www-data php "$WEBROOT/occ" "$@"; }

echo "🌱 Seeding photos, album and frame"

PHOTOS_DIR="$WEBROOT/data/$USER_ID/files/Photos"
mkdir -p "$PHOTOS_DIR"
cp "$SEED_DIR"/*.jpg "$PHOTOS_DIR/"
chown -R www-data:www-data "$WEBROOT/data/$USER_ID"
occ files:scan --path="/$USER_ID/files/Photos" "$USER_ID"

occ photos:albums:create "$USER_ID" "$ALBUM"
for photo in "$SEED_DIR"/*.jpg; do
  occ photos:albums:add "$USER_ID" "$ALBUM" "Photos/$(basename "$photo")"
done

sudo -E -u www-data php "$SEED_DIR/seed-frame.php" "$USER_ID" "$ALBUM" "$FRAME"
