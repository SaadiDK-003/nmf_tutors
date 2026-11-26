#!/usr/bin/env bash
# =============================================================================
# NMF Tutors — Ubuntu + Nginx VPS setup / update
# Domain: nmftutors.com (+ www when INCLUDE_WWW=1)
#
# One command for first install AND later updates (as root):
#   sudo bash deploy/vps-setup.sh
#
# Switch / issue SSL for the purchased domain (DNS A record must already point here):
#   sudo DOMAIN=nmftutors.com INCLUDE_WWW=1 bash deploy/vps-setup.sh
#
# That single run: pulls latest main, forces APP_URL to https://DOMAIN, clears
# stale app/config/view caches (old staging hosts), composer/npm build, migrate,
# re-caches, ownership fix, PHP-FPM reload, scheduler cron, queue worker.
# Do not run manual npm/git/artisan cache steps — this script owns them.
#
# Skip-if-present (idempotent updates):
#   - packages / node / composer already installed
#   - APP_KEY, storage link, reserved port, FPM pool, nginx site (cmp), TLS/certbot
#   - scheduler cron/systemd, queue unit create (queue still restarts to load new code)
#   - domain conflict check only on fresh installs
#
# Data safety on updates:
#   - Does NOT wipe or overwrite live CMS teacher bios/photos (HomeTeacherSeeder is add-only)
#   - Does NOT run DemoPlatformSeeder or full DatabaseSeeder
#   - Does NOT replace cms_pages content you edited in Admin → Website
#
# SSL behaviour (idempotent):
#   - If Let's Encrypt cert already exists for DOMAIN → skip certbot
#   - If missing → run certbot once, then skip on later deploys
#   - FORCE_SSL=1 forces re-issue; SKIP_SSL=1 never runs certbot
#
# Safe for shared VPSes that already run other Laravel / Next.js sites:
#   - Scans used TCP ports and nginx listen directives before writing anything
#   - Serves this app via nginx server_name (shared 80/443)
#   - Dedicated PHP-FPM pool + unix socket
#
# Optional env overrides:
#   APP_DIR=/var/www/nmf-tutors
#   DOMAIN=nmftutors.com
#   INCLUDE_WWW=1       # also serve/cert www.DOMAIN (default 1)
#   REPO_URL=https://github.com/DevteamPro-Inc/NMF-TUTORS.git
#   BRANCH=main
#   PHP_VERSION=8.4
#   SKIP_SSL=1          # never run certbot (even if HTTPS looks missing)
#   FORCE_SSL=1         # force certbot re-issue/redeploy
#   SKIP_CLONE=1        # do not git pull (use tree as-is)
#   FORCE_PORT=9088     # pin reserved local port
#   NMF_FEATURE_PHASE=3 # unlock all phases (portal + public site + growth); leave unset to keep existing .env
#   PUBLIC_SITE_ENABLED=true  # show marketing site; leave unset to keep existing .env
# =============================================================================

set -euo pipefail

APP_NAME="nmf-tutors"
APP_DIR="${APP_DIR:-/var/www/nmf-tutors}"
DOMAIN="${DOMAIN:-nmftutors.com}"
INCLUDE_WWW="${INCLUDE_WWW:-1}"
REPO_URL="${REPO_URL:-https://github.com/DevteamPro-Inc/NMF-TUTORS.git}"
BRANCH="${BRANCH:-main}"
PHP_VERSION="${PHP_VERSION:-8.4}"
WEB_USER="${WEB_USER:-www-data}"
NGINX_SITE="${NGINX_SITE:-nmf-tutors}"
FPM_POOL="nmf-tutors"
FPM_SOCK="/run/php/php${PHP_VERSION}-fpm-${FPM_POOL}.sock"
PORT_FILE="${APP_DIR}/storage/app/vps-reserved-port.txt"
SKIP_SSL="${SKIP_SSL:-0}"
FORCE_SSL="${FORCE_SSL:-0}"
SKIP_CLONE="${SKIP_CLONE:-0}"

# server_name / certbot host list (apex + optional www)
SERVER_NAMES="${DOMAIN}"
CERTBOT_DOMAIN_ARGS=(-d "${DOMAIN}")
if [[ "${INCLUDE_WWW}" == "1" ]]; then
  SERVER_NAMES="${DOMAIN} www.${DOMAIN}"
  CERTBOT_DOMAIN_ARGS+=(-d "www.${DOMAIN}")
fi

log()  { printf '\n\033[1;36m==>\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m✔\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m!\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31m✖ %s\033[0m\n' "$*" >&2; exit 1; }

need_root() {
  if [[ "${EUID}" -ne 0 ]]; then
    die "Run as root: sudo bash deploy/vps-setup.sh"
  fi
}

is_existing_deploy() {
  [[ -d "${APP_DIR}/.git" && -f "${APP_DIR}/artisan" && -f "${APP_DIR}/.env" ]]
}

# Run git against APP_DIR even when files are owned by www-data (root deploy user).
git_app() {
  git -c "safe.directory=${APP_DIR}" -C "${APP_DIR}" "$@"
}

# Composer/npm scripts may invoke git; allow this app path for the whole deploy run.
allow_git_safe_directory() {
  export GIT_CONFIG_COUNT=1
  export GIT_CONFIG_KEY_0=safe.directory
  export GIT_CONFIG_VALUE_0="${APP_DIR}"
}

