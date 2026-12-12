#!/usr/bin/env bash
# Detiene hostapd y dnsmasq DEL PROYECTO (identificados por su cmdline con la
# ruta run/ del proyecto, no por nombre) y quita la IP del AP.
# No modifica NetworkManager (de eso se encarga la conf unmanaged de install.sh).
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
RUN="$DIR/../run"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi

# Mata un proceso SOLO si su cmdline contiene la cadena del proyecto (verificable).
kill_owned() {
    local needle="$1" name="$2" pid found=0
    for pid in $(pgrep -f -- "$needle" 2>/dev/null); do
        [[ -r "/proc/$pid/cmdline" ]] || continue
        if tr '\0' ' ' < "/proc/$pid/cmdline" | grep -qF -- "$needle"; then
            kill -TERM "$pid" 2>/dev/null && found=1
        fi
    done
    # esperar salida; forzar si sigue vivo
    if (( found )); then
        for _ in 1 2 3 4 5; do
            pgrep -f -- "$needle" >/dev/null 2>&1 || break
            sleep 0.3
        done
        for pid in $(pgrep -f -- "$needle" 2>/dev/null); do kill -KILL "$pid" 2>/dev/null; done
        echo "  - $name detenido"
    fi
}

# Fragmento relativo: coincide con la ruta normalizada y con la antigua (setup/../run).
kill_owned "run/dnsmasq.conf" dnsmasq
kill_owned "run/hostapd.conf" hostapd

ip addr flush dev "$LAN_IF" 2>/dev/null || true
rm -f "$RUN/hostapd.pid" "$RUN/dnsmasq.pid" 2>/dev/null || true
echo "[OK] AP detenido (interfaz $LAN_IF liberada)."
