# Administración

## Controlador único: `./portal`

Todas las operaciones del servicio se hacen con un solo comando (requiere `sudo`):

| Comando | Qué hace |
|---|---|
| `sudo ./portal setup` | **Inicio rápido**: configura detectando la red (solo pide SSID + contraseña) y arranca. Ideal para principiantes. |
| `sudo ./portal start` | Prepara AP + firewall del modo activo + portal PHP. |
| `sudo ./portal stop` | Detiene y revierte **solo** lo del proyecto. |
| `sudo ./portal restart` | `stop` + `start` (aplica el firewall del modo actual). |
| `sudo ./portal status` | Estado real: modo, procesos, firewall, tc, portal web, sesiones. |
| `sudo ./portal logs [n]` | Últimas `n` líneas de `run/{hostapd,dnsmasq,portal}.log` (por defecto 25). |
| `sudo ./portal cleanup` | Recupera de un cierre incompleto (solo recursos propios). |
| `sudo ./portal ssid "Nombre"` | Cambia el SSID (valida, copia de seguridad, reinicia solo hostapd, *rollback* si falla). |

`setup/portal-ctl.sh up\|down` sigue como alias de compatibilidad de
`start`/`stop`.

Los procesos del proyecto se identifican por su **línea de comando** (rutas de
`run/`), nunca por nombre: `stop`/`cleanup` nunca matan procesos ajenos ni tocan
Docker, NetworkManager u otros servicios.

## Panel de administración

### Ruta administrativa configurable

El panel vive en `/<ADMIN_PATH>/` (p. ej. `/panel/`), definido en `portal.env`
durante la instalación. Características:

- No se enlaza desde la página pública.
- Si `ADMIN_PATH` **no** es `admin`, cualquier petición a `/admin/...` devuelve el
  **portal público** (no revela el panel).
- El cambio de ruta tiene efecto inmediato (no requiere reinicio del servicio).

> Ocultar la ruta **no** sustituye la seguridad; ver `SECURITY.md`.

### Autenticación

- Usuario (`ADMIN_USER`) + contraseña verificada con `password_verify()` contra el
  hash de `config.local.php`.
- Al entrar se regenera la sesión (`session_regenerate_id`).
- Cookies `HttpOnly` + `SameSite=Lax`.
- Control de intentos: tras 5 fallos se frena el acceso ~30 s, con retardo
  escalado en cada fallo.
- Logout seguro (`/<ADMIN_PATH>/logout.php`): destruye la sesión y la cookie.
- Todas las operaciones usan **CSRF**.

### Secciones del panel

- **Inicio** (`/<ADMIN_PATH>/`): resumen (AP, procesos, sesiones, velocidad),
  estado de red (SSID, interfaces, IP, subred, DHCP) y tabla de **clientes**.
- **Portal** (`/<ADMIN_PATH>/redirecciones.php`): modo de funcionamiento,
  destinos web, página pública y dominios permitidos.
- **Apariencia** (`/<ADMIN_PATH>/apariencia.php`): personalización visual con
  vista previa (ver `USER_GUIDE.md`).

## Panel en vivo (actualización sin recargar)

El **Inicio** se actualiza solo, **sin recargar la página** (sin parpadeos ni
pérdida de scroll). Un script nativo (sin frameworks) consulta cada **10 s** el
endpoint `GET /<ADMIN_PATH>/api.php` y actualiza en el sitio solo lo que cambió:

- estado del AP, procesos (hostapd/dnsmasq/portal web), `tc`;
- nº de sesiones, autorizados (ipset) y reglas de firewall;
- tabla de clientes y su tiempo restante.

Comportamiento:

- **Pestaña oculta:** se pausan las consultas; al volver se refresca enseguida.
- **Sin solapamiento:** no lanza una consulta nueva hasta que acaba la anterior.
- **Error de conexión:** conserva los últimos valores mostrados y marca el
  indicador «en vivo» en rojo hasta que vuelve a responder.
- **Revocar** se ejecuta por `POST` al mismo endpoint (con CSRF) sin recargar; el
  botón se desactiva para evitar doble clic.

El endpoint exige **sesión de admin** (si no, `403`), valida **CSRF** en las
acciones `POST` (si no, `400`), responde **JSON** con `Cache-Control: no-store` y
`X-Content-Type-Options: nosniff`, y no revela errores internos. Si JavaScript
está desactivado, el panel sigue funcionando con recarga normal (el formulario de
revocar envía por `POST` como siempre).

Las pantallas **Portal** (destinos/modo) y **Apariencia** (guardar/restaurar) se
guardan con un `POST` normal iniciado por ti (con confirmación y CSRF); no tienen
auto-refresco periódico, así que no producen parpadeo. La **vista previa** de
Apariencia ya se actualiza sin recargar.

## Gestión de clientes y sesiones

- La tabla de **Inicio** lista IP, estado y tiempo restante de cada cliente
  autorizado.
- **Revocar** retira el acceso y el límite de velocidad del cliente
  inmediatamente (pide confirmación).
- Las sesiones expiran solas: el `ipset` tiene *timeout* igual a `SESSION_SECS`.
- La autorización se concede **solo** a la IP del propio cliente (`REMOTE_ADDR`),
  nunca a una IP enviada por parámetro.

## Configuración de red

Los parámetros de red (interfaces, SSID, IP, subred, DHCP, canal, puerto) están
en `portal.env` y se cambian con `sudo ./setup/configure.sh`. El SSID también con
`sudo ./portal ssid`. El panel muestra estos valores en **Inicio → Red** (solo
lectura). Ver `CONFIGURATION.md`.

## Modos de funcionamiento

- **A · Autorización:** página pública → aceptar → sesión temporal con límite de
  velocidad → Internet. Tras autorizar, redirige al destino activo o a
  `REDIRECT_TARGET`.
- **B · Solo redirección:** sin sesiones. Jardín vallado: la red solo deja
  alcanzar los **dominios permitidos** (+ el del destino activo); el resto del
  HTTP se redirige al portal, que manda el navegador al destino.

El modo se cambia en **Portal**; el cambio de **firewall** del modo se aplica con
`sudo ./portal restart`.

## Administración de destinos

En **Portal → Destinos web**: agregar, editar, activar/desactivar, predeterminar
y eliminar. Persisten en `www/data/destinations.json`; el activo en `state.json`.
Los **dominios permitidos** (modo B) se editan aparte y se aplican al reiniciar.

## Registros y supervisión

- `sudo ./portal status` para el estado en vivo.
- `sudo ./portal logs` para los registros del proyecto en `run/`.
- Las acciones del panel se registran en el log de PHP con el prefijo
  `[portal-admin]` / `[portal]` (sin secretos).

## Detención y recuperación

- `sudo ./portal stop` detiene y revierte todo lo propio.
- `sudo ./portal cleanup` recupera tras un cierre incompleto.
- `sudo ./portal restart` reinicia aplicando el firewall del modo actual.

> Aviso: `stop` y `restart` **desconectan temporalmente** a los clientes.
