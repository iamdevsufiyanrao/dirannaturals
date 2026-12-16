#!/usr/bin/env bash
# Runs ON the Hostinger server after the package is unpacked to ~/domains/<domain>/diran-new
#
# Usage:
#   DOMAIN=example.com DB_DATABASE=u1_diran DB_USERNAME=u1_diran DB_PASSWORD='...' \
#   ADMIN_EMAIL=admin@example.com ADMIN_PASSWORD='...' bash server-setup.sh
#
# Safe to re-run for updates: keeps .env, uploaded images and the database.
set -euo pipefail
: "${DOMAIN:?Set DOMAIN}"

SITE="$HOME/domains/$DOMAIN"
APP="$SITE/diran"
NEW="$SITE/diran-new"
API="$APP/laravel-api"

# Pick a PHP 8.3+ CLI
PHP=""
for candidate in php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /usr/bin/php8.4 /usr/bin/php8.3; do
  if command -v "$candidate" >/dev/null 2>&1 && "$candidate" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then PHP="$candidate"; break; fi
done
[ -n "$PHP" ] || { echo "PHP 8.3+ not found. Set PHP 8.3 for $DOMAIN in hPanel first."; exit 1; }
echo "Using $("$PHP" -r 'echo PHP_BINARY, " ", PHP_VERSION;')"
artisan() { (cd "$API" && "$PHP" artisan "$@"); }

FIRST_INSTALL=0
if [ -d "$NEW" ]; then
  if [ -d "$APP" ]; then
    # Update: keep secrets, uploads and logs from the live copy
    cp "$API/.env" "$NEW/laravel-api/.env"
    mkdir -p "$NEW/assets/uploads"
    cp -rn "$APP/assets/uploads/." "$NEW/assets/uploads/" 2>/dev/null || true
    cp -rn "$API/storage/." "$NEW/laravel-api/storage/" 2>/dev/null || true
    rm -rf "$SITE/diran-old"; mv "$APP" "$SITE/diran-old"
  else
    FIRST_INSTALL=1
  fi
  mv "$NEW" "$APP"
fi

cd "$API"
mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache "$APP/assets/uploads"
chmod -R u+rwX,go+rX storage bootstrap/cache "$APP/assets/uploads"

if [ ! -f .env ]; then
  : "${DB_DATABASE:?Set DB_DATABASE}" "${DB_USERNAME:?Set DB_USERNAME}" "${DB_PASSWORD:?Set DB_PASSWORD}"
  cat > .env <<EOF
APP_NAME="Diran Naturals"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://$DOMAIN
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=3306
DB_DATABASE=$DB_DATABASE
DB_USERNAME=$DB_USERNAME
DB_PASSWORD="$DB_PASSWORD"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@$DOMAIN"
MAIL_FROM_NAME="Diran Naturals"

CORS_ALLOWED_ORIGINS=https://$DOMAIN,https://www.$DOMAIN
DIRAN_FRONTEND_URL=https://$DOMAIN
ADMIN_EMAIL=${ADMIN_EMAIL:-}
ADMIN_PASSWORD="${ADMIN_PASSWORD:-}"
EOF
  chmod 600 .env
  artisan key:generate --force
fi

# Production dependencies
if command -v composer >/dev/null 2>&1; then
  "$PHP" "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction
fi

artisan migrate --force

if [ "$FIRST_INSTALL" = 1 ] || [ "${COPY_DATA:-0}" = 1 ]; then
  artisan diran:copy-sqlite "$APP/seed/database.sqlite" ${COPY_DATA:+--force}
fi

# Admin password from ADMIN_PASSWORD (only when given)
if [ -n "${ADMIN_PASSWORD:-}" ]; then
  ADMIN_EMAIL="${ADMIN_EMAIL:-}" ADMIN_PASSWORD="$ADMIN_PASSWORD" artisan tinker --execute='
    $u = App\Models\User::query()->where("role", "admin")->orderBy("id")->first();
    if ($u) { if (getenv("ADMIN_EMAIL")) { $u->email = getenv("ADMIN_EMAIL"); } $u->password = Illuminate\Support\Facades\Hash::make(getenv("ADMIN_PASSWORD")); $u->save(); echo "Admin login: {$u->email}\n"; }'
fi

# Web root = Laravel public + storefront pages
PUB="$API/public"
cp "$APP"/*.html "$APP"/*.css "$APP"/*.js "$PUB/"
rm -rf "$PUB/admin"; cp -r "$APP/admin" "$PUB/admin"
ln -sfn "$APP/assets" "$PUB/assets"
cp "$APP/deploy/public.htaccess" "$PUB/.htaccess"

artisan optimize:clear >/dev/null
artisan config:cache
artisan route:cache

# Point the domain at the web root (old public_html kept as a backup)
if [ ! -L "$SITE/public_html" ]; then
  [ -e "$SITE/public_html" ] && mv "$SITE/public_html" "$SITE/public_html.backup-$(date +%Y%m%d%H%M%S)"
  ln -s "$PUB" "$SITE/public_html"
fi

echo "Done. Open https://$DOMAIN and https://$DOMAIN/admin/"
