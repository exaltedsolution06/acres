#!/usr/bin/env bash
# Builds the finished project from the delivery zips, in order, on top of a fresh Laravel 12 install.
#   composer create-project laravel/laravel realestate_app "^12.0"
#   bash assemble.sh /path/to/realestate_app /path/to/folder/with/the/zips
# Later zips overwrite files from earlier ones on purpose; the two fix-* zips go last.
set -euo pipefail

TARGET="${1:?usage: assemble.sh <laravel-project-dir> <zip-dir>}"
ZIPS="${2:?usage: assemble.sh <laravel-project-dir> <zip-dir>}"

for name in realestate-m1 realestate-m2 realestate-m3 realestate-m4 realestate-m5a realestate-m5b realestate-m5c realestate-m5d fix-migrations fix-app-layout realestate-m6; do
  file="$ZIPS/$name.zip"
  if [ -f "$file" ]; then
    echo "Applying $name"
    unzip -oq "$file" -d "$TARGET"
  else
    echo "Skipping $name (not found in $ZIPS)"
  fi
done

echo "Done. Next: copy .env.production.example to .env, then follow docs/DEPLOYMENT.md"