# Cache GitHub credentials for this deploy so fetch/pull/composer only ask once.
configure_git_auth_once() {
  # In-memory cache for 8 hours — second GitHub hit reuses the first login.
  git config --global credential.helper 'cache --timeout=28800'
  # Avoid interactive prompts looping when auth is already provided via cache/URL.
  export GIT_TERMINAL_PROMPT=1
  ok "Git credential cache enabled (GitHub should ask at most once this run)"
}

# Runtime files for PHP-FPM; keep .git owned by root so future sudo deploys can pull.
fix_app_ownership() {
  cd "${APP_DIR}"
  chown -R "${WEB_USER}:${WEB_USER}" \
    app bootstrap config database public resources routes storage \
    artisan composer.json composer.lock package.json package-lock.json \
    vite.config.js phpunit.xml README.md \
    .env .env.example 2>/dev/null || true
  # Catch other top-level app files (node_modules, vendor, public/build), never .git
  find "${APP_DIR}" -mindepth 1 -maxdepth 1 ! -name '.git' -exec chown -R "${WEB_USER}:${WEB_USER}" {} +
  chown -R root:root "${APP_DIR}/.git" 2>/dev/null || true
  chmod -R ug+rwx storage bootstrap/cache
}

# Own the build tree as root before composer/npm so mixed www-data/root never EACCES.
prepare_root_build_tree() {
  cd "${APP_DIR}"
  mkdir -p node_modules public/build vendor bootstrap/cache storage/framework/{cache,sessions,views} storage/logs
  chown -R root:root node_modules public/build vendor 2>/dev/null || true
  # Writable npm cache for root
  mkdir -p /root/.npm
}

# ---------------------------------------------------------------------------
# Port discovery — never collide with other projects
# ---------------------------------------------------------------------------
collect_used_ports() {
  local ports=""
  # Listening TCP ports (ss is standard on Ubuntu)
  if command -v ss >/dev/null 2>&1; then
    ports+=$(ss -H -lntu 2>/dev/null | awk '{print $5}' | sed -E 's/.*:([0-9]+)$/\1/' | sort -n | uniq)
    ports+=$'\n'
  elif command -v netstat >/dev/null 2>&1; then
    ports+=$(netstat -lntu 2>/dev/null | awk 'NR>2 {print $4}' | sed -E 's/.*:([0-9]+)$/\1/' | sort -n | uniq)
    ports+=$'\n'
  fi

  # Ports declared in nginx site configs (listen 3000, listen 8080, etc.)
  if [[ -d /etc/nginx ]]; then
    ports+=$(grep -RhoE --include='*.conf' 'listen[[:space:]]+\[?[::]*\]?:?([0-9]+)' /etc/nginx 2>/dev/null \
      | grep -oE '[0-9]+$' | sort -n | uniq || true)
    ports+=$'\n'
  fi

  # Known Next.js / Node / artisan serve ranges commonly used on shared boxes
  printf '%s\n' "${ports}" | grep -E '^[0-9]+$' | sort -n | uniq
}

port_in_use() {
  local port="$1"
  collect_used_ports | grep -qx "${port}"
}

pick_free_port() {
  local candidate
  if [[ -n "${FORCE_PORT:-}" ]]; then
    if port_in_use "${FORCE_PORT}"; then
      die "FORCE_PORT=${FORCE_PORT} is already in use. Choose another."
    fi
    echo "${FORCE_PORT}"
    return
  fi

  # Prefer a quiet high range away from Next (3xxx) and common Laravel serve (8xxx)
  for candidate in $(seq 9100 9199) $(seq 9200 9299) $(seq 8081 8099); do
    if ! port_in_use "${candidate}"; then
      echo "${candidate}"
      return
    fi
  done
  die "Could not find a free TCP port in ranges 9100-9199 / 9200-9299 / 8081-8099"
}

# On updates, reuse the port we already recorded for this app — do not re-scan/re-pick.
# Prints ONLY the port number on stdout (callers capture it).
resolve_reserved_port() {
  local existing=""

  if [[ -n "${FORCE_PORT:-}" ]]; then
    pick_free_port
    return
  fi

  if [[ -f "${PORT_FILE}" ]]; then
    existing="$(tr -d '[:space:]' < "${PORT_FILE}" || true)"
  elif [[ -f "${APP_DIR}/.env" ]] && grep -q '^NMF_RESERVED_PORT=' "${APP_DIR}/.env"; then
    existing="$(grep -E '^NMF_RESERVED_PORT=' "${APP_DIR}/.env" | tail -n1 | cut -d= -f2- | tr -d '[:space:]')"
  fi

  if [[ "${existing}" =~ ^[0-9]+$ ]]; then
    echo "${existing}"
    return
  fi

  pick_free_port
}

# ---------------------------------------------------------------------------
# Dependency helpers — install only what is missing
# ---------------------------------------------------------------------------
apt_update_once() {
  if [[ "${APT_UPDATED:-0}" -eq 0 ]]; then
    apt-get update -y
    APT_UPDATED=1
  fi
}

