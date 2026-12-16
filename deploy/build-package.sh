#!/usr/bin/env bash
# Builds deploy/diran-package.tar.gz from this project (run from Git Bash on Windows).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/deploy/diran-package.tar.gz"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

mkdir -p "$STAGE/diran/seed"
cd "$ROOT"
cp ./*.html ./*.css "$STAGE/diran/"
cp api-client.js cart-drawer.js cart.js checkout.js pdp.js script.js site-pages.js "$STAGE/diran/"
cp -r admin assets deploy "$STAGE/diran/"
rm -f "$STAGE/diran/deploy/"*.tar.gz

# Laravel API without local secrets, local DB, logs, sessions or dev files
tar -C "$ROOT" \
  --exclude='laravel-api/.env' \
  --exclude='laravel-api/database/database.sqlite' \
  --exclude='laravel-api/node_modules' \
  --exclude='laravel-api/tests' \
  --exclude='laravel-api/.phpunit.result.cache' \
  --exclude='laravel-api/storage/logs/*.log' \
  --exclude='laravel-api/storage/framework/sessions/*' \
  --exclude='laravel-api/storage/framework/cache/data/*' \
  --exclude='laravel-api/storage/framework/views/*.php' \
  --exclude='laravel-api/bootstrap/cache/*.php' \
  -cf - laravel-api | tar -C "$STAGE/diran" -xf -

# Current store data (products, orders, settings...) to load into MySQL
cp laravel-api/database/database.sqlite "$STAGE/diran/seed/database.sqlite"

tar -C "$STAGE" -czf "$OUT" diran
echo "Package ready: $OUT ($(du -h "$OUT" | cut -f1))"
