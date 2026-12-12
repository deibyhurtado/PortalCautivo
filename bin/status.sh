#!/usr/bin/env bash
# Informe de estado de SOLO LECTURA para el panel (se ejecuta como root via sudo -n).
# No acepta argumentos ni modifica nada. Devuelve JSON con hechos del sistema.
# Sin -e: aunque un comando falle (AP parado, sin permisos), SIEMPRE imprime JSON.
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/.." && pwd)"
RUN="$ROOT/run"
ENVF="$ROOT/setup/portal.env"; [[ -f "$ENVF" ]] || ENVF="$ROOT/setup/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"

running() { pgrep -f -- "$1" >/dev/null 2>&1 && echo true || echo false; }

HOSTAPD="$(running "run/hostapd.conf")"
DNSMASQ="$(running "run/dnsmasq.conf")"
PHP="$(running "php -S $AP_IP:$PORTAL_PORT")"

AP_STATE="$(hostapd_cli -i "$LAN_IF" status 2>/dev/null | sed -n 's/^state=//p' | head -1)"
FW_RULES="$(iptables-save 2>/dev/null | grep -c portalcautivo || true)"
TC="$(tc qdisc show dev "$LAN_IF" 2>/dev/null | grep -q htb && echo true || echo false)"
AUTH_COUNT="$(ipset list portal_auth 2>/dev/null | grep -cE '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+' || true)"
GARDEN_COUNT="$(ipset list portal_garden 2>/dev/null | grep -cE '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+' || true)"

printf '{"hostapd":%s,"dnsmasq":%s,"php":%s,"ap_state":"%s","fw_rules":%s,"tc":%s,"auth_count":%s,"garden_count":%s}\n' \
    "$HOSTAPD" "$DNSMASQ" "$PHP" "${AP_STATE:-}" "${FW_RULES:-0}" "$TC" "${AUTH_COUNT:-0}" "${GARDEN_COUNT:-0}"
