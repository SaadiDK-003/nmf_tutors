#!/usr/bin/env bash
# =============================================================================
# Issue / renew Let's Encrypt SSL for NMF Tutors via Certbot + Nginx
#
# Prerequisites:
#   1. DNS A record(s) for the domain (and www if INCLUDE_WWW=1) point to this VPS
#   2. Nginx site for the domain is already enabled (run deploy/vps-setup.sh first)
#   3. Port 80 is reachable from the internet (HTTP-01 challenge)
#
# Usage:
#   sudo bash deploy/ssl-certbot.sh
#   sudo DOMAIN=nmftutors.com INCLUDE_WWW=1 bash deploy/ssl-certbot.sh
#   sudo EMAIL=you@example.com bash deploy/ssl-certbot.sh
#
# Idempotent: skips certbot when a live cert already exists (unless FORCE_SSL=1).
# =============================================================================

set -euo pipefail

DOMAIN="${DOMAIN:-nmftutors.com}"
INCLUDE_WWW="${INCLUDE_WWW:-1}"
EMAIL="${EMAIL:-}"
NGINX_SITE="${NGINX_SITE:-nmf-tutors}"
FORCE_SSL="${FORCE_SSL:-0}"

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

[[ "${EUID}" -eq 0 ]] || die "Run as root: sudo bash deploy/ssl-certbot.sh"

command -v nginx >/dev/null 2>&1 || die "nginx is not installed"
[[ -f "/etc/nginx/sites-enabled/${NGINX_SITE}" || -L "/etc/nginx/sites-enabled/${NGINX_SITE}" ]] \
  || die "Nginx site '${NGINX_SITE}' is not enabled. Run deploy/vps-setup.sh first."

if [[ "${FORCE_SSL}" != "1" ]] \
  && [[ -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]] \
  && [[ -f "/etc/letsencrypt/live/${DOMAIN}/privkey.pem" ]]; then
  ok "Live certificate already exists for ${DOMAIN} — skipping certbot"
  ok "Force renew with: FORCE_SSL=1 sudo -E bash deploy/ssl-certbot.sh"
  exit 0
fi

log "Installing certbot (skip if already present)"
if ! dpkg -s certbot >/dev/null 2>&1; then
  apt-get update -y
  DEBIAN_FRONTEND=noninteractive apt-get install -y certbot python3-certbot-nginx
else
  ok "certbot already installed"
fi
if ! dpkg -s python3-certbot-nginx >/dev/null 2>&1; then
  DEBIAN_FRONTEND=noninteractive apt-get install -y python3-certbot-nginx
fi

log "Checking nginx config"
nginx -t

log "Requesting certificate for ${SERVER_NAMES}"
CERTBOT_ARGS=(--nginx "${CERTBOT_DOMAIN_ARGS[@]}" --redirect --non-interactive --agree-tos)

if [[ -n "${EMAIL}" ]]; then
  CERTBOT_ARGS+=(--email "${EMAIL}")
else
  CERTBOT_ARGS+=(--register-unsafely-without-email)
  warn "No EMAIL set — registering without email. Prefer: EMAIL=you@example.com sudo -E bash deploy/ssl-certbot.sh"
fi

if certbot "${CERTBOT_ARGS[@]}"; then
  ok "TLS enabled: https://${DOMAIN}"
else
  die "Certbot failed. Confirm DNS for ${SERVER_NAMES} points here and port 80 is open, then retry."
fi

log "Enabling auto-renewal timer"
systemctl enable --now certbot.timer >/dev/null 2>&1 || true
systemctl status certbot.timer --no-pager || true

log "Dry-run renewal check"
certbot renew --dry-run || warn "Renewal dry-run reported issues — check later with: certbot renew"

cat <<EOF

=============================================================================
SSL ready
=============================================================================
Site:     https://${DOMAIN}
Names:    ${SERVER_NAMES}
Certs:    /etc/letsencrypt/live/${DOMAIN}/
Renewal:  systemctl list-timers | grep certbot
Manual:   certbot renew
=============================================================================
EOF
