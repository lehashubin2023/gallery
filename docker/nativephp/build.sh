#!/usr/bin/env bash
set -euo pipefail

# Keep host dependencies, databases and user files out of the bundle.
cd "$(mktemp -d)"
cp -r /source/{app,config,resources,artisan,composer.json,composer.lock} .
cp /source/{package.json,package-lock.json,.npmrc,tsconfig.json,vite.config.ts} .
mkdir -p bootstrap/cache database public storage/{app/public,framework/{cache,sessions,views},logs,tntsearch}
cp /source/bootstrap/*.php bootstrap/
cp -r /source/database/{migrations,factories,seeders} database/
rsync -r --exclude=/storage --exclude=/hot --exclude=/build /source/public/ public/

# Pass only application settings, never the developer's .env or APP_KEY.
cat > .env <<EOF
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=http://localhost
APP_LOCALE=ru
APP_FALLBACK_LOCALE=ru
DB_CONNECTION=sqlite
SCOUT_DRIVER=tntsearch
SCOUT_QUEUE=false
TNTSEARCH_FUZZINESS=true
TNTSEARCH_MAX_DOCS=1000
FILESYSTEM_DISK=public
NATIVEPHP_UPDATER_ENABLED=false
EOF
php -r 'foreach (["APP_NAME", "NATIVEPHP_APP_ID", "NATIVEPHP_APP_VERSION", "NATIVEPHP_APP_AUTHOR"] as $key) {
    echo $key."=".json_encode(getenv($key), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
}' >> .env
export VITE_APP_NAME="$APP_NAME"

mkdir -p nativephp "$HOME/.cache/binaries"
ln -s "$HOME/.cache/binaries" nativephp/binaries
composer install --no-interaction --no-progress --prefer-dist --no-dev
node /source/docker/nativephp/prepare.mjs
npm ci
npm run build
xvfb-run -a php artisan native:build win x64 --no-interaction

# NativePHP may return zero even if electron-builder failed.
dist=nativephp/electron/dist
installer="$dist/$APP_NAME-$NATIVEPHP_APP_VERSION-setup.exe"
# A failed NSIS build can leave a small uninstaller stub at the final path.
test -s "$installer" && test -s "$installer.blockmap" || {
    echo "Missing Windows installer. Check electron-builder output." >&2
    exit 1
}
test -s "$dist/win-unpacked/resources/build/app/public/build/manifest.json"
mkdir -p /output/electron/dist
rsync -r --delete "$dist/win-unpacked/" /output/electron/dist/win-unpacked/
cp "$installer" /output/electron/dist/
echo "Windows build ready: nativephp/electron/dist/$APP_NAME-$NATIVEPHP_APP_VERSION-setup.exe"
