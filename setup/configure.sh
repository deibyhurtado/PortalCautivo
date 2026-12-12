#!/usr/bin/env bash
# ============================================================================
#  PortalCautivo - Asistente de configuracion
#  Uso:  sudo ./setup/configure.sh
#  Pregunta cada parametro, lo valida y escribe la configuracion centralizada
#  (setup/portal.env) y el unico secreto (www/lib/config.local.php).
#  No arranca el AP. Hace copia de seguridad antes de sobrescribir.
# ============================================================================
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/.." && pwd)"
# shellcheck source=/dev/null
source "$DIR/lib-conf.sh"
ENVF="$DIR/portal.env"
CFG="$ROOT/www/lib/config.local.php"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root:  sudo $0"; exit 1; fi

# Cargar valores actuales como defaults (si existen).
[[ -f "$ENVF" ]] && { set -a; # shellcheck source=/dev/null
  source "$ENVF"; set +a; }

# Defaults razonables si es primera vez.
LAN_IF="${LAN_IF:-}"; WAN_IF="${WAN_IF:-}"; SSID="${SSID:-Portal-Demo}"
CHANNEL="${CHANNEL:-6}"; AP_IP="${AP_IP:-192.168.50.1}"
SUBNET="${SUBNET:-192.168.50.0/24}"; DHCP_START="${DHCP_START:-192.168.50.10}"
DHCP_END="${DHCP_END:-192.168.50.200}"; PORTAL_PORT="${PORTAL_PORT:-8080}"
PORTAL_USER="${PORTAL_USER:-${SUDO_USER:-root}}"; PORTAL_NAME="${PORTAL_NAME:-Portal-Demo}"
PORTAL_MODE="${PORTAL_MODE:-autorizacion}"; SITE_DIR="${SITE_DIR:-sitio}"
ADMIN_PATH="${ADMIN_PATH:-panel}"
SESSION_SECS="${SESSION_SECS:-600}"; RATE_KBIT="${RATE_KBIT:-2048}"
REDIRECT_TARGET="${REDIRECT_TARGET:-status}"; REDIRECT_NAME="${REDIRECT_NAME:-}"
ADMIN_USER="${ADMIN_USER:-admin}"

# ask VAR "Prompt" "default" validador  -> repite hasta validar
ask() {
    local var="$1" prompt="$2" def="$3" vfn="$4" ans
    while :; do
        read -r -p "  $prompt [${def}]: " ans
        ans="${ans:-$def}"
        if [[ -z "$vfn" ]] || "$vfn" "$ans" >/dev/null 2>&1; then printf -v "$var" '%s' "$ans"; return; fi
        echo "    ! valor invalido, intenta de nuevo"
    done
}

# --- Modo rapido: solo pide SSID + contrasena, el resto por defecto ---
QUICK=0
case "${1:-}" in --quick|-q) QUICK=1 ;; esac
force_pass=0

detect_wan() { ip route show default 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="dev"){print $(i+1); exit}}'; }
list_wifi()  { for d in /sys/class/net/*; do [[ -e $d/wireless || -d $d/phy80211 ]] && echo "${d##*/}"; done; }
detect_lan() { local wan="$1" i; for i in $(list_wifi); do [[ "$i" != "$wan" ]] && { echo "$i"; return; }; done; }
rand_suffix() { tr -dc 'a-f0-9' </dev/urandom 2>/dev/null | head -c6; }

# ¿El hardware soporta modo AP? (phy global; no por interfaz de forma fiable)
AP_SUPPORTED=-1
ap_capable() {
    (( AP_SUPPORTED >= 0 )) || { iw list 2>/dev/null | grep -qE '[[:space:]]\* AP$' && AP_SUPPORTED=1 || AP_SUPPORTED=0; }
    return $(( AP_SUPPORTED == 1 ? 0 : 1 ))
}

