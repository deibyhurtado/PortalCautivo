# PortalCautivo

Portal cautivo propio para Linux, **sin OpenWrt ni openNDS/nodogsplash**. Todo
corre en un portátil con un adaptador Wi-Fi USB como punto de acceso: `hostapd` +
`dnsmasq` + `iptables`/`ipset` + `tc` + un portal en **PHP** con panel de
administración. Pensado para **laboratorio y prácticas en redes propias**.

---

## 1. Descripción

PortalCautivo levanta una red Wi-Fi abierta y controla el acceso desde una
página web propia. Dos modos: **autorización** (sesiones con tiempo y velocidad
limitados) y **solo redirección** (jardín vallado hacia destinos elegidos por el
administrador). Todo se gobierna con un único controlador `./portal` y un panel
web moderno.

## 2. Características

- SSID **configurable** (validado) y cambiable en caliente.
- Instalador propio con **asistente** guiado y reconfiguración sin reinstalar.
- Controlador único: `start / stop / restart / status / logs / cleanup / ssid`.
- **Parada segura**: mata solo procesos del proyecto (por *cmdline*), nunca por nombre.
- Portal público **personalizable** (HTML/CSS/JS/imágenes/fuentes, rutas relativas).
- **Dos modos** de funcionamiento con firewall específico.
- **Administrador de destinos** (agregar/editar/activar/predeterminar/eliminar).
- Sesiones temporales (`ipset` con *timeout*) y **límite de velocidad** por cliente (`tc`).
- Panel admin: Resumen, Red, Clientes, Redirecciones, Página pública, Configuración, Sistema.
- Seguridad: `password_hash`, CSRF, sesiones endurecidas, `sudo` acotado, firewall reversible.

## 3. Arquitectura

```
Cliente Wi-Fi ──(SSID abierto)──> Adaptador AP (p. ej. 192.168.50.1)
   hostapd  = crea el AP
   dnsmasq  = DHCP + DNS (atado SOLO a la interfaz del AP)
   iptables = muro: sin autorizar, el HTTP va al portal; autorizado, sale a Internet
   ipset    = lista de autorizados con timeout (= tiempo máximo de sesión)
   tc HTB   = límite de velocidad por cliente
   PHP      = bienvenida + condiciones + botón + panel admin
```

```
portal      Controlador único
install.sh  Instalador (deps, permisos, asistente, sudoers)
setup/      configure.sh, uninstall.sh, lib-conf.sh, start/stop-ap,
            firewall-up/down, firewall-redirect (modo B), install-sudoers, portal.env(.example)
bin/        grant.sh, revoke.sh, list.sh, status.sh   (privilegiados, propiedad root)
www/        index, authorize, status, router, style.css
            lib/ (config, store, net, csrf, session, serve-public, mode-cli, garden-hosts)
            admin/ (login, index=resumen, redirecciones, logout, _layout)
            sitio/ (tu página: index.html, css/, js/, images/)
            data/ (estado del panel: state/destinations/allowed-hosts.json — no se versiona)
run/        pids, logs y configs generadas (no se versiona)
```

## 4. Requisitos

- Linux con `systemd`/NetworkManager, kernel con `cfg80211`.
- Adaptador Wi-Fi con **modo AP** (p. ej. RTL8188EUS con driver `8188eu`).
- Paquetes: `hostapd dnsmasq iptables ipset iw iproute2(tc) php-cli curl`
  (el instalador instala los que falten).
- `sudo` disponible.

## 5. Compatibilidad

- Probado en Debian 13 (kernel 6.12), adaptador RTL8188EUS. El instalador
  detecta Debian/Ubuntu/Raspbian; en otras distros avisa y pide confirmación.
- No asume nombres de interfaz: el asistente los **detecta**.

## 6. Instalación

```bash
git clone <tu-repo> PortalCautivo && cd PortalCautivo
sudo bash install.sh
```

> Se usa `bash install.sh` (en vez de `./install.sh`) para que funcione aunque el
> clon no conserve el bit de ejecución; el instalador lo restaura solo en todos
> los scripts.

Detecta Debian, instala solo las dependencias que falten (sin `apt upgrade` ni
borrar paquetes), prepara permisos y `run/`, hace que NetworkManager ignore la
interfaz del AP, deja `bin/*.sh` como root con `sudo` acotado y lanza el
asistente. **No** arranca el AP al instalar.

### Inicio rápido (recomendado para principiantes)

Un solo comando que **detecta la red automáticamente**, usa valores por defecto y
pide **solo el nombre del Wi-Fi y la contraseña del panel**, y luego arranca:

```bash
sudo ./portal setup
```

Al terminar muestra la dirección del **portal** y del **panel admin** (en una ruta
privada generada automáticamente). Para algo más a medida, usa el asistente
completo (`sudo ./setup/configure.sh`).

## 7. Configuración

