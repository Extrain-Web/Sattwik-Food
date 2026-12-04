#!/usr/bin/env bash
# Builds a cPanel-ready zip: extract it inside public_html and the site runs.
#   bash deploy/build-cpanel.sh            → deploy-data/Sattwik-Food-cpanel.zip
#
# Zip layout (= public_html after Extract):
#   index.php, .htaccess, .user.ini, build/, images/, storage/ (uploaded images), sitemap.xsl
#   sattwik_app/  the Laravel app: code, vendor (no dev packages), .env, database/database.sqlite
#
# The database is created fresh (migrate + seed): 2 ghee packs, the gawa-ghee landing page,
# FAQs, policy pages, settings and the admin account. No orders, test data or local logs.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT_DIR="$ROOT/deploy-data"
STAGE="$OUT_DIR/_stage"
APP="$STAGE/sattwik_app"
ZIP="$OUT_DIR/Sattwik-Food-cpanel.zip"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@gmail.com}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-admin@gmail.com}"
# The live domain. The site opens on https only (.htaccess redirects http), so session
# cookies are marked secure. For a host without SSL yet: SECURE_COOKIE=false bash deploy/build-cpanel.sh
SITE_URL="${SITE_URL:-https://sattwikfoods.com}"
SECURE_COOKIE="${SECURE_COOKIE:-true}"

cd "$ROOT"
echo "→ Building CSS/JS"
npm run build --silent >/dev/null

echo "→ Copying files into $STAGE"
rm -rf "$STAGE"
mkdir -p "$APP"

# Every file git knows about (tracked + new, not ignored) that still exists.
git ls-files --cached --others --exclude-standard | sort -u | while IFS= read -r f; do
  [ -f "$f" ] && printf '%s\n' "$f"
done > "$OUT_DIR/_files.txt"

# App: everything except the web root and things a server never needs.
grep -Ev '^(public/|tests/|docs/|deploy/|node_modules/|\.github/|\.claude/)|^[^/]+\.md$|^(piprapay\.txt|nginx\.template\.conf|phpunit\.xml|package\.json|package-lock\.json|vite\.config\.js|\.env\.example|\.editorconfig|\.gitattributes|\.gitignore)$' \
  "$OUT_DIR/_files.txt" | tar -cf - -T - | tar -xf - -C "$APP"
cp README.md "$APP/README.md"

# Web root: the public/ folder, with the shared-hosting front controller and PHP limits.
grep -E '^public/' "$OUT_DIR/_files.txt" | sed 's#^public/##' | (cd public && tar -cf - -T -) | tar -xf - -C "$STAGE"
cp deploy/cpanel/index.php "$STAGE/index.php"
cp deploy/cpanel/.user.ini "$STAGE/.user.ini"
cp deploy/cpanel/app.htaccess "$APP/.htaccess"
cp docs/DEPLOY-CPANEL.md "$APP/DEPLOY-CPANEL.md"
rm -f "$STAGE/hot"
mkdir -p "$STAGE/storage"

echo "→ Installing PHP packages (no dev)"
cp -r vendor "$APP/vendor"
(cd "$APP" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet)

echo "→ Writing production .env"
cat > "$APP/.env" <<ENV
APP_NAME="Sattwik Foods"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=Asia/Dhaka
APP_URL=$SITE_URL
# "*" if the site is behind Cloudflare, empty when visitors reach the server directly
TRUSTED_PROXIES=

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

# SQLite file: sattwik_app/database/database.sqlite (nothing to set up)
DB_CONNECTION=sqlite

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
# true = login cookies only travel over https (the site redirects http to https)
SESSION_SECURE_COOKIE=$SECURE_COOKIE

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

# Uploaded images go to public_html/storage (no symlink needed on shared hosting)
PUBLIC_DISK_ROOT=../storage

# Email: set SMTP in Admin → Settings → SMTP (these are only the fallback)
MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="\${APP_NAME}"

VITE_APP_NAME="\${APP_NAME}"

PIPRAPAY_BASE_URL=https://sandbox.piprapay.com
PIPRAPAY_API_KEY=
PIPRAPAY_CURRENCY=BDT

GTM_CONTAINER_ID=
GA4_MEASUREMENT_ID=
GA4_API_SECRET=
GA4_CURRENCY=BDT
GA4_DEBUG=false

ADMIN_EMAIL=$ADMIN_EMAIL
ENV

cd "$APP"
php artisan key:generate --force --no-interaction >/dev/null

echo "→ Creating the database (migrate + seed)"
rm -f database/database.sqlite
touch database/database.sqlite
ADMIN_PASSWORD="$ADMIN_PASSWORD" php artisan migrate:fresh --seed --force --no-interaction >/dev/null

# Nothing machine-specific may travel: caches hold absolute Windows paths, logs/sessions are local.
php artisan optimize:clear >/dev/null
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php
find storage/logs -type f ! -name .gitignore -delete
find storage/framework/sessions storage/framework/views storage/framework/cache -type f ! -name .gitignore -delete
cd "$ROOT"

echo "→ Zipping"
php deploy/zip-dir.php "$STAGE" "$ZIP"
cp docs/DEPLOY-CPANEL.md "$OUT_DIR/DEPLOY-CPANEL.md"
rm -f "$OUT_DIR/_files.txt"
echo "Done: $ZIP  (test folder kept at $STAGE)"
