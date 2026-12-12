#!/usr/bin/env bash
# ============================================================================
#  PortalCautivo - Instalador principal
#  Uso:  sudo ./install.sh
#  Prepara el proyecto en Debian: dependencias, permisos, asistente de
#  configuracion y permisos administrativos. NO arranca el AP.
# ============================================================================
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SETUP="$ROOT/setup"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root:  sudo bash install.sh"; exit 1; fi

# Asegurar el bit de ejecucion (al clonar/descargar se puede perder).
chmod +x "$ROOT/portal" "$SETUP"/*.sh "$ROOT"/bin/*.sh 2>/dev/null || true

echo "==================================================="
echo "  Instalador de PortalCautivo"
echo "==================================================="

# --- 1. Detectar Debian y version ---
if [[ -r /etc/os-release ]]; then
    # shellcheck source=/dev/null
    . /etc/os-release
    echo "Sistema: ${PRETTY_NAME:-desconocido}"
    case "${ID:-}${ID_LIKE:-}" in
        *debian*|*ubuntu*|*raspbian*) : ;;
        *) read -r -p "No parece Debian. Continuar igualmente? [s/N]: " a
           [[ "${a,,}" == s* ]] || { echo "Cancelado."; exit 1; } ;;
    esac
else
    echo "No se pudo leer /etc/os-release; continuo con cautela."
fi

# --- 2. Dependencias (instalar SOLO las que falten; sin upgrade ni remove) ---
declare -A PKG=( [hostapd]=hostapd [dnsmasq]=dnsmasq [iptables]=iptables
                 [ipset]=ipset [iw]=iw [tc]=iproute2 [php]=php-cli [curl]=curl )
missing=()
for bin in "${!PKG[@]}"; do command -v "$bin" >/dev/null || missing+=("${PKG[$bin]}"); done
# quitar duplicados
if ((${#missing[@]})); then
    mapfile -t missing < <(printf '%s\n' "${missing[@]}" | sort -u)
    echo "Dependencias faltantes: ${missing[*]}"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update
    apt-get install -y --no-install-recommends "${missing[@]}"
else
    echo "Todas las dependencias ya estan instaladas."
fi

# --- 3-4. Directorios y permisos ---
mkdir -p "$ROOT/run" "$ROOT/www/data/assets"
chmod +x "$SETUP"/*.sh "$ROOT"/bin/*.sh "$ROOT"/install.sh "$ROOT"/portal 2>/dev/null || true
echo "Permisos de ejecucion aplicados."

# --- 5. Config local desde plantilla si falta ---
[[ -f "$SETUP/portal.env" ]] || cp "$SETUP/portal.env.example" "$SETUP/portal.env"

# --- 6. Asistente de configuracion ---
run_wizard=1
if [[ -f "$SETUP/portal.env" ]] && grep -q '^ADMIN_USER=' "$SETUP/portal.env" 2>/dev/null \
   && grep -q "ADMIN_PASS_HASH', *'[^']\+'" "$ROOT/www/lib/config.local.php" 2>/dev/null; then
    read -r -p "Ya existe configuracion. Reconfigurar? [s/N]: " a
    [[ "${a,,}" == s* ]] || run_wizard=0
fi
if (( run_wizard )); then
    "$SETUP/configure.sh" || { echo "Asistente cancelado/fallido."; exit 1; }
fi

# --- 7. Permisos administrativos (scripts root + sudo acotado) ---
"$SETUP/install-sudoers.sh"

# --- 8. Integracion: NetworkManager ignora la interfaz del AP ---
# shellcheck source=/dev/null
source "$SETUP/portal.env"
# asegurar que www/data pertenece al usuario del portal (lo escribe el panel)
chown -R "$PORTAL_USER":"$PORTAL_USER" "$ROOT/www/data" 2>/dev/null || true
chmod 0700 "$ROOT/www/data" 2>/dev/null || true
chmod 0755 "$ROOT/www/data/assets" 2>/dev/null || true
if command -v nmcli >/dev/null; then
    printf '[keyfile]\nunmanaged-devices=interface-name:%s\n' "$LAN_IF" \
        > /etc/NetworkManager/conf.d/99-portal-unmanaged.conf
    systemctl reload NetworkManager 2>/dev/null || true
    echo "NetworkManager configurado para ignorar $LAN_IF."
fi

# --- 9. Comprobaciones ---
echo "Comprobaciones:"
for f in "$ROOT"/www/*.php "$ROOT"/www/lib/*.php; do php -l "$f" >/dev/null 2>&1 || echo "  ! error PHP en $f"; done
bash -n "$ROOT/portal" && echo "  OK controlador ./portal"
[[ -f "$ROOT/www/lib/config.local.php" ]] && echo "  OK secreto presente"

echo
echo "[OK] Instalacion completa. El AP NO esta activo (asi se pidio)."
echo "   Arrancar:   sudo $ROOT/portal start"
echo "   Estado:     sudo $ROOT/portal status"
echo "   Reconfigurar: sudo $SETUP/configure.sh"
echo "   Desinstalar:  sudo $SETUP/uninstall.sh"
echo
echo "   Portal:  http://${AP_IP}:${PORTAL_PORT}/"
echo "   Panel:   http://${AP_IP}:${PORTAL_PORT}/${ADMIN_PATH:-panel}/   (ruta privada; no la publiques)"