El asistente pregunta (con valores detectados y validación): SSID, interfaz
Wi-Fi, IP del AP, interfaz WAN, subred, rango DHCP, puerto, nombre y **modo** del
portal, carpeta pública, duración de sesión, límite de velocidad, destino de
redirección y usuario/contraseña del admin. La contraseña se lee **sin eco** y se
guarda solo como *hash*.

Reconfigurar sin reinstalar (hace copia de seguridad antes de sobrescribir):

```bash
sudo ./setup/configure.sh            # asistente completo
sudo ./setup/configure.sh --quick    # modo rápido: solo SSID + contraseña
```

Configuración centralizada:

- `setup/portal.env` — todos los valores **no secretos** (red, interfaces,
  portal, sesiones, redirecciones, usuario admin). Fuente única; `600`.
- `www/lib/config.local.php` — **único secreto**: el *hash* del admin; `600`.
- Plantillas de ejemplo: `setup/portal.env.example`, `www/lib/config.local.example.php`.

## 8. Cambio de SSID

```bash
sudo ./portal ssid "Mi Red Wi-Fi"
```

Valida el nombre (1–32 bytes, sin control ni inyección), hace copia de
`portal.env`, lo guarda y **reinicia solo hostapd**, con *rollback* si falla.
También se puede cambiar con el asistente.

## 9. Inicio y parada

```bash
sudo ./portal start      # AP + firewall del modo activo + portal
sudo ./portal stop       # detiene y revierte TODO (solo lo propio)
sudo ./portal restart
sudo ./portal status     # estado real: procesos, firewall, tc, portal, modo
sudo ./portal logs [n]   # registros del proyecto
sudo ./portal cleanup    # recupera de un cierre incompleto
```

(`setup/portal-ctl.sh up|down` sigue como alias de compatibilidad.)

- Portal: `http://<AP_IP>:<PUERTO>`  (por defecto `http://192.168.50.1:8080`)
- Admin:  `http://<AP_IP>:<PUERTO>/<ADMIN_PATH>/`  — la **ruta del panel es
  configurable** (`ADMIN_PATH` en `portal.env`, se elige en el asistente). No se
  enlaza desde la página pública. Cuando no es `admin`, pedir `/admin/` muestra el
  portal público (no revela el panel).

## 10. Modos de funcionamiento

Se elige en **Admin → Redirecciones** o en `portal.env` (`PORTAL_MODE`). El cambio
se guarda en `www/data/state.json`; el **firewall** del nuevo modo se aplica al
reiniciar (`sudo ./portal restart`).

- **A · Autorización**: página pública → aceptar condiciones → el backend
  autoriza **solo `REMOTE_ADDR`** → sesión temporal + límite de velocidad →
  Internet. Tras autorizar redirige al destino activo o a `REDIRECT_TARGET`.
- **B · Solo redirección**: sin sesiones. Jardín vallado: solo se alcanzan los
  **dominios permitidos** (+ el del destino activo); el resto del HTTP va al
  portal, que redirige al destino activo.

## 11. Administración de clientes (Admin → Resumen)

Lista de clientes autorizados con IP, estado y tiempo restante; **revocación**
con confirmación (desconecta de inmediato). El panel muestra estado del AP,
procesos, nº de sesiones, reglas de firewall y velocidad configurada.

El Inicio se **actualiza en vivo sin recargar la página** (cada 10 s, vía
`fetch` a `/<ADMIN_PATH>/api.php`): sin parpadeos, se pausa si la pestaña no está
visible y conserva los últimos valores si falla la conexión. Sin JavaScript,
sigue funcionando con recarga normal. Detalles en
[`docs/ADMINISTRATION.md`](docs/ADMINISTRATION.md).

## 12. Redirecciones (Admin → Redirecciones)

Agregar / editar / activar / desactivar / **predeterminar** / eliminar destinos y
ver el activo. Persisten en `www/data/`. **Validación**: solo `http(s)`, sin
`javascript:`/`data:`/`file:`, sin credenciales, sin control, sin apuntar al
propio portal. No es una redirección abierta. Los **dominios permitidos** de la
red (modo B) se editan aparte y se aplican al reiniciar.

## 13. Personalización de página

**Sencilla (sin código) — Admin → Apariencia:** cambia identidad (logo, favicon,
imagen de fondo), textos (título, descripción, botón, condiciones, mensajes, pie),
colores, apariencia (transparencia, bordes, ancho, tipografía, estilo de botón) y
el formulario (pedir nombre o no). Incluye **vista previa en vivo** (móvil/
escritorio), **guardar/cancelar/restaurar**. Las imágenes se suben validadas a
`www/data/assets` y se sirven por `/media/` (nunca como PHP). La personalización
visual **no** altera reglas de autorización ni seguridad.

