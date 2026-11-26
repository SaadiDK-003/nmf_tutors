#!/usr/bin/env bash
# Seed demo users/courses for testing on the VPS.
# Safe to re-run (uses updateOrCreate).
#
# Usage:
#   sudo bash deploy/seed-demo.sh
#   # or manually:
#   cd /var/www/nmf-tutors && sudo -u www-data php8.4 artisan db:seed --class=Database\\Seeders\\DemoPlatformSeeder --force

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/nmf-tutors}"
PHP_VERSION="${PHP_VERSION:-8.4}"
WEB_USER="${WEB_USER:-www-data}"

cd "${APP_DIR}"

if [[ "$(id -u)" -eq 0 ]]; then
  sudo -u "${WEB_USER}" "php${PHP_VERSION}" artisan db:seed \
    --class='Database\Seeders\DemoPlatformSeeder' \
    --force
else
  "php${PHP_VERSION}" artisan db:seed \
    --class='Database\Seeders\DemoPlatformSeeder' \
    --force
fi

cat <<'EOF'

Demo accounts ready (password for all: password)
  admin@nmf.test     — Super admin
  teacher@nmf.test   — Teacher
  student@nmf.test   — Student

EOF
