# Seguridad

Este documento describe lo que está **implementado y verificado** en el código.
No se afirma ninguna protección que no exista.

## Modelo de seguridad

- El portal PHP se ejecuta **sin privilegios** (usuario `PORTAL_USER`, no root).
- Las acciones de red privilegiadas se delegan en 4 scripts root
  (`bin/grant.sh`, `revoke.sh`, `list.sh`, `status.sh`) mediante `sudo -n`, con
  una regla `sudoers.d` acotada exclusivamente a esos scripts.
- La red Wi-Fi es **abierta a propósito**: el control de acceso lo hace el
  portal, no WPA. Úsalo solo en un laboratorio propio.

## Autenticación

- Contraseña del admin almacenada como hash con `password_hash()` y verificada
  con `password_verify()`; el usuario se compara con `hash_equals()`.
- Si no hay hash configurado, el login está **deshabilitado** (no hay contraseña
  por defecto).
- Control de intentos: tras 5 fallos, bloqueo temporal (~30 s) y retardo escalado
  por intento; cada fallo se registra (sin credenciales).

## Protección CSRF

- Token por sesión (`bin2hex(random_bytes(32))`), comparado con `hash_equals()`.
- Se exige en login, revocación, gestión de destinos, cambio de modo, dominios
  permitidos, guardado/restauración de apariencia y en la vista previa.

## Sesiones y cookies

- Cookies de sesión `HttpOnly` + `SameSite=Lax`.
- `session_regenerate_id(true)` al autenticar.
- Logout: limpia `$_SESSION`, expira la cookie y destruye la sesión.

## Validación de entradas

- Autorización **solo** para `REMOTE_ADDR`, validado contra la subred del portal
  (derivada de `AP_IP`); nunca se acepta una IP por GET/POST.
- `bin/*.sh` validan la IP (rango de la subred), entrecomillan variables y usan
  `set -euo pipefail` (salvo `status.sh`, de solo lectura, que usa `set -uo` para
  emitir JSON siempre).
- URLs de destino: solo `http(s)`, sin `javascript:`/`data:`/`file:`, sin
  credenciales incrustadas, sin caracteres de control, sin apuntar al propio
  portal/admin.
- SSID: 1–32 bytes, sin control ni `" \ \` $`.
- Textos y colores del tema: se recortan los caracteres de control, se limita la
  longitud y los colores deben ser `#RRGGBB`.

## Protección de XSS

- Toda salida dinámica se escapa con `htmlspecialchars()`.
- El destino de redirección se escapa en atributos y se serializa con
  `json_encode()` en JavaScript.

## Protección de archivos internos

- El router envía cualquier ruta desconocida a la bienvenida: `lib/`, la
  configuración, los secretos y los logs **no** son accesibles por URL.
- El servidor estático de la página pública resuelve con `realpath()` y exige que
  el archivo quede **dentro** de la carpeta pública (bloquea *path traversal*
  incluso con rutas codificadas), rechaza archivos ocultos y no ejecuta PHP.

## Validación de imágenes

- Las imágenes del panel se validan por **tipo real** (`finfo`, no por la
  extensión enviada), tamaño (≤2 MB) y extensión permitida (PNG/JPG/GIF/WEBP/
  SVG/ICO).
- Un SVG con `<script>`, `onload=` o `javascript:` se rechaza.
- Se guardan con nombre aleatorio en `www/data/assets` y se sirven como estáticos
  por `/media/` con `X-Content-Type-Options: nosniff`; **nunca** se ejecutan.

## Protección de rutas administrativas

- La ruta del panel es configurable (`ADMIN_PATH`), no se enlaza en público y no
  se revela en errores.
- **Ocultar la ruta no sustituye la autenticación.** Todas las páginas y
  endpoints del panel comprueban la sesión en el backend; conocer la URL no da
  acceso.
- El router sirve únicamente una lista blanca de scripts del panel; subrutas
  desconocidas devuelven el portal público.

## Permisos y privilegios

- `bin/*.sh`: propiedad de `root:root`, modo 755 (no editables por el usuario).
- `/etc/sudoers.d/portalcautivo`: permite a `PORTAL_USER` ejecutar **solo** esos 4
  scripts, sin contraseña; validado con `visudo -cf`.
- `setup/portal.env` y `www/lib/config.local.php`: modo 600, propiedad de
  `PORTAL_USER`. `www/data/` modo 700.
- El firewall usa cadenas propias marcadas con el comentario `portalcautivo`;
  `firewall-down.sh` borra **solo** esas reglas, sin tocar Docker ni el resto.

## Límites de confianza

- El panel web **no** ejecuta `start/stop/restart/cleanup` (eso es CLI con
  `sudo`), para no ampliar los privilegios del proceso PHP.
- dnsmasq está atado solo a la interfaz del AP: no secuestra el DNS global del
  equipo.

## Riesgos conocidos

- Red Wi-Fi abierta (sin cifrado WPA); el tráfico entre cliente y AP no está
  cifrado. Solo para laboratorio.
- **HTTPS no se intercepta ni se suplanta**: la detección de portal cautivo se
  basa en HTTP. Un destino `https://` solo carga si el cliente está autorizado
  (A) o su dominio está permitido (B).
- En modo B, los dominios permitidos se resuelven a IP al reiniciar; los CDN con
  IPs cambiantes pueden requerir reiniciar o añadir más dominios.
- No hay HTTPS en el propio portal (servidor `php -S` en una red local de
  laboratorio).

## Recomendaciones para administradores

- Elige una `ADMIN_PATH` no evidente y una contraseña fuerte.
- No publiques capturas con IPs, MAC, SSID reales ni la ruta del panel.
- Revisa `PRIVACY.md` antes de compartir evidencias o logs.
- Mantén `setup/portal.env`, `www/lib/config.local.php` y `www/data/` fuera de
  cualquier repositorio (ya están en `.gitignore`).
