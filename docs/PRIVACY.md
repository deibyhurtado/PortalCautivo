# Privacidad

PortalCautivo está pensado para un laboratorio propio. Recoge los datos técnicos
mínimos para funcionar y no envía nada a servicios externos.

## Datos técnicos necesarios para operar

- **IP del cliente** (asignada por DHCP) y su estado de autorización: se guardan
  en memoria del sistema (conjunto `ipset`, reglas `tc`/`iptables`) mientras dura
  la sesión; expiran solas con `SESSION_SECS`.
- **DHCP/DNS**: dnsmasq registra concesiones y consultas en su log (`run/`) para
  diagnóstico.
- **MAC**: aparece en las concesiones DHCP de dnsmasq (log local), no la usa el
  portal para autorizar.

## Datos de visitantes que se registran

- Si el administrador activa el campo de **nombre**, el valor se escribe en el log
  de PHP junto al evento de autorización (prefijo `[portal]`), recortado y sin
  caracteres de control. Es opcional y meramente informativo.
- El portal **no** pide contraseñas, documentos de identidad ni datos sensibles.
- No se usan cookies de seguimiento; la única cookie es la de **sesión del
  administrador**.
- El panel en vivo consulta `/<ADMIN_PATH>/api.php` (solo con sesión de admin).
  Devuelve los mismos datos de estado que ya muestra el panel, con
  `Cache-Control: no-store` para que no queden cacheados; **no almacena datos
  nuevos** ni información de visitantes.

## Ubicación de los registros

| Dónde | Qué |
|---|---|
| `run/portal.log` | Salida del portal PHP (eventos `[portal]`, `[portal-admin]`). |
| `run/dnsmasq.log` | DHCP y DNS. |
| `run/hostapd.log` | Punto de acceso. |

Todo `run/` está en `.gitignore`.

## Configuraciones locales

- `setup/portal.env` (valores de red, no secretos).
- `www/lib/config.local.php` (hash del admin — secreto).
- `www/data/*.json` + `assets/` (estado del panel, incluidas imágenes subidas).

Ninguno se versiona.

## Archivos que NO deben compartirse

- `setup/portal.env` (interfaces, IP, SSID reales).
- `www/lib/config.local.php` (hash).
- `www/data/` (estado y medios).
- Cualquier `*.log`, `*.pid` de `run/`.
- Capturas de pantalla sin sanitizar (ver abajo).

## Responsabilidades del administrador

- Informar a los visitantes de que es una red controlada y de qué se registra.
- Usar la herramienta solo en redes propias y con permiso.
- Custodiar los archivos locales y las copias de seguridad (`.bak`).
- Cumplir la normativa aplicable sobre datos y comunicaciones de su jurisdicción.

## Procedimiento para sanitizar evidencias

Antes de compartir capturas o logs para informes o para GitHub:

1. Oculta **IP, MAC, SSID y nombre del equipo** reales (usa valores ficticios
   como `192.168.50.x`, `AA:BB:CC:…`).
2. Oculta la **ruta del panel** (`ADMIN_PATH`) y cualquier usuario/correo.
3. No incluyas el contenido de `config.local.php` ni tokens/cookies.
4. Recorta la terminal para no mostrar rutas personales (`/home/<usuario>/…`).
5. Guarda las capturas sanitizadas en `evidencias/`; no subas las originales.

> Esta documentación y las plantillas de ejemplo no contienen información
> personal del desarrollador ni del equipo de desarrollo; usan solo valores
> ficticios.
