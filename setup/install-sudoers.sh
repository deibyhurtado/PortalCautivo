#!/usr/bin/env bash
# Instala los scripts privilegiados (propiedad root) y el permiso sudo acotado,
# para que el portal PHP pueda autorizar sin contrasena de forma segura.
set -euo pipefail
DIR="$(cd "$(dirname "$0")" && pwd)"
BIN="$(cd "$DIR/../bin" && pwd)"
ENVF="$DIR/portal.env"; [[ -f "$ENVF" ]] || ENVF="$DIR/portal.env.example"
# shellcheck source=/dev/null
source "$ENVF"
PORTAL_USER="${PORTAL_USER:-$SUDO_USER}"

if [[ $EUID -ne 0 ]]; then echo "Ejecuta como root (sudo $0)"; exit 1; fi

# 1. Si hay versiones .new (recien editadas), instalarlas sobre las definitivas.
for s in grant.sh revoke.sh list.sh status.sh; do
  if [[ -f "$BIN/$s.new" ]]; then
    cp "$BIN/$s.new" "$BIN/$s"
    rm -f "$BIN/$s.new"
    echo "  - actualizado bin/$s"
  fi
done

# 2. Los scripts deben ser de root y NO escribibles por el usuario (evita escalada).
chown root:root "$BIN"/grant.sh "$BIN"/revoke.sh "$BIN"/list.sh "$BIN"/status.sh
chmod 755       "$BIN"/grant.sh "$BIN"/revoke.sh "$BIN"/list.sh "$BIN"/status.sh

# 3. Regla sudoers generada para este usuario y esta ruta (validada antes de instalar).
TMP="$(mktemp)"
cat >"$TMP" <<EOF
# Permite a $PORTAL_USER ejecutar SOLO estos scripts como root, sin contrasena.
$PORTAL_USER ALL=(root) NOPASSWD: $BIN/grant.sh, $BIN/revoke.sh, $BIN/list.sh, $BIN/status.sh
EOF
if visudo -cf "$TMP" >/dev/null; then
  install -m 440 -o root -g root "$TMP" /etc/sudoers.d/portalcautivo
  echo "[OK] sudoers instalado en /etc/sudoers.d/portalcautivo"
else
  echo "[ERROR] sintaxis sudoers invalida; no se instalo nada"; rm -f "$TMP"; exit 1
fi
rm -f "$TMP"
echo "[OK] Scripts de bin/ asegurados (propiedad root)."
