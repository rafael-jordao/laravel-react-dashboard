#!/usr/bin/env bash
set -euo pipefail

echo "→ Building frontend"
(cd frontend && npm ci && npm run build)

echo "→ Placing dist into public/app"
rm -rf public/app
mv frontend/dist public/app

echo "→ Optimizing Laravel"
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo "✔ Build complete. Run: php artisan serve --port=8000"
