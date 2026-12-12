# Guía de uso

Esta guía está pensada para **dos públicos**: el visitante que quiere conectarse
y el administrador que gestiona el portal. El lenguaje es sencillo a propósito.

---

## Para el visitante

### Cómo conectarse

1. Conéctate a la red Wi-Fi cuyo nombre te indiquen (por defecto, el que muestre
   el portal como «Red»).
2. Tu teléfono o portátil **abrirá solo** una ventana de inicio de sesión
   (detección de portal cautivo). Si no se abre, abre el navegador y entra en
   cualquier página `http://` (no `https://`).

### Qué ve el visitante

Una página centrada con el nombre del portal, la red, un mensaje de bienvenida y,
según el modo:

- **Modo autorización:** las condiciones de uso, una casilla para aceptarlas y un
  botón para conectarse. Opcionalmente, un campo de nombre si el administrador lo
  activó.
- **Modo solo redirección:** un mensaje breve y la redirección automática al
  destino configurado (con un botón «Continuar» por si no redirige solo).

### Cómo funciona el formulario

1. Lee las condiciones.
2. Marca la casilla de aceptación (el botón se habilita).
3. Pulsa el botón de conexión. Verás un indicador de «Conectando…».

### Qué ocurre después de aceptar

- Si todo va bien, se habilita tu acceso a Internet y verás una confirmación o
  serás llevado al destino configurado (una página de estado con el **tiempo
  restante**, tu página personalizada o una web externa).
- Tu sesión tiene **tiempo** y **velocidad** limitados; cuando el tiempo acaba,
  vuelve a aparecer el portal.
- Si algo falla, verás un mensaje claro (por ejemplo, «Debes aceptar las
  condiciones» o «No se pudo habilitar el acceso»); nunca errores técnicos.

---

## Para el administrador

El panel está en una **ruta privada** configurada en la instalación
(`ADMIN_PATH`). Por ejemplo, si `ADMIN_PATH=panel` y el portal está en
`192.168.50.1:8080`, el panel es:

```
http://192.168.50.1:8080/panel/
```

No se enlaza desde la página pública. (Detalles en `ADMINISTRATION.md`.)

### Entrar

Introduce usuario y contraseña definidos en el asistente. Tras varios intentos
fallidos el acceso se frena temporalmente.

### Consultar clientes y sesiones (Inicio)

El panel **Inicio** muestra tarjetas con: estado del Access Point, procesos,
número de sesiones activas, autorizados, reglas de firewall y velocidad
configurada; y una tabla de clientes con IP, estado y **tiempo restante**. Desde
ahí puedes **revocar** el acceso de un cliente (pide confirmación).

### Administrar destinos (Portal)

En **Portal** eliges el **modo** (A o B) y gestionas los **destinos web**:
agregar, editar, activar/desactivar, marcar el **predeterminado** y eliminar.
También defines los **dominios permitidos** de la red para el modo B.

Las URLs se validan: solo `http(s)`, sin `javascript:`/`data:`/`file:`, sin
credenciales, sin apuntar al propio portal.

### Cambiar la apariencia (Apariencia)

En **Apariencia** personalizas el portal **sin editar código**:

- **Identidad:** logotipo, favicon e imagen de fondo (subida o URL).
- **Textos:** título, subtítulo, descripción, texto del botón, condiciones,
  mensajes de éxito/error y pie.
- **Colores:** fondo, tarjetas, texto, primario, secundario, bordes y estados.
- **Apariencia:** tipo de fondo, transparencia, bordes redondeados, ancho,
  tamaño del logo, alineación, tipografía y estilo de botón.
- **Formulario:** pedir o no el nombre del visitante.

A la derecha hay una **vista previa en vivo** (botones Móvil / Escritorio) que
refleja los cambios **antes de guardar** (sin autorizar a nadie ni tocar
sesiones). Las imágenes recién elegidas se ven tras guardar.

Botones: **Guardar cambios**, **Cancelar** (descarta lo no guardado) y
**Restaurar valores predeterminados**.

### Restaurar los valores predeterminados

En **Apariencia**, el botón **Restaurar valores predeterminados** (pide
confirmación) borra el tema personalizado y vuelve al diseño por defecto. No
afecta a destinos, modo ni configuración de red.

### Página personalizada avanzada

Si prefieres tu propio HTML, coloca tu sitio en `www/sitio/` (o la carpeta de
`SITE_DIR`) con rutas relativas y elige el destino `sitio`. Ver
`ADMINISTRATION.md` y `CONFIGURATION.md`.
