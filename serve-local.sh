#!/usr/bin/env bash
# Local server helper for NMF Tutors (PHP 8.4 + user-local SQLite extension)
set -euo pipefail
cd "$(dirname "$0")"
export PHP_INI_SCAN_DIR="/etc/php/8.4/cli/conf.d:${HOME}/.local/etc/php/8.4/conf.d"
exec php8.4 artisan serve --host=127.0.0.1 --port="${1:-8000}"