**Avanzada (HTML propio):** reemplaza `www/sitio/` por tu sitio
(HTML/CSS/JS/imágenes/fuentes, subcarpetas, rutas relativas). El directorio es
configurable (`SITE_DIR`). Servidor estático propio con MIME correctos, detección
de `index.html`, **protección contra path traversal**, bloqueo de archivos
ocultos y de PHP, y página de reserva. Elige el destino `sitio` o crea un destino
y predetermínalo.

## 14. Seguridad

- Contraseña admin con `password_hash`/`password_verify`; `session_regenerate_id`
  al entrar; cookies `HttpOnly` + `SameSite=Lax`; **CSRF** en todas las acciones;
  control de intentos de login con retardo escalado.
- Autorización: **solo** la IP del propio cliente (`REMOTE_ADDR`), nunca por parámetro.
- **Ruta del panel configurable** (`ADMIN_PATH`): no se enlaza en público ni se
  revela en errores. Ocultar la ruta **no** sustituye a la seguridad: la
  autenticación, CSRF, control de intentos y validación en backend se aplican
  siempre, aunque se conozca la URL.
- Subida de imágenes validada por tipo real (`finfo`), tamaño y extensión;
  servidas estáticas por `/media/`, nunca ejecutadas; SVG con scripts rechazado.
- Escape (`htmlspecialchars`) en toda salida; sin redirección abierta.
- `bin/*.sh` propiedad de root, validan entradas y usan comillas; `sudo` acotado
  por `sudoers.d` a 4 scripts (`grant/revoke/list/status`), vía `sudo -n` +
  `escapeshellarg`. El panel web **no** ejecuta start/stop/cleanup (eso es CLI).
- Firewall con **cadenas propias** y comentario `portalcautivo`; reversible sin
  tocar Docker ni el resto del sistema; aislamiento de clientes (`ap_isolate=1`);
  DNS atado solo a la interfaz del AP.
- Secretos y valores locales fuera de git (`.gitignore`); plantillas sin secretos.

## 15. Solución de problemas

- **No aparece la red**: `sudo ./portal status`; revisa `sudo ./portal logs`;
  confirma que NetworkManager ignora la interfaz
  (`/etc/NetworkManager/conf.d/99-portal-unmanaged.conf`).
- **El portal no responde**: `sudo ./portal restart`; comprueba el puerto en `portal.env`.
- **Estado del sistema no disponible en el panel**: falta el permiso de
  `status.sh`; ejecuta `sudo ./install.sh`.
- **Cierre incompleto / procesos colgados**: `sudo ./portal cleanup`.
- **Admin no acepta clave**: genera el hash y reconfigura (`sudo ./setup/configure.sh`).

## 16. Desinstalación

```bash
sudo ./setup/uninstall.sh
```

Detiene solo lo del proyecto, retira firewall/tc/ipset, elimina la regla `sudo` y
la integración de NetworkManager, limpia `run/` y **pregunta** antes de borrar la
configuración local. No elimina paquetes del sistema ni tus páginas de `www/sitio/`.

## 17. Limitaciones

- La detección de portal cautivo se basa en **HTTP** (Android
  `connectivitycheck.gstatic.com`, Apple `captive.apple.com`, Windows
  `msftconnecttest.com`): se redirige ese HTTP al portal.
- **No se intercepta/descifra/suplanta HTTPS**: un destino `https://` solo carga
  si su dominio está permitido (B) o el cliente está autorizado (A).
- En modo B la salida está **acotada** a los dominios permitidos (no Internet completo).
- Red abierta **a propósito**: el control de acceso lo hace el portal, no WPA.
  Úsalo solo en tu propio laboratorio.

## 18. Documentación

Documentación completa en [`docs/`](docs/):

- [`INSTALLATION.md`](docs/INSTALLATION.md) — requisitos, instalación y recuperación.
- [`USER_GUIDE.md`](docs/USER_GUIDE.md) — guía de visitante y administrador.
- [`ADMINISTRATION.md`](docs/ADMINISTRATION.md) — panel, servicio, modos y destinos.
- [`CONFIGURATION.md`](docs/CONFIGURATION.md) — todas las variables y su efecto.
- [`ARCHITECTURE.md`](docs/ARCHITECTURE.md) — componentes, flujos y diagramas.
- [`SECURITY.md`](docs/SECURITY.md) — modelo de seguridad y riesgos conocidos.
- [`PRIVACY.md`](docs/PRIVACY.md) — datos, registros y sanitización de evidencias.
- [`TROUBLESHOOTING.md`](docs/TROUBLESHOOTING.md) — diagnóstico por síntoma.
- [`UNINSTALL.md`](docs/UNINSTALL.md) — desinstalación por capas.

## 19. Licencia

Aún **sin licencia definida**. No se incluye un archivo `LICENSE`: el propietario
del proyecto debe elegir la licencia antes de publicarlo. Mientras no exista
`LICENSE`, se reservan todos los derechos por defecto.
