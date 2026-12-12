# Evidencias — Misión 5 (Rediseño UX/UI y personalización)

Coloca aquí las capturas **sanitizadas** de la Misión 5. Sugerencia de archivos:

- `publica-escritorio.png` — portal público (modo autorización) en escritorio.
- `publica-movil.png` — portal público en móvil.
- `publica-redireccion.png` — portal en modo solo redirección.
- `panel-inicio.png` — panel: Inicio (resumen + clientes).
- `panel-portal.png` — panel: Portal (modo + destinos).
- `panel-apariencia.png` — panel: Apariencia (editor + vista previa).
- `apariencia-preview-movil.png` — vista previa en modo móvil.

## Comprobaciones de integración ya realizadas (sin hardware de radio)

Ejecutadas con el servidor PHP local (`127.0.0.1`), sin autorizaciones reales:

- Lint completo: PHP (`php -l`) y Bash (`bash -n`) sin errores.
- Ruta admin configurable: `/admin/*` muestra el portal público cuando
  `ADMIN_PATH` no es `admin`; la ruta configurada sirve el panel.
- Login → 302 al panel; `Inicio` y `Apariencia` renderizan.
- Vista previa refleja cambios de color y textos **sin guardar**; sin sesión → 403.
- Guardar tema → persiste en `www/data/theme.json` y la página pública lo refleja;
  imagen subida servida por `/media/` (200, tipo correcto); restaurar → vuelve a
  los valores por defecto.
- 0 errores fatales de PHP en los registros de prueba.

> Las capturas de pantalla reales y las pruebas de conectividad inalámbrica
> quedan pendientes del equipo con el AP activo.
