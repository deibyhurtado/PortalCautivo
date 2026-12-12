#!/usr/bin/env bash
# ============================================================================
#  PortalCautivo - Desinstalador
#  Uso:  sudo ./setup/uninstall.sh
#  Detiene SOLO los procesos del proyecto, retira sus reglas e integraciones,
#  y (con confirmacion) borra la configuracion local. No elimina paquetes del
#  sistema ni tus paginas personalizadas.
# ============================================================================
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/.." && pwd)"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root:  sudo $0"; exit 1; fi

echo "==================================================="
echo "  Desinstalador de PortalCautivo"
echo "==================================================="
read -r -p "Esto detendra el portal y quitara sus integraciones. Continuar? [s/N]: " a
[[ "${a,,}" == s* ]] || { echo "Cancelado."; exit 0; }

# --- 1. Detener solo procesos del proyecto + retirar firewall/tc/ipset ---
echo "Deteniendo portal y retirando reglas propias..."
"$ROOT/portal" stop 2>/dev/null || true
"$ROOT/portal" cleanup 2>/dev/null || true

# --- 2. Permiso sudo acotado ---
if [[ -f /etc/sudoers.d/portalcautivo ]]; then
    rm -f /etc/sudoers.d/portalcautivo
    echo "  - quitado /etc/sudoers.d/portalcautivo"
fi

# --- 3. Integracion de NetworkManager ---
if [[ -f /etc/NetworkManager/conf.d/99-portal-unmanaged.conf ]]; then
    rm -f /etc/NetworkManager/conf.d/99-portal-unmanaged.conf
    command -v systemctl >/dev/null && systemctl reload NetworkManager 2>/dev/null || true
    echo "  - interfaz devuelta a NetworkManager"
fi

# --- 4. Artefactos de ejecucion (logs, pids, confs generadas) ---
rm -f "$ROOT/run/"*.log "$ROOT/run/"*.pid "$ROOT/run/"*.conf 2>/dev/null || true
echo "  - run/ limpiado (logs, pids, configs generadas)"

# --- 5. Configuracion local (con confirmacion; se preservan paginas y datos) ---
echo
read -r -p "Borrar tambien la configuracion local (portal.env y el secreto)? [s/N]: " b
if [[ "${b,,}" == s* ]]; then
    [[ -f "$DIR/portal.env" ]] && { cp -a "$DIR/portal.env" "$DIR/portal.env.bak"; rm -f "$DIR/portal.env"; echo "  - portal.env eliminado (copia: portal.env.bak)"; }
    [[ -f "$ROOT/www/lib/config.local.php" ]] && { rm -f "$ROOT/www/lib/config.local.php"; echo "  - secreto (config.local.php) eliminado"; }
else
    echo "  - configuracion local conservada"
fi

echo
echo "[OK] Desinstalacion completada."
echo "   Se conservan: tus paginas en www/sitio/, el codigo y los paquetes del sistema."
echo "   Los scripts privilegiados de bin/ siguen presentes (ya sin regla sudo)."