ensure_pkg() {
  local pkg="$1"
  if dpkg -s "${pkg}" >/dev/null 2>&1; then
    ok "Package already installed: ${pkg}"
    return
  fi
  log "Installing package: ${pkg}"
  apt_update_once
  DEBIAN_FRONTEND=noninteractive apt-get install -y "${pkg}"
  ok "Installed ${pkg}"
}

ensure_cmd() {
  local cmd="$1"
  shift
  if command -v "${cmd}" >/dev/null 2>&1; then
    ok "Command available: ${cmd} ($(command -v "${cmd}"))"
    return 0
  fi
  log "Missing command '${cmd}' — installing: $*"
  apt_update_once
  DEBIAN_FRONTEND=noninteractive apt-get install -y "$@"
  command -v "${cmd}" >/dev/null 2>&1 || die "Failed to install ${cmd}"
  ok "Installed ${cmd}"
}

ensure_nodejs() {
  if command -v node >/dev/null 2>&1; then
    local major
    major="$(node -v | sed -E 's/^v([0-9]+).*/\1/')"
    if [[ "${major}" -ge 20 ]]; then
      ok "Node.js already OK: $(node -v)"
      return
    fi
    warn "Node.js $(node -v) is older than v20 — upgrading via NodeSource"
  else
    log "Node.js not found — installing Node 20 LTS"
  fi

  apt_update_once
  ensure_pkg ca-certificates
  ensure_pkg curl
  ensure_pkg gnupg
  if [[ ! -f /etc/apt/keyrings/nodesource.gpg ]]; then
    mkdir -p /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
      | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg
  fi
  echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" \
    > /etc/apt/sources.list.d/nodesource.list
  apt_update_once
  DEBIAN_FRONTEND=noninteractive apt-get install -y nodejs
  ok "Node.js $(node -v) / npm $(npm -v)"
}

ensure_php_stack() {
  local packages=(
    "php${PHP_VERSION}"
    "php${PHP_VERSION}-fpm"
    "php${PHP_VERSION}-cli"
    "php${PHP_VERSION}-mbstring"
    "php${PHP_VERSION}-xml"
    "php${PHP_VERSION}-curl"
    "php${PHP_VERSION}-zip"
    "php${PHP_VERSION}-sqlite3"
    "php${PHP_VERSION}-mysql"
    "php${PHP_VERSION}-bcmath"
    "php${PHP_VERSION}-intl"
    "php${PHP_VERSION}-gd"
  )

  if ! apt-cache show "php${PHP_VERSION}" >/dev/null 2>&1; then
    log "PHP ${PHP_VERSION} packages not in default apt — adding ondrej/php PPA"
    ensure_pkg software-properties-common
    add-apt-repository -y ppa:ondrej/php
    apt_update_once
  fi

  local pkg
  for pkg in "${packages[@]}"; do
    ensure_pkg "${pkg}"
  done
}

ensure_composer() {
  if command -v composer >/dev/null 2>&1; then
    ok "Composer already available: $(composer --version 2>/dev/null | head -1)"
    return
  fi
  log "Installing Composer"
  ensure_pkg curl
  ensure_pkg unzip
  curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
  "php${PHP_VERSION}" /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
  ok "Composer installed"
}

# ---------------------------------------------------------------------------
# Nginx / FPM site wiring (multi-site safe)
# ---------------------------------------------------------------------------
assert_domain_free() {
  local host
  for host in ${SERVER_NAMES}; do
    if grep -R --include='*.conf' -nE "server_name[^;]*\b${host}\b" /etc/nginx 2>/dev/null | grep -v "/${NGINX_SITE}" >/dev/null; then
      warn "Domain ${host} already appears in another nginx config:"
      grep -R --include='*.conf' -nE "server_name[^;]*\b${host}\b" /etc/nginx 2>/dev/null || true
      die "Refusing to overwrite another site's domain. Fix nginx first."
    fi
  done
  ok "Domain(s) ${SERVER_NAMES} are not used by another nginx site"
}

write_fpm_pool() {
  local pool_file="/etc/php/${PHP_VERSION}/fpm/pool.d/${FPM_POOL}.conf"
  local tmp
  tmp="$(mktemp)"

  cat > "${tmp}" <<EOF
[${FPM_POOL}]
user = ${WEB_USER}
group = ${WEB_USER}
listen = ${FPM_SOCK}
listen.owner = ${WEB_USER}
listen.group = ${WEB_USER}
listen.mode = 0660
pm = dynamic
pm.max_children = 8
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
php_admin_value[memory_limit] = 512M
php_admin_value[upload_max_filesize] = 200M
php_admin_value[post_max_size] = 220M
php_admin_value[max_execution_time] = 300
php_admin_value[max_input_time] = 300
EOF

  if [[ -f "${pool_file}" ]] && cmp -s "${tmp}" "${pool_file}"; then
    rm -f "${tmp}"
    ok "PHP-FPM pool '${FPM_POOL}' already present — skipping rewrite/reload"
    return 0
  fi

  log "Writing dedicated PHP-FPM pool: ${pool_file}"
  mv "${tmp}" "${pool_file}"
  systemctl reload "php${PHP_VERSION}-fpm" || systemctl restart "php${PHP_VERSION}-fpm"
  ok "PHP-FPM pool '${FPM_POOL}' listening on ${FPM_SOCK}"
}

