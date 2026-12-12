# Arquitectura

## Componentes principales

| Componente | Papel |
|---|---|
| **hostapd** | Crea el punto de acceso Wi-Fi (modo AP) en `LAN_IF`. |
| **dnsmasq** | DHCP + DNS, atado **solo** a la interfaz del AP (`bind-dynamic`). |
| **iptables + ipset** | Muro: redirige el HTTP no autorizado al portal, hace NAT y controla el reenvío. `ipset` guarda los autorizados con *timeout*. |
| **tc (HTB)** | Límite de velocidad por cliente. |
| **PHP (`php -S`)** | Portal público, endpoints de autorización y panel de administración. |
| **`./portal`** | Controlador: arranca/detiene/supervisa todo e identifica procesos por línea de comando. |

## Organización de directorios

```
portal          Controlador único (start/stop/restart/status/logs/cleanup/ssid)
install.sh      Instalador (dependencias, permisos, asistente, sudoers)
setup/          configure.sh, uninstall.sh, lib-conf.sh,
                start-ap.sh, stop-ap.sh, firewall-up.sh, firewall-down.sh,
                firewall-redirect.sh (modo B), run-portal.sh, install-sudoers.sh,
                portal-ctl.sh (alias), portal.env(.example)
bin/            grant.sh, revoke.sh, list.sh, status.sh   (privilegiados, root)
www/            index.php, authorize.php, status.php, router.php, style.css
  lib/          config.php, store.php, net.php, csrf.php, session.php,
                serve-public.php, public-page.php, theme.php, media.php,
                mode-cli.php, garden-hosts.php
  admin/        login.php, index.php, redirecciones.php, apariencia.php,
                preview.php, logout.php, _layout.php
  sitio/        Página pública personalizable (index.html, css/, js/, images/)
  data/         Estado del panel (no se versiona): state/destinations/
                allowed-hosts/theme .json y assets/
run/            PIDs, logs y configs generadas (no se versiona)
docs/           Esta documentación
```

## Responsabilidad de cada módulo PHP

- `config.php`: carga `portal.env` (fuente única no secreta) + el hash de
  `config.local.php`; define constantes (`AP_IP`, `PORTAL_PORT`, `SESSION_SECS`,
  `ADMIN_PATH`, `ADMIN_BASE`, …). Idempotente bajo el router.
- `store.php`: lee/escribe `www/data/*.json` (modo, destinos, dominios, tema),
  valida URLs de destino y construye/guarda el tema.
- `net.php`: IP del cliente, validación por subred, `sudo -n` a `bin/*.sh`
  (grant/revoke/list/status), destino tras autorizar.
- `csrf.php` / `session.php`: token CSRF y arranque de sesión endurecida.
- `router.php`: enrutado de `php -S` (panel, media, página pública, endpoints,
  catch-all → bienvenida).
- `serve-public.php`: servidor estático seguro de la página pública.
- `public-page.php`: render único del portal (lo usan `index.php` y la vista previa).
- `theme.php`: convierte el tema en variables CSS y textos.
- `media.php`: sirve y valida imágenes subidas.

## Flujo de una petición pública

```mermaid
flowchart TD
  A[Cliente HTTP] --> R[router.php]
  R -->|/ADMIN_PATH/*| ADM[Panel admin]
  R -->|/media/*| M[media.php: imagen validada]
  R -->|/SITE_DIR/*| SP[serve-public.php: estático seguro]
  R -->|/index, /authorize, /status| EP[Endpoints del portal]
  R -->|cualquier otra ruta| IDX[index.php: bienvenida]
  IDX -->|modo redireccion| RD[Redirige al destino activo]
  IDX -->|modo autorizacion| FRM[Formulario de condiciones]
```

## Flujo de autenticación administrativa

```mermaid
flowchart TD
  L[/ADMIN_PATH/login.php/] --> V{¿CSRF válido?}
  V -- no --> E1[Error genérico]
  V -- sí --> T{¿Demasiados intentos?}
  T -- sí --> E2[Frenar ~30s]
  T -- no --> C{¿user + password_verify?}
  C -- no --> E3[Fallo + retardo escalado + log]
  C -- sí --> S[session_regenerate_id + sesión admin]
  S --> D[/ADMIN_PATH/ dashboard/]
```

## Flujo de autorización (modo A)

```mermaid
flowchart TD
  A[POST /authorize.php] --> M{¿modo redirección?}
  M -- sí --> X[Vuelve a /index.php]
  M -- no --> K{¿CSRF válido?}
  K -- no --> R1[/index.php?e=csrf/]
  K -- sí --> IP{¿REMOTE_ADDR en subred?}
  IP -- no --> R2[/index.php?e=ip/]
  IP -- sí --> AC{¿aceptó condiciones?}
  AC -- no --> R3[/index.php?e=terminos/]
  AC -- sí --> G[grant.sh vía sudo -n: ipset + tc + iptables]
  G -->|ok| DEST[Redirige al destino activo / REDIRECT_TARGET]
  G -->|error| R4[/index.php?e=fail/]
```

## Redirecciones

- **Modo A:** tras autorizar, `post_auth_target()` elige el **destino activo** del
  panel si existe; si no, `REDIRECT_TARGET` (`status`, `sitio`, `destino` o URL).
- **Modo B:** `index.php` muestra una redirección al destino activo. La red solo
  alcanza los dominios del **jardín vallado** (`garden_hosts()` = dominios
  permitidos + host del destino activo), aplicado por `firewall-redirect.sh`.

## Relación PHP ↔ hostapd/dnsmasq/firewall

- El portal PHP **no** tiene privilegios de red. Para autorizar, llama por
  `sudo -n` a `bin/grant.sh`/`revoke.sh`/`list.sh`/`status.sh` (propiedad de root,
  lista blanca en `sudoers.d`).
- `./portal` (root) arranca hostapd y dnsmasq con configs generadas en `run/` por
  `lib-conf.sh`, aplica el firewall del modo (`firewall-up.sh` o
  `firewall-redirect.sh`) y lanza el PHP como `PORTAL_USER`.

## Gestión de procesos

`./portal` localiza los procesos propios por su línea de comando (rutas de
`run/`: `run/hostapd.conf`, `run/dnsmasq.conf`, `php -S <AP_IP>:<PUERTO>`). Los
detiene con TERM y luego KILL solo si se confirman como propios. Nunca usa
`killall`/`pkill` por nombre ni `iptables -F` global.

## Persistencia de configuraciones

- **No secreto:** `setup/portal.env` (fuente única).
- **Secreto:** `www/lib/config.local.php` (hash del admin).
- **Estado del panel:** `www/data/*.json` + `assets/` (sobrevive a reinicios).
- Las reglas de firewall y el `tc` se recrean en cada `start` (no persisten entre
  reinicios del sistema; se levantan con el servicio).
