#!/usr/bin/env bash
# Run ON the VPS as root from the app directory:
#   PASSWORD='...' sudo -E bash deploy/fix-moaaz-login.sh
#
# Sets moaaz.shah@nmftutors.com password (no forced change).
# Never commit a real password — PASSWORD must be provided via the environment.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/nmf-tutors}"
EMAIL="${EMAIL:-moaaz.shah@nmftutors.com}"

if [[ -z "${PASSWORD:-}" ]]; then
  echo "ERROR: PASSWORD env var is required (do not hardcode secrets in this script)." >&2
  echo "Example: PASSWORD='...' sudo -E bash deploy/fix-moaaz-login.sh" >&2
  exit 1
fi

cd "${APP_DIR}"

echo "==> Pulling latest code"
git pull --ff-only

echo "==> Building frontend assets"
if command -v npm >/dev/null 2>&1; then
  npm run build
else
  echo "npm not found — skip build (run npm run build manually if needed)"
fi

echo "==> Diagnosing user ${EMAIL}"
php artisan tinker --execute "
\$u = App\\Models\\User::query()->where('email', '${EMAIL}')->first();
if (! \$u) {
    echo \"NO_USER\n\";
    print_r(App\\Models\\User::query()->where('email', 'like', '%moaaz%')->orWhere('email', 'like', '%shah%')->get(['id', 'email', 'role', 'is_active'])->toArray());
    exit(1);
}
dump(\$u->only(['id', 'name', 'email', 'role', 'is_active', 'registration_status', 'must_change_password']));
"

echo "==> Setting exact password (no forced change)"
php artisan nmf:reset-temporary-password "${EMAIL}" --password="${PASSWORD}" --force

echo "==> Done. Sign in at https://nmftutors.com/login"
echo "    email: ${EMAIL}"
echo "    password: (hidden — use the PASSWORD you supplied)"
