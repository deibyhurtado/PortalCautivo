# Instalación

## Requisitos previos

- Linux con `systemd`/NetworkManager y kernel con `cfg80211`.
- Un **adaptador Wi-Fi con modo AP** (punto de acceso). El modo se verifica con
  `iw list` (busca `AP` en *Supported interface modes*).
- Una **segunda** vía a Internet (otra Wi-Fi o Ethernet) para la salida (WAN).
- `sudo` disponible para tu usuario.

## Distribuciones compatibles verificadas

- Debian 13 (kernel 6.12) con adaptador RTL8188EUS (driver `8188eu`).
- El instalador detecta Debian/Ubuntu/Raspbian; en otras distribuciones avisa y
  pide confirmación antes de continuar.

## Dependencias

El instalador instala **solo las que falten** (sin `apt upgrade`, sin eliminar
paquetes):

```
hostapd dnsmasq iptables ipset iw iproute2(tc) php-cli curl
```

## Pasos

### 1. Clonar el repositorio

```bash
git clone <URL-del-repositorio> PortalCautivo
cd PortalCautivo
```

### 2. Ejecutar el instalador (requiere privilegios)

```bash
sudo bash install.sh
```

> Se usa `bash install.sh` para que funcione aunque el clon no conserve el bit de
> ejecución (`+x`); lo primero que hace el instalador es restaurarlo en todos los
> scripts. Si prefieres `sudo ./install.sh`, primero da permisos con
> `chmod +x install.sh`.

**Atajo para principiantes:** en lugar del asistente completo puedes usar el
inicio rápido, que detecta la red y solo pide SSID + contraseña, y además arranca:

```bash
sudo ./portal setup
```

El instalador (operación **con privilegios**):

1. Detecta la distribución.
2. Comprueba e instala dependencias faltantes.
3. Crea `run/` y `www/data/assets/` y ajusta permisos.
4. Copia `setup/portal.env` desde la plantilla si no existe.
5. Lanza el **asistente** de configuración (ver abajo).
6. Instala los scripts privilegiados (`bin/*.sh`) como root y la regla `sudo`
   acotada (`/etc/sudoers.d/portalcautivo`).
7. Crea `/etc/NetworkManager/conf.d/99-portal-unmanaged.conf` para que
   NetworkManager ignore la interfaz del AP.
8. Ejecuta comprobaciones (`php -l`, `bash -n`).

> El instalador **no** arranca el AP. Eso se hace después con `sudo ./portal start`.

### Selección de interfaces (automática o manual)

El asistente funciona en **cualquier equipo**; no asume `wlan0`/`eth0`.

- **Automática:** detecta la interfaz de salida a Internet (WAN, por la ruta por
  defecto) y propone como AP la primera Wi-Fi distinta de la WAN. El inicio rápido
  (`sudo ./portal setup`) usa esta vía.
- **Manual:** el asistente completo muestra una **lista numerada** de interfaces
  con nombre, tipo (wifi/cable), estado, IP y si el adaptador admite modo **AP**;
  eliges por número o nombre. Avisa si AP y WAN coinciden o si no puede confirmar
  el soporte AP. Puedes volver a elegirlas después con `sudo ./setup/configure.sh`.

### 3. Configuración inicial (asistente)

El asistente (`setup/configure.sh`, lanzado por el instalador o a mano)
**detecta las interfaces** y pregunta cada parámetro con validación, muestra un
**resumen** y pide **confirmación** antes de guardar (nada se modifica si
cancelas; además hace copia `.bak`):

- Red: interfaz Wi-Fi del AP, SSID, canal, IP del AP.
- Conexión: interfaz WAN, subred, rango DHCP.
- Portal: puerto, usuario que lo ejecuta, nombre visible, **modo**, carpeta pública.
- Sesiones: duración y límite de velocidad.
- Redirecciones: destino tras aceptar.
- Administración: usuario, **contraseña** (sin eco; se guarda solo el hash) y
  **ruta del panel** (`ADMIN_PATH`).

Antes de sobrescribir, el asistente hace copia de seguridad (`.bak`).

### Operaciones que necesitan privilegios y las que no

| Con `sudo` (privilegios) | Sin privilegios |
|---|---|
| `./install.sh`, `./setup/configure.sh`, `./setup/uninstall.sh` | Clonar el repositorio |
| `./portal start\|stop\|restart\|status\|logs\|cleanup\|ssid` | Leer la documentación |
| (instalan paquetes, tocan firewall/AP, escriben sudoers/NM) | Editar tu propia página en `www/sitio/` |

## Verificación de la instalación

```bash
sudo ./portal status
```

Debe mostrar el modo y el estado de hostapd, dnsmasq, portal web, firewall y tc.
Luego abre el portal y el panel (ver `USER_GUIDE.md` / `ADMINISTRATION.md`).

## Errores frecuentes

- **`sudo ./portal: command not found` o `sudo: ./setup/configure.sh: command not
  found`**: el clon no conserva el bit de ejecución. Soluciónalo con
  `chmod +x portal install.sh setup/*.sh && sudo chmod +x bin/*.sh`, o ejecuta
  `sudo bash install.sh` (lo restaura solo). `./portal` también lo autorrepara.
- **No aparece la red Wi-Fi**: revisa `sudo ./portal logs`; confirma que existe
  `/etc/NetworkManager/conf.d/99-portal-unmanaged.conf` y que el adaptador
  soporta modo AP (`iw list`).
- **El panel no acepta la clave**: el hash no está configurado. Ejecuta
  `sudo ./setup/configure.sh` y define la contraseña.
- Más casos en `TROUBLESHOOTING.md`.

## Recuperación ante una instalación incompleta

```bash
sudo ./portal cleanup     # mata solo procesos propios y retira reglas propias
sudo ./portal status      # comprobar estado
```

`cleanup` es idempotente y solo toca recursos del proyecto (no Docker, NM ni
otros servicios).

## Clonación limpia

`setup/portal.env`, `www/lib/config.local.php` y `www/data/` **no** están en el
repositorio (están en `.gitignore`). El instalador y el asistente los generan a
partir de las plantillas de ejemplo, así que una clonación recién hecha funciona
tras `sudo ./install.sh`.
