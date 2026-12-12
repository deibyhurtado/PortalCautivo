<?php
// Router para `php -S`. Cualquier ruta desconocida muestra la bienvenida
// (asi se captura la deteccion de portal cautivo del sistema operativo).
require_once __DIR__ . '/lib/config.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$sdir = '/' . trim(SITE_DIR, '/');
$abase = ADMIN_BASE;

// --- Panel admin en ruta configurable ---
// Si la ruta personalizada NO es 'admin', las peticiones a /admin* se tratan como
// publicas (no revelan el panel). Nunca se sirve la carpeta fisica directamente.
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    if (ADMIN_PATH !== 'admin') { require __DIR__ . '/index.php'; return true; }  // no revelar
}
if ($path === $abase) { header('Location: ' . $abase . '/'); exit; }
if (str_starts_with($path, $abase . '/')) {
    $sub = substr($path, strlen($abase) + 1);
    if ($sub === '' || $sub === '/') $sub = 'index.php';
    $allow = ['index.php', 'login.php', 'logout.php', 'redirecciones.php', 'apariencia.php', 'preview.php', 'api.php'];
    if (in_array($sub, $allow, true)) { require __DIR__ . '/admin/' . $sub; return true; }
    require __DIR__ . '/index.php'; return true;   // subruta admin desconocida -> portal
}

// --- Medios subidos (logo/fondo/favicon): estaticos, nunca ejecutables ---
if (str_starts_with($path, '/media/')) {
    require __DIR__ . '/lib/media.php';
    serve_media($path);
    return true;
}

$endpoints = ['/index.php', '/authorize.php', '/status.php'];

if (in_array($path, $endpoints, true)) return false;  // endpoints del portal

// Pagina publica: servidor estatico PROPIO (MIME + anti path-traversal).
if ($path === $sdir || str_starts_with($path, $sdir . '/')) {
    require __DIR__ . '/lib/serve-public.php';
    serve_public($path);
    return true;
}

if (str_starts_with($path, '/assets')) return false;  // estaticos internos
if (preg_match('#\.(css|js|png|ico|jpg|jpeg|svg|gif|webp|woff2?)$#i', $path)) return false;

// todo lo demas -> bienvenida
require __DIR__ . '/index.php';
