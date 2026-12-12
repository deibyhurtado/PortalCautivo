#!/usr/bin/env bash
# Muro del portal cautivo + NAT + limitador. Coexiste con Docker (cadenas propias).
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
SET="portal_auth"; CMT="portalcautivo"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi
echo "[*] LAN=$LAN_IF  WAN=$WAN_IF  subred=$SUBNET  portal=:$PORTAL_PORT"

ipset create "$SET" hash:ip timeout 0 -exist
sysctl -w net.ipv4.ip_forward=1 >/dev/null

# limpiar ejecucion previa nuestra (idempotente), conservando la lista
"$DIR/firewall-down.sh" --keep-set >/dev/null 2>&1 || true

# ===== NAT: redireccion al portal (solo NO autorizados) =====
iptables -t nat -N PORTAL_PRE 2>/dev/null || true
iptables -t nat -F PORTAL_PRE
iptables -t nat -A PORTAL_PRE -p tcp --dport 80 -m set ! --match-set "$SET" src \
    -j REDIRECT --to-ports "$PORTAL_PORT"
iptables -t nat -I PREROUTING -i "$LAN_IF" -m comment --comment "$CMT" -j PORTAL_PRE

# ===== NAT: salida a Internet para la subred =====
iptables -t nat -A POSTROUTING -s "$SUBNET" -o "$WAN_IF" -m comment --comment "$CMT" -j MASQUERADE

# ===== FILTER: control de reenvio =====
iptables -N PORTAL_FWD 2>/dev/null || true
iptables -F PORTAL_FWD
iptables -A PORTAL_FWD -m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT
iptables -A PORTAL_FWD -m set --match-set "$SET" src -j ACCEPT
iptables -A PORTAL_FWD -p tcp --dport 443 -j REJECT --reject-with tcp-reset
iptables -A PORTAL_FWD -j DROP
iptables -I FORWARD -i "$LAN_IF" -o "$WAN_IF" -m comment --comment "$CMT" -j PORTAL_FWD
iptables -I FORWARD -i "$WAN_IF" -o "$LAN_IF" -m conntrack --ctstate ESTABLISHED,RELATED \
    -m comment --comment "$CMT" -j ACCEPT

# ===== INPUT: DNS/DHCP y portal en el propio AP =====
iptables -I INPUT -i "$LAN_IF" -p udp -m multiport --dports 53,67 -m comment --comment "$CMT" -j ACCEPT
iptables -I INPUT -i "$LAN_IF" -p tcp --dport 53 -m comment --comment "$CMT" -j ACCEPT
iptables -I INPUT -i "$LAN_IF" -p tcp -m multiport --dports 80,"$PORTAL_PORT" -m comment --comment "$CMT" -j ACCEPT

# ===== LIMITADOR DE VELOCIDAD (tc HTB) =====
for DEV in "$LAN_IF" "$WAN_IF"; do
    tc qdisc del dev "$DEV" root 2>/dev/null || true
    tc qdisc add dev "$DEV" root handle 1: htb default 999
    tc class add dev "$DEV" parent 1: classid 1:999 htb rate 1000mbit
done

echo "[OK] Muro activo. No autorizados -> portal; autorizados -> Internet (con limite por cliente)."
