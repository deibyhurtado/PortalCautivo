#!/usr/bin/env bash
# Funciones compartidas: generacion de configs y validacion de SSID.
# Se usa desde start-ap.sh y desde ./portal (no duplicar plantillas).
# Requiere que las variables de portal.env ya esten en el entorno.

gen_hostapd_conf() {
    local out="$1"
    cat >"$out" <<EOF
interface=$LAN_IF
driver=nl80211
ctrl_interface=/run/hostapd
ctrl_interface_group=0
ssid=$SSID
hw_mode=g
channel=$CHANNEL
auth_algs=1
wmm_enabled=1
ignore_broadcast_ssid=0
ap_isolate=1
EOF
}

gen_dnsmasq_conf() {
    local out="$1"
    cat >"$out" <<EOF
interface=$LAN_IF
bind-dynamic
listen-address=$AP_IP
dhcp-range=$DHCP_START,$DHCP_END,255.255.255.0,1h
dhcp-option=option:router,$AP_IP
dhcp-option=option:dns-server,$AP_IP
dhcp-authoritative
no-resolv
server=1.1.1.1
server=8.8.8.8
log-dhcp
EOF
}

# Valida un SSID. Devuelve 0 si es valido; imprime el motivo y devuelve 1 si no.
# Reglas: 1..32 bytes, sin caracteres de control, sin " \ ` $ (evita inyeccion
# en portal.env y en hostapd.conf). Se permiten espacios y el resto de imprimibles.
validate_ssid() {
    local s="$1" bytes
    bytes="$(printf %s "$s" | wc -c)"
    if (( bytes < 1 || bytes > 32 )); then
        echo "SSID invalido: debe tener entre 1 y 32 bytes (tiene $bytes)."; return 1
    fi
    if printf %s "$s" | LC_ALL=C grep -qP '[\x00-\x1f\x7f]'; then
        echo "SSID invalido: contiene caracteres de control."; return 1
    fi
    case "$s" in
        *'"'*|*'\'*|*'`'*|*'$'*)
            echo 'SSID invalido: no puede contener  "  \\  \`  $ .'; return 1;;
    esac
    return 0
}

# ---- Validadores de entrada (usados por el asistente) ----
valid_ipv4() {
    local ip="$1" o IFS=.
    [[ "$ip" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]] || return 1
    for o in $ip; do (( o >= 0 && o <= 255 )) || return 1; done
    return 0
}
valid_cidr() {
    local cidr="$1" ip="${1%/*}" pfx="${1#*/}"
    [[ "$cidr" == */* ]] || return 1
    valid_ipv4 "$ip" || return 1
    [[ "$pfx" =~ ^[0-9]+$ ]] && (( pfx >= 0 && pfx <= 32 ))
}
valid_port()  { [[ "$1" =~ ^[0-9]+$ ]] && (( $1 >= 1 && $1 <= 65535 )); }
valid_uint()  { [[ "$1" =~ ^[0-9]+$ ]]; }
valid_iface() { [[ -n "$1" && -e "/sys/class/net/$1" ]]; }
valid_user()  { id "$1" >/dev/null 2>&1; }
valid_channel(){ [[ "$1" =~ ^[0-9]+$ ]] && (( $1 >= 1 && $1 <= 14 )); }
# Etiqueta de texto segura: 1..64 bytes, sin control ni  "  \  `  $
valid_label() {
    local s="$1" n; n="$(printf %s "$s" | wc -c)"
    (( n >= 1 && n <= 64 )) || return 1
    printf %s "$s" | LC_ALL=C grep -qP '[\x00-\x1f\x7f]' && return 1
    case "$s" in *'"'*|*'\'*|*'`'*|*'$'*) return 1;; esac
    return 0
}
# Nombre de carpeta simple (sin / ni .. ni caracteres raros)
valid_dirname() { [[ "$1" =~ ^[A-Za-z0-9_-]+$ ]]; }
# Modo de funcionamiento del portal
valid_mode() { [[ "$1" == "autorizacion" || "$1" == "redireccion" ]]; }
# Ruta del panel admin: letras/numeros/_-, 3..64 caracteres
valid_adminpath() { [[ "$1" =~ ^[A-Za-z0-9_-]{3,64}$ ]]; }
# Destino de redireccion: status | sitio | destino | URL http(s)
valid_redirect() {
    case "$1" in
        status|sitio|destino) return 0;;
        http://*|https://*) [[ "$1" != *'"'* && "$1" != *' '* ]];;
        *) return 1;;
    esac
}
