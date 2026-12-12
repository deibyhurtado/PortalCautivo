# Solución de problemas

Guía por síntoma → causa posible → solución. Antes de nada:

```bash
sudo ./portal status        # estado real de cada componente
sudo ./portal logs 60       # últimas líneas de los logs del proyecto
```

> Las soluciones usan siempre comandos **acotados** del proyecto. No se
> recomienda `killall`, `pkill` por nombre ni `iptables -F`, porque afectarían a
> otros servicios del equipo.

## Instalación

- **«distribución no reconocida»**: el instalador pide confirmación; continúa solo
  si tu gestor de paquetes es compatible (apt). En otros, instala a mano las
  dependencias y vuelve a lanzar el asistente.
- **Faltan dependencias tras instalar**: revisa la salida de `install.sh`; instala
  el paquete que falte y repite `sudo ./install.sh`.

## Permisos

- **El panel o el portal no pueden escribir en `www/data/`**: comprueba que la
  carpeta pertenece a `PORTAL_USER` y es `700` (y `assets/` accesible). Reejecuta
  `sudo ./setup/configure.sh` o ajusta con `chown`/`chmod` según
  `CONFIGURATION.md`.
- **`sudo: bin/grant.sh: command not found` desde el portal**: faltan los scripts
  root o la regla sudoers. Repite `sudo ./install.sh` (instala `bin/*.sh` como
  root y `/etc/sudoers.d/portalcautivo`).

## PHP

- **El portal no arranca**: `sudo ./portal logs` → busca errores de PHP. Verifica
  `php -v` y que `php-cli` esté instalado.
- **Error 500 en el panel**: revisa `run/portal.log`. Asegúrate de no tener dos
  copias del proyecto sirviendo el mismo puerto.

## Servidor web

- **«Address already in use» en el puerto**: otro proceso usa `PORTAL_PORT`.
  Cambia el puerto con `sudo ./setup/configure.sh` o libera el que lo ocupa.
- **El navegador no detecta el portal cautivo**: entra manualmente en una página
  `http://` (no `https://`). La detección se basa en HTTP.

## hostapd (no aparece la red)

- Confirma que el adaptador soporta modo AP: `iw list` → *Supported interface
  modes* incluye `AP`.
- Verifica `/etc/NetworkManager/conf.d/99-portal-unmanaged.conf` y recarga NM.
- Revisa `run/hostapd.log`. Un canal no permitido en tu región puede impedir el
  arranque: prueba otro `CHANNEL` con el asistente.

## dnsmasq (sin IP / sin DNS)

- Revisa `run/dnsmasq.log`. Causas típicas: otro dnsmasq/servicio DNS ocupando el
  puerto 53 en esa interfaz, o rango DHCP fuera de la subred.
- Confirma que `DHCP_START`/`DHCP_END` están dentro de `SUBNET` y que `AP_IP` es
  la puerta de enlace.

## Firewall

- **Hay Internet pero sin control de portal (o al revés)**: revisa
  `sudo ./portal status` (sección firewall) y reinicia con
  `sudo ./portal restart` para reaplicar las reglas del modo.
- **Reglas residuales tras un corte**: `sudo ./portal cleanup` retira solo las
  cadenas del proyecto (marcadas `portalcautivo`).

## Conectividad

- **El cliente no sale a Internet tras autorizar**: comprueba que `WAN_IF` tiene
  salida real y que el NAT está activo (`status`). Si cambiaste de red de salida,
  reconfigura `WAN_IF`.
- **Se cae a los pocos minutos**: es el fin de sesión (`SESSION_SECS`). Auméntalo
  en el asistente si necesitas sesiones más largas.

## Autenticación (panel)

- **No acepta la contraseña**: el hash no está definido o es incorrecto. Ejecuta
  `sudo ./setup/configure.sh` y vuelve a fijar la contraseña.
- **«Demasiados intentos»**: es el control antifuerza bruta; espera ~30 s.
- **No encuentro el panel**: está en `/<ADMIN_PATH>/` (no en `/admin/` si lo
  cambiaste). Consulta `portal.env` (variable `ADMIN_PATH`).

## Redirecciones

- **Modo B no deja cargar un sitio permitido**: el dominio se resuelve a IP al
  reiniciar; si usa CDN con IPs cambiantes, añade más dominios o reinicia
  (`sudo ./portal restart`).
- **Tras autorizar no va al destino esperado**: recuerda que el **destino activo**
  del panel tiene prioridad sobre `REDIRECT_TARGET`. Revísalo en **Portal**.

## Personalización (Apariencia)

- **La imagen subida no se ve**: debe ser un formato permitido (PNG/JPG/GIF/WEBP/
  SVG/ICO) y ≤2 MB; un SVG con scripts se rechaza. Las imágenes recién elegidas se
  ven **tras guardar**.
- **La vista previa no se actualiza**: requiere sesión de admin activa; si
  caducó, vuelve a entrar.
- **Quiero volver al diseño original**: **Apariencia → Restaurar valores
  predeterminados**.