nginx_app_locations() {
  # Shared location / PHP blocks for HTTP and HTTPS server stanzas.
  cat <<EOF
    root ${APP_DIR}/public;
    index index.php;
    charset utf-8;
    client_max_body_size 32M;
    client_body_timeout 300s;

    gzip on;
    gzip_comp_level 5;
    gzip_min_length 256;
    gzip_proxied any;
    gzip_vary on;
    gzip_types
      text/plain
      text/css
      text/xml
      application/json
      application/javascript
      application/xml
      application/rss+xml
      image/svg+xml
      font/woff2;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location ^~ /build/ {
        access_log off;
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files \$uri =404;
    }

    location ^~ /images/ {
        access_log off;
        expires 30d;
        add_header Cache-Control "public";
        try_files \$uri =404;
    }

    location ^~ /storage/ {
        access_log off;
        expires 30d;
        add_header Cache-Control "public";
        try_files \$uri =404;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \\.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${FPM_SOCK};
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 300s;
        fastcgi_send_timeout 300s;
    }

    location ~ /\\.(?!well-known).* {
        deny all;
    }
EOF
}

domain_has_live_cert() {
  [[ -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" && -f "/etc/letsencrypt/live/${DOMAIN}/privkey.pem" ]]
}

nginx_managed_conf() {
  printf '%s\n' "/etc/nginx/sites-available/${NGINX_SITE}"
}

# Our site file is named nmf-tutors (no .conf) — never grep only *.conf or TLS looks "missing".
nginx_has_tls_for_domain() {
  local conf
  conf="$(nginx_managed_conf)"
  [[ -f "${conf}" ]] && grep -qE 'listen[[:space:]]+(\[::\]:)?443' "${conf}"
}

render_nginx_site() {
  local cert="/etc/letsencrypt/live/${DOMAIN}/fullchain.pem"
  local key="/etc/letsencrypt/live/${DOMAIN}/privkey.pem"
  local ssl_opts="/etc/letsencrypt/options-ssl-nginx.conf"
  local dhparam="/etc/letsencrypt/ssl-dhparams.pem"

  # Keep HTTPS when certs already exist. Previously HTTP-only rewrites wiped 443
  # and forced certbot to "redeploy" the same certificate on every update.
  if domain_has_live_cert; then
    cat <<EOF
# NMF Tutors — managed by deploy/vps-setup.sh
# Uses shared ports 80/443 with a unique server_name so other VPS sites are undisturbed.

server {
    listen 80;
    listen [::]:80;
    server_name ${SERVER_NAMES};

    location ^~ /.well-known/acme-challenge/ {
        default_type "text/plain";
        root ${APP_DIR}/public;
    }

    location / {
        return 301 https://\$host\$request_uri;
    }
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name ${SERVER_NAMES};

    ssl_certificate ${cert};
    ssl_certificate_key ${key};
EOF
    if [[ -f "${ssl_opts}" ]]; then
      echo "    include ${ssl_opts};"
    fi
    if [[ -f "${dhparam}" ]]; then
      echo "    ssl_dhparam ${dhparam};"
    fi
    echo
    nginx_app_locations
    echo "}"
  else
    cat <<EOF
# NMF Tutors — managed by deploy/vps-setup.sh
# Uses shared ports 80/443 with a unique server_name so other VPS sites are undisturbed.

server {
    listen 80;
    listen [::]:80;
    server_name ${SERVER_NAMES};

EOF
    nginx_app_locations
    echo "}"
  fi
}

write_nginx_site() {
  local conf
  local enabled="/etc/nginx/sites-enabled/${NGINX_SITE}"
  local tmp
  local changed=0
  conf="$(nginx_managed_conf)"
  tmp="$(mktemp)"

  render_nginx_site > "${tmp}"

  if [[ -f "${conf}" ]] && cmp -s "${tmp}" "${conf}"; then
    rm -f "${tmp}"
    ok "Nginx site config already correct for ${SERVER_NAMES} — skipping rewrite"
  else
    log "Writing nginx site: ${conf} (server_name ${SERVER_NAMES})"
    mv "${tmp}" "${conf}"
    changed=1
    if domain_has_live_cert; then
      ok "Nginx site includes existing TLS for ${SERVER_NAMES}"
    else
      ok "Nginx site written as HTTP-only (no live cert yet for ${DOMAIN})"
    fi
  fi

  if [[ -L "${enabled}" ]] && [[ "$(readlink -f "${enabled}")" == "$(readlink -f "${conf}")" ]]; then
    ok "Nginx site already enabled — skipping symlink"
  else
    ln -sfn "${conf}" "${enabled}"
    changed=1
  fi

  # Default site often steals HTTPS Host headers onto another app (e.g. Baari).
  if [[ -L /etc/nginx/sites-enabled/default ]]; then
    rm -f /etc/nginx/sites-enabled/default
    changed=1
    ok "Removed nginx default site so it cannot steal ${DOMAIN}"
  else
    ok "Nginx default site already absent — skipping"
  fi

  if [[ "${changed}" -eq 0 ]]; then
    ok "Nginx already serving ${SERVER_NAMES} — skipping reload"
    return 0
  fi

  nginx -t
  systemctl reload nginx
  ok "Nginx reloaded for ${SERVER_NAMES}"
}

write_scheduler_unit() {
  # Kept for older installs that already use systemd schedule:work.
  # New deploys prefer ensure_scheduler() (cron) and skip when anything is active.
  local unit="/etc/systemd/system/nmf-tutors-scheduler.service"
  if systemctl is-active --quiet nmf-tutors-scheduler.service 2>/dev/null; then
    ok "Scheduler systemd unit already active — skipping"
    return 0
  fi

  log "Installing Laravel scheduler systemd unit"
  cat > "${unit}" <<EOF
[Unit]
Description=NMF Tutors Laravel scheduler
After=network.target

[Service]
Type=simple
User=${WEB_USER}
Group=${WEB_USER}
WorkingDirectory=${APP_DIR}
ExecStart=/usr/bin/php${PHP_VERSION} ${APP_DIR}/artisan schedule:work
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
  systemctl daemon-reload
  systemctl enable --now nmf-tutors-scheduler.service
  ok "Scheduler service running"
}

# Laravel-recommended cron: * * * * * php artisan schedule:run
# Idempotent — skips when systemd scheduler or the cron line is already active.
ensure_scheduler() {
  local service="nmf-tutors-scheduler.service"
  local php_bin="/usr/bin/php${PHP_VERSION}"
  local cron_marker="${APP_DIR}/artisan schedule:run"
  local cron_line="* * * * * cd ${APP_DIR} && ${php_bin} artisan schedule:run >> /dev/null 2>&1"

  log "Ensuring class-reminder scheduler is active"

  if systemctl is-active --quiet "${service}" 2>/dev/null; then
    ok "Scheduler already active via systemd (${service}) — skipping cron"
    return 0
  fi

  if command -v crontab >/dev/null 2>&1; then
    if crontab -u "${WEB_USER}" -l 2>/dev/null | grep -F "${cron_marker}" >/dev/null 2>&1; then
      ok "Scheduler cron already present for ${WEB_USER} — skipping"
      return 0
    fi
    if crontab -l 2>/dev/null | grep -F "${cron_marker}" >/dev/null 2>&1; then
      ok "Scheduler cron already present for root — skipping"
      return 0
    fi
  fi

  if ! command -v crontab >/dev/null 2>&1; then
    log "Installing cron package"
    apt-get install -y cron
    systemctl enable --now cron 2>/dev/null || systemctl enable --now crond 2>/dev/null || true
  fi

  local tmp
  tmp="$(mktemp)"
  crontab -u "${WEB_USER}" -l 2>/dev/null | grep -vF "${cron_marker}" > "${tmp}" || true
  printf '%s\n' "${cron_line}" >> "${tmp}"
  crontab -u "${WEB_USER}" "${tmp}"
  rm -f "${tmp}"

  ok "Scheduler cron installed for ${WEB_USER} (* * * * * schedule:run)"
  ok "Sends 24h / 1h / 10m class reminders when due"
}

write_queue_unit() {
  local unit="/etc/systemd/system/nmf-tutors-queue.service"
  if systemctl is-active --quiet nmf-tutors-queue.service 2>/dev/null; then
    ok "Queue worker already active — skipping"
    return 0
  fi

  log "Installing Laravel queue worker systemd unit"
  cat > "${unit}" <<EOF
[Unit]
Description=NMF Tutors Laravel queue worker
After=network.target

[Service]
Type=simple
User=${WEB_USER}
Group=${WEB_USER}
WorkingDirectory=${APP_DIR}
ExecStart=/usr/bin/php${PHP_VERSION} ${APP_DIR}/artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
  systemctl daemon-reload
  systemctl enable --now nmf-tutors-queue.service
  ok "Queue worker service running"
}

prepare_env() {
  local reserved_port="$1"
  cd "${APP_DIR}"

  if [[ ! -f .env ]]; then
    cp .env.example .env
    ok "Created .env from .env.example"
  else
    ok ".env already exists — leaving secrets intact"
  fi

  # Production defaults (do not overwrite APP_KEY if already set)
  sed -i "s|^APP_NAME=.*|APP_NAME=\"NMF Tutors\"|" .env
  sed -i "s|^APP_ENV=.*|APP_ENV=production|" .env
  sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" .env
  # Never ship local QA demo logins to production.
  if grep -q '^NMF_TEST_MODE=' .env; then
    sed -i 's|^NMF_TEST_MODE=.*|NMF_TEST_MODE=false|' .env
  else
    printf 'NMF_TEST_MODE=false\n' >> .env
  fi
  if grep -q "^APP_URL=https://${DOMAIN}$" .env; then
    ok "APP_URL already https://${DOMAIN} — skipping"
  elif grep -q '^APP_URL=' .env; then
    sed -i "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" .env
    ok "APP_URL set to https://${DOMAIN}"
  else
    printf 'APP_URL=https://%s\n' "${DOMAIN}" >> .env
    ok "APP_URL set to https://${DOMAIN}"
  fi

  # Absolute ASSET_URL from an old staging host (e.g. socionext.pk) makes the browser
  # hang on DNS failures for logo/favicon/CMS media. Prefer same-origin paths.
  if grep -q '^ASSET_URL=' .env; then
    local old_asset
    old_asset="$(grep -E '^ASSET_URL=' .env | tail -n1 | cut -d= -f2- | tr -d '[:space:]"')"
    if [[ -n "${old_asset}" && "${old_asset}" != https://${DOMAIN}* && "${old_asset}" != http://${DOMAIN}* ]]; then
      warn "Removing stale ASSET_URL=${old_asset} (was not ${DOMAIN})"
      sed -i '/^ASSET_URL=/d' .env
      ok "ASSET_URL removed — public media will use root-relative /storage paths"
    fi
  fi

  # Feature flags: only set when missing, or when explicitly passed into this deploy.
  if [[ -n "${NMF_FEATURE_PHASE:-}" ]]; then
    if grep -q '^NMF_FEATURE_PHASE=' .env; then
      sed -i "s|^NMF_FEATURE_PHASE=.*|NMF_FEATURE_PHASE=${NMF_FEATURE_PHASE}|" .env
    else
      printf 'NMF_FEATURE_PHASE=%s\n' "${NMF_FEATURE_PHASE}" >> .env
    fi
  elif ! grep -q '^NMF_FEATURE_PHASE=' .env; then
    printf '\nNMF_FEATURE_PHASE=1\n' >> .env
  fi

  if [[ -n "${PUBLIC_SITE_ENABLED:-}" ]]; then
    if grep -q '^PUBLIC_SITE_ENABLED=' .env; then
      sed -i "s|^PUBLIC_SITE_ENABLED=.*|PUBLIC_SITE_ENABLED=${PUBLIC_SITE_ENABLED}|" .env
    else
      printf 'PUBLIC_SITE_ENABLED=%s\n' "${PUBLIC_SITE_ENABLED}" >> .env
    fi
  elif ! grep -q '^PUBLIC_SITE_ENABLED=' .env; then
    printf 'PUBLIC_SITE_ENABLED=false\n' >> .env
  fi

  if ! grep -q '^APP_TIMEZONE=' .env; then
    printf 'APP_TIMEZONE=Asia/Karachi\n' >> .env
  else
    sed -i 's|^APP_TIMEZONE=.*|APP_TIMEZONE=Asia/Karachi|' .env
  fi

  if ! grep -q '^NMF_RESERVED_PORT=' .env; then
    printf 'NMF_RESERVED_PORT=%s\n' "${reserved_port}" >> .env
  elif ! grep -q "^NMF_RESERVED_PORT=${reserved_port}$" .env; then
    sed -i "s|^NMF_RESERVED_PORT=.*|NMF_RESERVED_PORT=${reserved_port}|" .env
  else
    ok "NMF_RESERVED_PORT already ${reserved_port} — skipping"
  fi

  # Prefer sqlite for a zero-touch first deploy on shared VPS (no DB port fights).
  if ! grep -q '^DB_CONNECTION=' .env; then
    printf 'DB_CONNECTION=sqlite\n' >> .env
  fi
  touch database/database.sqlite

  mkdir -p storage/app
  if [[ -f "${PORT_FILE}" ]] && [[ "$(tr -d '[:space:]' < "${PORT_FILE}")" == "${reserved_port}" ]]; then
    ok "Port file already records ${reserved_port} — skipping"
  else
    echo "${reserved_port}" > "${PORT_FILE}"
  fi
  # APP_KEY is generated in build_app() after composer install (vendor/ must exist).
}

build_app() {
  cd "${APP_DIR}"
  prepare_root_build_tree

  log "Composer install"
  COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

  if ! grep -q '^APP_KEY=base64:' .env; then
    log "Generating APP_KEY"
    "php${PHP_VERSION}" artisan key:generate --force
  else
    ok "APP_KEY already set"
  fi

  log "NPM install + production build (as root — script owns permissions)"
  if [[ -f package-lock.json ]]; then
    npm ci
  else
    npm install
  fi
  npm run build

  log "Migrate + optimize"
  "php${PHP_VERSION}" artisan migrate --force
  # Add-only: inserts missing homepage teachers. Never overwrites live CMS edits.
  "php${PHP_VERSION}" artisan db:seed --class=Database\\Seeders\\HomeTeacherSeeder --force
  # Add/update registration catalogs (options keyed by slug; does not wipe CMS pages).
  "php${PHP_VERSION}" artisan db:seed --class=Database\\Seeders\\RegistrationCatalogSeeder --force
  # Portal AI assistant KB (updateOrCreate by slug; safe on every deploy).
  "php${PHP_VERSION}" artisan db:seed --class=Database\\Seeders\\AssistantArticleSeeder --force
  # Production client admins (only when passwords are present in the environment).
  # updateOrCreate by email — does not touch home_teachers / cms_pages content.
  if [[ -n "${ADMIN_MOHSIN_PASSWORD:-}" && -n "${ADMIN_FAIZAN_PASSWORD:-}" ]]; then
    "php${PHP_VERSION}" artisan db:seed --class=Database\\Seeders\\ProductionAdminsSeeder --force
  fi
  if [[ -L public/storage || -e public/storage ]]; then
    ok "public/storage link already exists — skipping"
  else
    "php${PHP_VERSION}" artisan storage:link
  fi

  # Drop EVERYTHING cached from a previous domain / APP_URL (brand forever-cache,
  # config, routes, views). config:clear alone leaves Cache::rememberForever brand
  # payloads pointing at dead hosts and makes the homepage hang for minutes.
  log "Clearing stale Laravel caches (config / app / view / route / event)"
  "php${PHP_VERSION}" artisan optimize:clear
  "php${PHP_VERSION}" artisan config:cache
  "php${PHP_VERSION}" artisan route:cache
  "php${PHP_VERSION}" artisan view:cache

  fix_app_ownership

  log "Reloading PHP-FPM so workers pick up new code + config cache"
  systemctl reload "php${PHP_VERSION}-fpm" 2>/dev/null \
    || systemctl restart "php${PHP_VERSION}-fpm" 2>/dev/null \
    || warn "Could not reload php${PHP_VERSION}-fpm — restart it manually if pages look stale"

  ok "App built, migrated, caches rebuilt, and ownership fixed for ${WEB_USER}"
}

sync_app_from_git() {
  if [[ "${SKIP_CLONE}" == "1" ]]; then
    [[ -d "${APP_DIR}" ]] || die "SKIP_CLONE=1 but APP_DIR ${APP_DIR} does not exist"
    ok "SKIP_CLONE=1 — using existing application tree at ${APP_DIR}"
    return 0
  fi

  if [[ ! -d "${APP_DIR}/.git" ]]; then
    log "Cloning ${REPO_URL} (${BRANCH}) into ${APP_DIR}"
    mkdir -p "$(dirname "${APP_DIR}")"
    # One network auth for initial clone
    git clone --branch "${BRANCH}" --single-branch "${REPO_URL}" "${APP_DIR}"
    chown -R root:root "${APP_DIR}/.git"
    ok "Cloned ${BRANCH}"
    return 0
  fi

  log "Updating existing repo in ${APP_DIR} (single git pull — one GitHub login)"
  # Previous deploys may have chowned .git to www-data — restore for root pulls
  chown -R root:root "${APP_DIR}/.git" 2>/dev/null || true

  # Local branch switch only (no network), then ONE pull that fetches+merges.
  git_app checkout "${BRANCH}" 2>/dev/null || git_app checkout -B "${BRANCH}"
  if ! git_app pull --ff-only origin "${BRANCH}"; then
    warn "Fast-forward pull failed — trying fetch + reset to origin/${BRANCH}"
    git_app fetch origin "${BRANCH}"
    git_app reset --hard "origin/${BRANCH}"
  fi
  ok "Code updated to origin/${BRANCH}"
}

# Certbot uses a global lock. Concurrent renewals / crashed runs leave
# /var/lib/letsencrypt/.certbot.lock and cause "Another instance is already running".
clear_stale_certbot_lock() {
  local lock="/var/lib/letsencrypt/.certbot.lock"
  local waited=0
  local max_wait="${CERTBOT_LOCK_WAIT:-90}"

  while pgrep -x certbot >/dev/null 2>&1 || pgrep -f '[c]ertbot' >/dev/null 2>&1; do
    if [[ "${waited}" -ge "${max_wait}" ]]; then
      warn "Certbot still running after ${max_wait}s — stop it first: sudo pkill -f certbot"
      return 1
    fi
    if [[ "${waited}" -eq 0 ]]; then
      warn "Another Certbot process is running — waiting up to ${max_wait}s…"
    fi
    sleep 5
    waited=$((waited + 5))
  done

  if [[ -e "${lock}" ]]; then
    # Lock left behind after a crash / killed certbot — safe to remove when no process holds it.
    warn "Removing stale Certbot lock: ${lock}"
    rm -f "${lock}" || true
  fi

  return 0
}

maybe_ssl() {
  # Only issue/obtain a certificate when one is missing or FORCE_SSL=1.
  # write_nginx_site() already re-applies existing Let's Encrypt files into nginx,
  # so routine updates must not call certbot or rewrite nginx a second time.

  if [[ "${FORCE_SSL}" != "1" ]] && domain_has_live_cert; then
    if nginx_has_tls_for_domain; then
      ok "HTTPS for ${DOMAIN} already installed — skipping certbot and nginx rewrite"
      return 0
    fi
    warn "Live cert exists but managed nginx site has no 443 block — restoring TLS once"
    write_nginx_site
    ok "HTTPS for ${DOMAIN} restored from existing cert — skipping certbot"
    return 0
  fi

  if [[ "${SKIP_SSL}" == "1" && "${FORCE_SSL}" != "1" ]]; then
    warn "SKIP_SSL=1 — leaving HTTPS alone (no certbot)"
    return 0
  fi

  ensure_pkg certbot
  ensure_pkg python3-certbot-nginx

  if ! clear_stale_certbot_lock; then
    warn "Could not get a free Certbot lock. Retry shortly, or:"
    warn "  sudo pkill -f certbot; sudo rm -f /var/lib/letsencrypt/.certbot.lock"
    warn "  FORCE_SSL=1 DOMAIN=${DOMAIN} INCLUDE_WWW=${INCLUDE_WWW} sudo -E bash deploy/vps-setup.sh"
    return 0
  fi

  log "Issuing Let's Encrypt certificate for ${SERVER_NAMES} (first time or FORCE_SSL=1)"
  warn "DNS A records for ${SERVER_NAMES} must already point at this VPS (port 80 open)."
  if certbot --nginx "${CERTBOT_DOMAIN_ARGS[@]}" --non-interactive --agree-tos --register-unsafely-without-email --redirect; then
    write_nginx_site
    systemctl enable --now certbot.timer >/dev/null 2>&1 || true
    ok "TLS enabled for https://${DOMAIN}"
  else
    warn "Certbot failed. Common causes: DNS not pointing here yet, port 80 blocked, or Certbot lock."
    warn "Check lock:  pgrep -af certbot; ls -la /var/lib/letsencrypt/.certbot.lock"
    warn "Clear lock:  sudo pkill -f certbot; sudo rm -f /var/lib/letsencrypt/.certbot.lock"
    warn "Then retry:"
    warn "  FORCE_SSL=1 DOMAIN=${DOMAIN} INCLUDE_WWW=${INCLUDE_WWW} sudo -E bash deploy/vps-setup.sh"
  fi
}

print_summary() {
  local reserved_port="$1"
  local phase="1"
  if [[ -f "${APP_DIR}/.env" ]]; then
    phase="$(grep -E '^NMF_FEATURE_PHASE=' "${APP_DIR}/.env" | tail -n1 | cut -d= -f2- | tr -d '[:space:]')"
    phase="${phase:-1}"
  fi
  local phase_label="core portal only"
  if [[ "${phase}" -ge 3 ]]; then
    phase_label="portal + public site + growth"
  elif [[ "${phase}" -ge 2 ]]; then
    phase_label="portal + public site + CMS"
  fi

  cat <<EOF

=============================================================================
NMF Tutors VPS setup complete
=============================================================================
App dir:          ${APP_DIR}
Domain:           https://${DOMAIN}
Also serving:     ${SERVER_NAMES}
Nginx site:       /etc/nginx/sites-available/${NGINX_SITE}
PHP-FPM socket:   ${FPM_SOCK}
Reserved TCP:     ${reserved_port}  (recorded in ${PORT_FILE})
Feature phase:    ${phase} (${phase_label})

Next updates — run ONLY this (pull, APP_URL, cache wipe, build, migrate, FPM, cron):
  cd ${APP_DIR} && sudo bash deploy/vps-setup.sh

Do NOT run manual artisan cache/config/view commands after deploy — the script already did.

Demo users seed (optional):
  cd ${APP_DIR} && sudo -u ${WEB_USER} php${PHP_VERSION} artisan db:seed --class=Database\\\\Seeders\\\\DemoPlatformSeeder --force

Demo logins (password: password):
  admin@nmf.test / support@nmf.test / teacher@nmf.test / student@nmf.test

Useful checks:
  crontab -u ${WEB_USER} -l | grep schedule || systemctl status nmf-tutors-scheduler
  systemctl status nmf-tutors-queue
  cd ${APP_DIR} && sudo -u ${WEB_USER} php${PHP_VERSION} artisan schedule:list
=============================================================================
EOF
}

# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------
main() {
  need_root
  allow_git_safe_directory
  configure_git_auth_once

  local updating=0
  if is_existing_deploy; then
    updating=1
    log "Existing deploy detected — update mode (pull + build + migrate + scheduler)"
  else
    log "Fresh install mode"
  fi

  log "OS / nginx preflight"
  [[ -f /etc/os-release ]] || die "Unsupported OS"
  # shellcheck disable=SC1091
  . /etc/os-release
  [[ "${ID}" == "ubuntu" ]] || warn "This script targets Ubuntu (detected: ${ID}). Continuing anyway."
  ensure_cmd nginx nginx
  systemctl enable --now nginx >/dev/null 2>&1 || true

  if [[ "${updating}" -eq 1 ]] && { [[ -f "${PORT_FILE}" ]] || [[ -f "${APP_DIR}/.env" ]]; }; then
    RESERVED_PORT="$(resolve_reserved_port)"
    ok "Reusing reserved TCP port ${RESERVED_PORT} (already recorded — skip port scan)"
  else
    log "Scanning reserved / listening ports on this VPS"
    echo "Currently used ports:"
    collect_used_ports | tr '\n' ' '
    echo
    RESERVED_PORT="$(pick_free_port)"
    ok "Reserved free local TCP port for this project: ${RESERVED_PORT}"
  fi

  log "Ensuring system dependencies (skip if already present)"
  ensure_pkg curl
  ensure_pkg git
  ensure_pkg unzip
  ensure_pkg sqlite3
  ensure_php_stack
  ensure_nodejs
  ensure_composer

  if [[ "${updating}" -eq 0 ]]; then
    assert_domain_free
  else
    ok "Skipping domain conflict check on update"
  fi

  sync_app_from_git
  prepare_env "${RESERVED_PORT}"
  build_app
  write_fpm_pool
  write_nginx_site
  ensure_scheduler
  write_queue_unit
  # Restart queue so workers load newly pulled code (skip if unit not installed yet).
  if systemctl is-active --quiet nmf-tutors-queue.service 2>/dev/null; then
    systemctl restart nmf-tutors-queue.service
    ok "Queue worker restarted to load new code"
  elif systemctl list-unit-files nmf-tutors-queue.service >/dev/null 2>&1; then
    systemctl restart nmf-tutors-queue.service 2>/dev/null || true
  fi
  maybe_ssl
  print_summary "${RESERVED_PORT}"
}

main "$@"