# Imprime una tabla numerada de interfaces y rellena el array IFACES (por indice).
list_ifaces_table() {
    IFACES=(); local i=0 n d type state ip
    echo "    #  interfaz           tipo   estado    IP               AP"
    for d in /sys/class/net/*; do
        n="${d##*/}"; [[ "$n" == lo ]] && continue
        IFACES+=("$n")
        if [[ -e $d/wireless || -d $d/phy80211 ]]; then type="wifi"; else type="cable"; fi
        state="$(cat "$d/operstate" 2>/dev/null || echo '?')"
        ip="$(ip -o -4 addr show "$n" 2>/dev/null | awk '{print $4}' | paste -sd, -)"
        local apc="-"
        [[ "$type" == wifi ]] && { ap_capable && apc="si" || apc="?"; }
        printf "    %2d) %-18s %-5s %-8s %-15s %s\n" "$((++i))" "$n" "$type" "$state" "${ip:-sin-IP}" "$apc"
    done
}

# Selector: pick_iface VAR "Prompt" "default"  (acepta numero de la tabla o nombre)
pick_iface() {
    local var="$1" prompt="$2" def="$3" sel
    while :; do
        read -r -p "  $prompt (numero o nombre) [${def}]: " sel
        sel="${sel:-$def}"
        if [[ "$sel" =~ ^[0-9]+$ ]]; then
            if (( sel>=1 && sel<=${#IFACES[@]} )); then sel="${IFACES[$((sel-1))]}"; else echo "    ! numero fuera de rango"; continue; fi
        fi
        if valid_iface "$sel" >/dev/null 2>&1; then printf -v "$var" '%s' "$sel"; return; fi
        echo "    ! interfaz inexistente o no valida, intenta de nuevo"
    done
}

echo "============================================"
echo "  Asistente de configuracion - PortalCautivo"
echo "============================================"
echo "Interfaces de red detectadas:"
echo "  Wi-Fi: $(for d in /sys/class/net/*; do [[ -e $d/wireless || -d $d/phy80211 ]] && echo -n "${d##*/} "; done)"
echo "  Todas: $(for d in /sys/class/net/*; do n=${d##*/}; [[ $n == lo ]] || echo -n "$n "; done)"
echo

if (( QUICK )); then
    echo "[Configuracion rapida]  Solo te pedire el nombre de la red y la contrasena."
    echo "Detectando red automaticamente..."
    WAN_IF="$(detect_wan)"
    [[ -n "$WAN_IF" ]] || { echo "  ! No detecto salida a Internet (WAN). Usa el asistente completo: sudo ./setup/configure.sh"; exit 2; }
    LAN_IF="$(detect_lan "$WAN_IF")"
    [[ -n "$LAN_IF" ]] || { echo "  ! No hay una 2a interfaz Wi-Fi libre para el AP. Usa el asistente completo."; exit 2; }
    valid_iface "$LAN_IF" >/dev/null 2>&1 || { echo "  ! interfaz del AP no valida ($LAN_IF)."; exit 2; }
    echo "  AP (emite el Wi-Fi):   $LAN_IF"
    echo "  Internet (salida WAN): $WAN_IF"
    echo
    ask SSID "Nombre de la red (SSID)" "$SSID" validate_ssid
    # ruta del panel no adivinable (si aun es el valor por defecto)
    if [[ "$ADMIN_PATH" == "panel" || -z "$ADMIN_PATH" ]]; then
        s="$(rand_suffix)"; ADMIN_PATH="panel-${s:-$RANDOM}"
    fi
    force_pass=1
else
    echo "[Interfaces de red]"
    list_ifaces_table
    auto_wan="$(detect_wan)"; auto_lan="$(detect_lan "$auto_wan")"
    echo "  Sugerencia automatica ->  AP: ${auto_lan:-?}   WAN: ${auto_wan:-?}"
    echo "  (pulsa Enter para aceptar la sugerencia, o elige por numero/nombre)"

    echo "[Red inalambrica]"
    pick_iface LAN_IF "Interfaz Wi-Fi del AP (emite el portal)" "${LAN_IF:-$auto_lan}"
    ap_capable || echo "    aviso: no pude confirmar soporte de modo AP en este equipo; continua solo si sabes que lo admite."
    ask SSID    "Nombre de la red (SSID)" "$SSID" validate_ssid
    ask CHANNEL "Canal 2.4GHz (1-14)" "$CHANNEL" valid_channel
    ask AP_IP   "IP del AP" "$AP_IP" valid_ipv4

    echo "[Conexion]"
    pick_iface WAN_IF "Interfaz WAN (salida a Internet)" "${WAN_IF:-$auto_wan}"
    [[ "$WAN_IF" == "$LAN_IF" ]] && echo "    aviso: AP y WAN son la MISMA interfaz; normalmente deben ser distintas."
    ask SUBNET      "Subred LAN (CIDR)" "$SUBNET" valid_cidr
    ask DHCP_START  "DHCP inicio" "$DHCP_START" valid_ipv4
    ask DHCP_END    "DHCP fin" "$DHCP_END" valid_ipv4

    echo "[Portal]"
    ask PORTAL_PORT "Puerto del portal" "$PORTAL_PORT" valid_port
    ask PORTAL_USER "Usuario que ejecuta el portal (no root)" "$PORTAL_USER" valid_user
    ask PORTAL_NAME "Nombre visible del portal" "$PORTAL_NAME" valid_label
    ask PORTAL_MODE "Modo (autorizacion | redireccion)" "$PORTAL_MODE" valid_mode
    ask SITE_DIR    "Carpeta de pagina publica (dentro de www/)" "$SITE_DIR" valid_dirname

    echo "[Sesiones]"
    ask SESSION_SECS "Duracion de sesion (segundos)" "$SESSION_SECS" valid_uint
    ask RATE_KBIT    "Limite de velocidad por cliente (Kbit/s, 0=sin limite)" "$RATE_KBIT" valid_uint

    echo "[Redirecciones]"
    ask REDIRECT_TARGET "Destino tras aceptar (status | sitio | destino | URL)" "$REDIRECT_TARGET" valid_redirect
    read -r -p "  Nombre descriptivo del destino (opcional) [${REDIRECT_NAME}]: " REDIRECT_NAME_IN
    REDIRECT_NAME="${REDIRECT_NAME_IN:-$REDIRECT_NAME}"
    valid_label "$REDIRECT_NAME" >/dev/null 2>&1 || REDIRECT_NAME=""

    echo "[Administracion]"
    ask ADMIN_USER "Usuario administrador" "$ADMIN_USER" valid_label
    ask ADMIN_PATH "Ruta del panel (no adivinable, p.ej. panel-7f3a)" "$ADMIN_PATH" valid_adminpath
fi

# --- Contrasena: sin eco, sin argv, sin historial ---
HASH=""
have_hash=0
grep -q "ADMIN_PASS_HASH', *'[^']\+'" "$CFG" 2>/dev/null && have_hash=1
set_pass=1
if (( have_hash )) && (( ! force_pass )); then
    read -r -p "  Ya hay una contrasena de admin. Cambiarla? [s/N]: " a
    [[ "${a,,}" == s* ]] || set_pass=0
fi
(( force_pass )) && echo "[Contrasena del panel]"
if (( set_pass )); then
    while :; do
        read -rs -p "  Contrasena admin (min 8): " p1; echo
        read -rs -p "  Repite la contrasena: " p2; echo
        [[ "$p1" == "$p2" ]] || { echo "    ! no coinciden"; continue; }
        (( ${#p1} >= 8 )) || { echo "    ! minimo 8 caracteres"; continue; }
        break
    done
    HASH="$(printf '%s' "$p1" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')"
    PLAIN_PASS="$p1"            # solo para mostrarlo una vez al final; en disco solo queda el hash
    unset p1 p2
fi

echo
echo "== Resumen de la configuracion =="
echo "  AP (Wi-Fi):   $LAN_IF        SSID: $SSID   canal: $CHANNEL   IP AP: $AP_IP"
echo "  WAN (salida): $WAN_IF        subred: $SUBNET   DHCP: $DHCP_START-$DHCP_END"
echo "  Portal:       puerto $PORTAL_PORT   usuario $PORTAL_USER   modo $PORTAL_MODE   pagina '$SITE_DIR'"
echo "  Sesiones:     $SESSION_SECS s   velocidad $RATE_KBIT Kbit/s"
echo "  Panel admin:  /$ADMIN_PATH/   usuario $ADMIN_USER"
echo
read -r -p "¿Guardar esta configuracion? [S/n]: " _cfm
if [[ "${_cfm,,}" == n* ]]; then echo "Cancelado. No se modifico ningun archivo."; exit 0; fi

echo "Guardando configuracion..."

# --- Copias de seguridad ---
[[ -f "$ENVF" ]] && cp -a "$ENVF" "$ENVF.bak"
[[ -f "$CFG"  ]] && cp -a "$CFG"  "$CFG.bak"

# --- Escribir portal.env (valores NO secretos) ---
umask 077
cat >"$ENVF" <<EOF
# === Configuracion centralizada de PortalCautivo (generada por configure.sh) ===
# --- Red inalambrica ---
LAN_IF="$LAN_IF"
SSID="$SSID"
CHANNEL="$CHANNEL"
AP_IP="$AP_IP"
# --- Conexion ---
WAN_IF="$WAN_IF"
SUBNET="$SUBNET"
DHCP_START="$DHCP_START"
DHCP_END="$DHCP_END"
# --- Portal ---
PORTAL_PORT="$PORTAL_PORT"
PORTAL_USER="$PORTAL_USER"
PORTAL_NAME="$PORTAL_NAME"
PORTAL_MODE="$PORTAL_MODE"
SITE_DIR="$SITE_DIR"
# --- Sesiones ---
SESSION_SECS="$SESSION_SECS"
RATE_KBIT="$RATE_KBIT"
# --- Redirecciones ---
REDIRECT_TARGET="$REDIRECT_TARGET"
REDIRECT_NAME="$REDIRECT_NAME"
# --- Administracion (hash en www/lib/config.local.php) ---
ADMIN_USER="$ADMIN_USER"
ADMIN_PATH="$ADMIN_PATH"
EOF
chown "$PORTAL_USER":"$PORTAL_USER" "$ENVF" 2>/dev/null || true
chmod 600 "$ENVF"

# --- Escribir config.local.php (solo el secreto) ---
if (( set_pass )); then
    cat >"$CFG" <<PHP
<?php
// UNICO secreto. Generado por configure.sh. No subir a git.
define('ADMIN_PASS_HASH', '$HASH');
PHP
elif [[ ! -f "$CFG" ]]; then
    cp "$ROOT/www/lib/config.local.example.php" "$CFG"
fi
chown "$PORTAL_USER":"$PORTAL_USER" "$CFG" 2>/dev/null || true
chmod 600 "$CFG"

# --- Carpeta de estado editable por el panel (modo, destinos, hosts, tema, medios) ---
DATA="$ROOT/www/data"
mkdir -p "$DATA/assets"
chown -R "$PORTAL_USER":"$PORTAL_USER" "$DATA" 2>/dev/null || true
chmod 0700 "$DATA"; chmod 0755 "$DATA/assets"

echo "[OK] Configuracion guardada:"
echo "     - $ENVF (600, $PORTAL_USER)"
echo "     - $CFG (600, $PORTAL_USER)"
[[ -f "$ENVF.bak" ]] && echo "     Copia previa: $ENVF.bak"
echo
echo "  Red Wi-Fi:    $SSID"
echo "  Portal:       http://$AP_IP:$PORTAL_PORT/"
echo "  Panel admin:  http://$AP_IP:$PORTAL_PORT/$ADMIN_PATH/   (ruta privada; anotala, no la publiques)"
echo "  Usuario:      $ADMIN_USER"
if (( set_pass )); then
    echo "  Contrasena:   ${PLAIN_PASS}   (anotala ahora; NO se volvera a mostrar, en disco solo queda el hash)"
else
    echo "  Contrasena:   (sin cambios)"
fi
unset PLAIN_PASS
echo
if (( QUICK )); then
    echo "Para arrancar ahora:  sudo $ROOT/portal start"
else
    echo "No se ha arrancado el AP. Inicia con:  sudo $ROOT/portal start"
fi
