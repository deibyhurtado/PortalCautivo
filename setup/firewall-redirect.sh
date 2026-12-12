#!/usr/bin/env bash
# ============================================================================
#  MODO B - Firewall de SOLO REDIRECCION (jardin vallado)
#  No concede sesiones. La red NO da Internet completo: solo deja alcanzar los
#  dominios permitidos por el admin (+ el del destino activo). El resto del HTTP
#  se redirige al portal, que manda el navegador al destino configurado.
#  HTTPS a destinos no permitidos simplemente no conecta (no se intercepta).
#  Reversible por firewall-down.sh (mismas cadenas/comentario). Coexiste con Docker.
# ============================================================================
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/.." && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
SET="portal_garden"; CMT="portalcautivo"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi
echo "[*] MODO B (solo redireccion)  LAN=$LAN_IF WAN=$WAN_IF portal=:$PORTAL_PORT"

# limpiar ejecucion previa nuestra (idempotente)
"$DIR/firewall-down.sh" >/dev/null 2>&1 || true

# ===== Jardin vallado: IPs de los dominios permitidos =====
ipset create "$SET" hash:ip timeout 0 -exist
ipset flush "$SET"
HOSTS="$(php "$ROOT/www/lib/garden-hosts.php" 2>/dev/null || true)"
if [[ -n "$HOSTS" ]]; then
    while IFS= read -r h; do
        [[ -z "$h" ]] && continue
        # resolver a IPv4 (sin ejecutar nada construido con $h)
        for ip in $(getent ahostsv4 "$h" 2>/dev/null | awk '{print $1}' | sort -u); do
            ipset add "$SET" "$ip" -exist
        done
    done <<< "$HOSTS"
fi
echo "[*] dominios permitidos: $(echo "$HOSTS" | tr '\n' ' ')"

sysctl -w net.ipv4.ip_forward=1 >/dev/null

# ===== NAT: HTTP a dominios NO permitidos -> portal =====
iptables -t nat -N PORTAL_PRE 2>/dev/null || true
iptables -t nat -F PORTAL_PRE
iptables -t nat -A PORTAL_PRE -p tcp --dport 80 -m set ! --match-set "$SET" dst \
    -j REDIRECT --to-ports "$PORTAL_PORT"
iptables -t nat -I PREROUTING -i "$LAN_IF" -m comment --comment "$CMT" -j PORTAL_PRE

# ===== NAT: salida (necesaria para alcanzar el jardin) =====
iptables -t nat -A POSTROUTING -s "$SUBNET" -o "$WAN_IF" -m comment --comment "$CMT" -j MASQUERADE

# ===== FILTER: solo se reenvia hacia el jardin =====
iptables -N PORTAL_FWD 2>/dev/null || true
iptables -F PORTAL_FWD
iptables -A PORTAL_FWD -m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT
iptables -A PORTAL_FWD -m set --match-set "$SET" dst -j ACCEPT
iptables -A PORTAL_FWD -j DROP
iptables -I FORWARD -i "$LAN_IF" -o "$WAN_IF" -m comment --comment "$CMT" -j PORTAL_FWD
iptables -I FORWARD -i "$WAN_IF" -o "$LAN_IF" -m conntrack --ctstate ESTABLISHED,RELATED \
    -m comment --comment "$CMT" -j ACCEPT

# ===== INPUT: DNS/DHCP y portal en el propio AP =====
iptables -I INPUT -i "$LAN_IF" -p udp -m multiport --dports 53,67 -m comment --comment "$CMT" -j ACCEPT
iptables -I INPUT -i "$LAN_IF" -p tcp --dport 53 -m comment --comment "$CMT" -j ACCEPT
iptables -I INPUT -i "$LAN_IF" -p tcp -m multiport --dports 80,"$PORTAL_PORT" -m comment --comment "$CMT" -j ACCEPT

echo "[OK] Modo B activo. Solo se alcanzan los dominios permitidos; el resto va al portal."
