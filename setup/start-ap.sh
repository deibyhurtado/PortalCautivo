#!/usr/bin/env bash
# Levanta el AP (hostapd) + DHCP/DNS (dnsmasq). Genera las configs desde portal.env.
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
# shellcheck source=/dev/null
source "$DIR/lib-conf.sh"
ROOT="$(cd "$DIR/.." && pwd)"; RUN="$ROOT/run"; mkdir -p "$RUN"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi
echo "[*] Interfaz: $LAN_IF   IP del AP: $AP_IP   SSID: $SSID"

# 1. Que NetworkManager no gestione la interfaz del AP.
nmcli dev set "$LAN_IF" managed no 2>/dev/null || true

# 2. Interfaz + IP estatica.
ip link set "$LAN_IF" down
iw dev "$LAN_IF" set type managed
ip addr flush dev "$LAN_IF"
ip addr add "$AP_IP/24" dev "$LAN_IF"
ip link set "$LAN_IF" up

# 3-4. Generar configs (red abierta; dnsmasq atado solo a la interfaz del AP).
gen_hostapd_conf "$RUN/hostapd.conf"
gen_dnsmasq_conf "$RUN/dnsmasq.conf"

# Permisos sanos del dir run (NO sticky-world-writable) y logs limpios.
chown "$PORTAL_USER":"$PORTAL_USER" "$RUN" 2>/dev/null || true
chmod 0775 "$RUN" 2>/dev/null || true
rm -f "$RUN/hostapd.log" "$RUN/dnsmasq.log" 2>/dev/null || true

# 5. Arrancar hostapd (segundo plano) y re-asegurar IP.
# Primero matar cualquier hostapd previo DEL PROYECTO que pudiera retener la
# interfaz (por pid-file y por cmdline, cubriendo cualquier forma de ruta).
pkill -F "$RUN/hostapd.pid" 2>/dev/null || true
for pid in $(pgrep -f -- "run/hostapd.conf" 2>/dev/null); do kill -TERM "$pid" 2>/dev/null || true; done
sleep 0.3
hostapd -B -P "$RUN/hostapd.pid" -f "$RUN/hostapd.log" "$RUN/hostapd.conf"
sleep 2
if ! kill -0 "$(cat "$RUN/hostapd.pid" 2>/dev/null)" 2>/dev/null; then
  echo "[ERROR] hostapd no logro emitir. Ultimas lineas del log:" >&2
  tail -n 15 "$RUN/hostapd.log" >&2
  exit 1
fi
ip addr replace "$AP_IP/24" dev "$LAN_IF"

# 6. Arrancar dnsmasq (segundo plano, como $PORTAL_USER para que pueda escribir run/).
pkill -F "$RUN/dnsmasq.pid" 2>/dev/null || true
for pid in $(pgrep -f -- "run/dnsmasq.conf" 2>/dev/null); do kill -TERM "$pid" 2>/dev/null || true; done
dnsmasq -C "$RUN/dnsmasq.conf" --pid-file="$RUN/dnsmasq.pid" \
        --log-facility="$RUN/dnsmasq.log" --user="$PORTAL_USER"

echo "[OK] AP '$SSID' arriba en $LAN_IF ($AP_IP)."
