# Configuración

PortalCautivo separa la configuración en dos archivos locales (que **no** se
versionan) y un conjunto de estado editable desde el panel.

| Archivo | Contenido | Secreto |
|---|---|---|
| `setup/portal.env` | Todos los valores **no secretos** (red, interfaces, portal, sesiones, redirecciones, admin). | No |
| `www/lib/config.local.php` | **Único secreto**: el hash de la contraseña del admin (`ADMIN_PASS_HASH`). | Sí |
| `www/data/*.json` | Estado editable por el panel (modo activo, destinos, dominios permitidos, tema). | No |

Las plantillas de ejemplo (sin secretos ni datos locales) son
`setup/portal.env.example` y `www/lib/config.local.example.php`.

El asistente (`sudo ./setup/configure.sh`) genera y valida estos archivos; no es
necesario editarlos a mano.

---

## Variables de `setup/portal.env`

> Todos los valores del ejemplo son **ficticios**. Ajústalos a tu equipo con el
> asistente. El asistente detecta las interfaces disponibles; no asumas `wlan0`
> ni `eth0`.

### Red inalámbrica

| Variable | Propósito | Predeterminado (ejemplo) | Formato | Obligatorio | Editable en panel | Requiere reinicio |
|---|---|---|---|---|---|---|
| `LAN_IF` | Interfaz del punto de acceso (AP). Se **autodetecta** o se elige de una lista numerada en el asistente (`sudo ./setup/configure.sh`). | `wlan0` | nombre de interfaz existente | Sí | No | Sí |
| `SSID` | Nombre de la red Wi-Fi. | `Portal-Demo` | 1–32 bytes, sin control ni `" \ \` $` | Sí | Sí (`./portal ssid`) | Solo hostapd |
| `CHANNEL` | Canal 2.4 GHz. | `6` | entero 1–14 | Sí | No | Sí |
| `AP_IP` | IP del AP (y puerta de enlace de los clientes). | `192.168.50.1` | IPv4 | Sí | No | Sí |

### Conexión

| Variable | Propósito | Predeterminado | Formato | Obligatorio | Panel | Reinicio |
|---|---|---|---|---|---|---|
| `WAN_IF` | Interfaz con salida a Internet. Se **autodetecta** (ruta por defecto) o se elige en el asistente. | `eth0` | interfaz existente | Sí | No | Sí |
| `SUBNET` | Subred del AP (CIDR). | `192.168.50.0/24` | CIDR IPv4 | Sí | No | Sí |
| `DHCP_START` | Primera IP del rango DHCP. | `192.168.50.10` | IPv4 | Sí | No | Sí |
| `DHCP_END` | Última IP del rango DHCP. | `192.168.50.200` | IPv4 | Sí | No | Sí |

### Portal

| Variable | Propósito | Predeterminado | Formato | Obligatorio | Panel | Reinicio |
|---|---|---|---|---|---|---|
| `PORTAL_PORT` | Puerto del portal PHP. | `8080` | 1–65535 | Sí | No | Sí |
| `PORTAL_USER` | Usuario (no root) que ejecuta el portal. | `www-portal` (en instalación, el usuario con `sudo`) | usuario existente | Sí | No | Sí |
| `PORTAL_NAME` | Nombre visible del portal. | `Portal-Demo` | texto ≤64, sin control | Sí | Sí (Apariencia) | No |
| `PORTAL_MODE` | Modo inicial. | `autorizacion` | `autorizacion` \| `redireccion` | Sí | Sí (Portal) | Firewall al reiniciar |
| `SITE_DIR` | Carpeta de la página pública dentro de `www/`. | `sitio` | `[A-Za-z0-9_-]+` | Sí | No | No |

### Sesiones

| Variable | Propósito | Predeterminado | Formato | Obligatorio | Panel | Reinicio |
|---|---|---|---|---|---|---|
| `SESSION_SECS` | Duración máxima de sesión (segundos). | `600` | entero ≥0 | Sí | No | No (afecta a nuevas sesiones) |
| `RATE_KBIT` | Límite de velocidad por cliente (Kbit/s; `0` = sin límite). | `2048` | entero ≥0 | Sí | No | No (nuevas sesiones) |

### Redirecciones (modo A)

| Variable | Propósito | Predeterminado | Formato | Obligatorio | Panel | Reinicio |
|---|---|---|---|---|---|---|
| `REDIRECT_TARGET` | Destino tras aceptar condiciones. | `status` | `status` \| `sitio` \| `destino` \| URL http(s) | Sí | Parcial (los destinos sí) | No |
| `REDIRECT_NAME` | Etiqueta descriptiva del destino. | *(vacío)* | texto | No | No | No |

> Nota: si hay un **destino activo** configurado en el panel, tras autorizar se
> usa ese destino con prioridad sobre `REDIRECT_TARGET`.

### Administración

| Variable | Propósito | Predeterminado | Formato | Obligatorio | Panel | Reinicio |
|---|---|---|---|---|---|---|
| `ADMIN_USER` | Usuario del panel. | `admin` | texto ≤64 | Sí | No | No |
| `ADMIN_PATH` | Ruta (privada) del panel. | `panel` | `[A-Za-z0-9_-]{3,64}` | Sí | No | No (efecto inmediato) |

El **hash** de la contraseña va aparte en `www/lib/config.local.php`
(`ADMIN_PASS_HASH`), generado por el asistente con `password_hash()`.

---

## Estado editable por el panel (`www/data/`)

| Archivo | Contenido | Lo escribe |
|---|---|---|
| `state.json` | `mode` (modo activo) y `active_destination` (id del destino predeterminado). | Admin → Portal |
| `destinations.json` | Lista de destinos: `id`, `name`, `url`, `enabled`. | Admin → Portal |
| `allowed-hosts.json` | Dominios permitidos de la red en modo B (jardín vallado). | Admin → Portal |
| `theme.json` | Tema del portal (textos, colores, apariencia, formulario). | Admin → Apariencia |
| `assets/` | Imágenes subidas (logo, fondo, favicon), servidas por `/media/`. | Admin → Apariencia |

Estos archivos se crean solos la primera vez; si faltan, se usan los valores por
defecto. `www/data/` está en `.gitignore`.

---

## Qué requiere reiniciar

- **Reinicio completo** (`sudo ./portal restart`): cambios de interfaces, IP,
  subred, DHCP, puerto, canal y **cambio de modo** (aplica el firewall del modo).
- **Solo hostapd** (`sudo ./portal ssid "..."`): cambio de SSID.
- **Sin reinicio**: textos/colores/apariencia, destinos, usuario y ruta del admin,
  duración y velocidad (afectan a las nuevas sesiones).
