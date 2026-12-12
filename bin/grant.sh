#!/usr/bin/env bash
# Autoriza a un cliente: grant.sh <IP> <segundos> [rate_kbit]
#   <segundos>  tiempo maximo de conexion (el ipset expira solo)
#   [rate_kbit] limite de velocidad por cliente (subida y bajada); 0 = sin limite
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/../setup/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/../setup/portal.env.example"
# shellcheck source=/dev/null
[[ -f "$ENVF" ]] && source "$ENVF"
: "${LAN_IF:?falta LAN_IF en portal.env}"
: "${WAN_IF:?falta WAN_IF en portal.env}"
: "${AP_IP:?falta AP_IP en portal.env}"
SET="portal_auth"; CMT="portalcautivo"
PREFIX="${AP_IP%.*}"; RE="^${PREFIX//./\\.}\\.[0-9]{1,3}$"   # subred /24 segun AP_IP

IP="${1:?uso: grant.sh <IP> <segundos> [rate_kbit]}"
SECS="${2:?falta <segundos>}"
RATE="${3:-0}"

# --- validacion estricta de entradas ---
[[ "$IP" =~ $RE ]] || { echo "IP fuera de la subred del portal: $IP" >&2; exit 2; }
[[ "$SECS" =~ ^[0-9]+$ ]] || { echo "segundos invalidos" >&2; exit 2; }
[[ "$RATE" =~ ^[0-9]+$ ]] || RATE=0
MINOR="$(awk -F. '{print $4}' <<<"$IP")"
(( MINOR >= 2 && MINOR <= 254 )) || { echo "octeto fuera de rango" >&2; exit 2; }

# 1. autorizar en el muro (con tiempo maximo)
ipset add "$SET" "$IP" timeout "$SECS" -exist

# 2. limite de velocidad por cliente
if [[ "$RATE" -gt 0 ]]; then
  tc class replace dev "$LAN_IF" parent 1: classid "1:$MINOR" htb rate "${RATE}kbit" ceil "${RATE}kbit"
  tc class replace dev "$WAN_IF" parent 1: classid "1:$MINOR" htb rate "${RATE}kbit" ceil "${RATE}kbit"
  iptables -t mangle -D POSTROUTING -o "$LAN_IF" -d "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR" 2>/dev/null || true
  iptables -t mangle -A POSTROUTING -o "$LAN_IF" -d "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR"
  iptables -t mangle -D POSTROUTING -o "$WAN_IF" -s "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR" 2>/dev/null || true
  iptables -t mangle -A POSTROUTING -o "$WAN_IF" -s "$IP" -m comment --comment "$CMT" -j CLASSIFY --set-class "1:$MINOR"
fi

echo "OK autorizado $IP por ${SECS}s (limite ${RATE}kbit)"
