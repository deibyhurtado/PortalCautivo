#!/usr/bin/env bash
# COMPATIBILIDAD: este script quedo sustituido por ./portal en la raiz.
# Redirige al controlador unico, traduciendo los comandos antiguos.
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
case "${1:-}" in
    up)   shift; exec "$ROOT/portal" start   "$@" ;;
    down) shift; exec "$ROOT/portal" stop    "$@" ;;
    "")   exec "$ROOT/portal" ;;
    *)    exec "$ROOT/portal" "$@" ;;
esac
