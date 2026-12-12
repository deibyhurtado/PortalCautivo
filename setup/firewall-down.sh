#!/usr/bin/env bash
# Quita SOLO las reglas del portal (marcadas con comentario) y el tc. No toca Docker.
# Con --keep-set conserva la lista de autorizados.
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
SET="portal_auth"; CMT="portalcautivo"
KEEP_SET=0; [[ "${1:-}" == "--keep-set" ]] && KEEP_SET=1

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi

del_by_comment() {
  local table="$1" chain="$2" line spec
  iptables -t "$table" -S "$chain" 2>/dev/null | grep -- "--comment $CMT" | while read -r line; do
    spec="${line/#-A /-D }"
    # shellcheck disable=SC2086
    iptables -t "$table" $spec 2>/dev/null || true
  done
}

for pair in "nat:PREROUTING" "nat:POSTROUTING" "filter:FORWARD" "filter:INPUT" "mangle:POSTROUTING"; do
  del_by_comment "${pair%%:*}" "${pair##*:}"
done

iptables -t nat -F PORTAL_PRE 2>/dev/null || true
iptables -t nat -X PORTAL_PRE 2>/dev/null || true
iptables -F PORTAL_FWD 2>/dev/null || true
iptables -X PORTAL_FWD 2>/dev/null || true

for DEV in "$LAN_IF" "$WAN_IF"; do
  tc qdisc del dev "$DEV" root 2>/dev/null || true
done

# el jardin vallado (modo B) se destruye siempre; se reconstruye al activar modo B
ipset destroy portal_garden 2>/dev/null || true

if [[ $KEEP_SET -eq 0 ]]; then
  ipset destroy "$SET" 2>/dev/null || true
  echo "[OK] Muro retirado y lista de autorizados vaciada."
else
  echo "[OK] Muro retirado (lista conservada)."
fi
