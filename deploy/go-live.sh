#!/usr/bin/env bash
set -euo pipefail

# Thin wrapper kept for older docs. Prefer:
#   sudo bash deploy/vps-setup.sh

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
exec bash "${SCRIPT_DIR}/vps-setup.sh" "$@"
