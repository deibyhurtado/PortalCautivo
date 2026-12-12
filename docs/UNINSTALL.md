# Desinstalación

La desinstalación está pensada en **capas**, de lo más suave (parar el servicio)
a lo más completo (borrar la configuración local). Nada se borra sin tu
confirmación.

## 1. Solo detener los servicios (reversible)

```bash
sudo ./portal stop
```

Detiene el AP, dnsmasq y el portal PHP, y retira las reglas de firewall/`tc`/
`ipset` del proyecto. No borra nada; puedes volver con `sudo ./portal start`.

Si un cierre quedó a medias:

```bash
sudo ./portal cleanup
```

## 2. Limpiar recursos propios + integraciones del sistema

```bash
sudo ./setup/uninstall.sh
```

El desinstalador (pide confirmación al empezar):

1. Ejecuta `portal stop` + `portal cleanup` (procesos y reglas propias).
2. Elimina `/etc/sudoers.d/portalcautivo` (la regla sudo acotada).
3. Elimina `/etc/NetworkManager/conf.d/99-portal-unmanaged.conf` y recarga
   NetworkManager (devuelve la interfaz a NM).
4. Limpia `run/` (logs, PIDs y configs generadas).

Solo toca recursos del proyecto. **No** elimina paquetes del sistema, ni tu
página en `www/sitio/`, ni los datos de `www/data/`.

## 3. Borrar la configuración local (opcional, con confirmación)

Al final, el desinstalador pregunta si quieres borrar también la configuración
local. Si respondes que sí:

- `setup/portal.env` se elimina (deja copia `portal.env.bak`).
- `www/lib/config.local.php` (el hash del admin) se elimina.

Si respondes que no, la configuración se conserva para una reinstalación rápida.

## 4. Conservar o eliminar datos del usuario (manual)

El desinstalador **no** borra `www/data/` (modo, destinos, dominios, tema e
imágenes subidas). Si quieres eliminarlos, hazlo tú de forma explícita, por
ejemplo:

```bash
# Revisa primero qué hay:
ls -la www/data www/data/assets
# Elimínalo solo si estás seguro:
rm -rf www/data
```

## 5. Componentes instalados por el proyecto

- **Paquetes** (hostapd, dnsmasq, iptables, ipset, iw, php-cli…): el desinstalador
  **no** los elimina, porque pueden usarlos otros programas. Quítalos tú con tu
  gestor de paquetes solo si estás seguro de que no hacen falta.
- **Scripts privilegiados** `bin/*.sh`: siguen presentes (ya sin regla sudo).
  Forman parte del repositorio; se eliminan borrando la carpeta del proyecto.

## 6. Eliminar el proyecto por completo

Tras los pasos anteriores, borra la carpeta clonada:

```bash
cd ..
rm -rf PortalCautivo
```

> Recuerda: si compartiste la red o guardaste copias (`*.bak`), revisa que no
> queden datos locales antes de desechar el equipo (ver `PRIVACY.md`).
