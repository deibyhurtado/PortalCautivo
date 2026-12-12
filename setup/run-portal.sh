#!/usr/bin/env bash
# Lanza el portal PHP en primer plano (como usuario normal, NO root).
set -euo pipefail
DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
cd "$DIR/../www"
echo "[*] Portal en http://$AP_IP:$PORTAL_PORT   (Ctrl+C para parar)"
echo "    Admin:  http://$AP_IP:$PORTAL_PORT/admin/"
exec php -S "$AP_IP:$PORTAL_PORT" router.php
