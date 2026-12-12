# Evidencias

Esta carpeta guarda **evidencias sanitizadas** (capturas, extractos de salida)
de cada misión, para los informes.

## Reglas (ver `../docs/PRIVACY.md`)

Antes de añadir una captura o un log:

1. Oculta IP, MAC, SSID y nombre del equipo reales (usa `192.168.50.x`,
   `AA:BB:CC:…`).
2. Oculta la ruta del panel (`ADMIN_PATH`) y cualquier usuario o correo.
3. No incluyas el hash del admin, tokens ni cookies.
4. Recorta rutas personales de la terminal (`/home/<usuario>/…`).

No subas capturas sin sanitizar ni los archivos locales (`portal.env`,
`config.local.php`, `www/data/`).

## Estructura

```
evidencias/
  README.md        (este archivo)
  mision-5/        Rediseño UX/UI y personalización
```

## Pendiente de hardware

Las capturas reales del portal público, el panel y la vista previa, y las pruebas
de conectividad inalámbrica, requieren el equipo con el adaptador en modo AP
activo (`sudo ./portal start`). Hasta entonces, las comprobaciones realizadas son
de integración local (servidor PHP en `127.0.0.1`), no de radio.
