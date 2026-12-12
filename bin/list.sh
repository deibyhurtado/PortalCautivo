#!/usr/bin/env bash
# Lista clientes autorizados: "IP SEGUNDOS_RESTANTES" por linea.
set -euo pipefail
ipset list portal_auth 2>/dev/null | awk '/^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+ / {print $1, $3}'
