#!/usr/bin/env bash
# Revoca a un cliente: revoke.sh <IP> (quita acceso y su limite de velocidad)
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/../setup/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/../setup/portal.env.example"
# shellcheck source=/dev/null
[[ -f "$ENVF" ]] && source "$ENVF"
: "${LAN_IF:?falta LAN_IF en portal.env}"
: "${WAN_IF:?falta WAN_IF en portal.env}"
: "${AP_IP:?falta AP_IP en portal.env}"
SET="portal_auth"; CMT="portalcautivo"
PREFIX="${AP_IP%.*}"; RE="^${PREFIX//./\\.}\\.[0-9]{1,3}$"

IP="${1:?uso: revoke.sh <IP>}"
[[ "$IP" =~ $RE ]] || { echo "IP fuera de la subred del portal: $IP" >&2; exit 2; }
MINOR="$(awk -F. '{print $4}' <<<"$IP")"

ipset del "$SET" "$IP" 2>/dev/null || true
iptables -t mangle -D POSTROUTING -o "$LAN_IF" -d "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR" 2>/dev/null || true
iptables -t mangle -D POSTROUTING -o "$WAN_IF" -s "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR" 2>/dev/null || true
tc class del dev "$LAN_IF" classid "1:$MINOR" 2>/dev/null || true
tc class del dev "$WAN_IF" classid "1:$MINOR" 2>/dev/null || true
echo "OK revocado $IP"
