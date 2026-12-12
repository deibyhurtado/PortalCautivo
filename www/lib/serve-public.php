<?php
// === Servidor estatico de la pagina publica (carpeta SITE_DIR) ===
// Sirve SOLO archivos dentro de www/<SITE_DIR>, con MIME correcto, deteccion de
// index.html y pagina de reserva. Bloquea path traversal, archivos ocultos y PHP.
// No puede alcanzar lib/, admin/, config ni logs: todo se resuelve con realpath()
// y se comprueba que quede dentro de la base.
require_once __DIR__ . '/config.php';

function public_base(): string {
    $b = realpath(__DIR__ . '/../' . trim(SITE_DIR, '/'));
    return $b ?: '';
}

function public_fallback(int $code = 404): void {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    $name = htmlspecialchars(PORTAL_NAME, ENT_QUOTES);
    echo "<!doctype html><html lang=es><head><meta charset=utf-8>"
       . "<meta name=viewport content='width=device-width,initial-scale=1'>"
       . "<title>$name</title><link rel=stylesheet href=/style.css></head><body>"
       . "<div class=card><div class=brand><div class=logo>📄</div><div>"
       . "<h1>$name</h1><p class=sub>Página no disponible</p></div></div>"
       . "<p class='sub mt'>El recurso solicitado no existe en la página pública.</p>"
       . "<p class=mt><a class=btn href='/'>Volver al inicio</a></p></div></body></html>";
    exit;
}

function public_mime(string $ext): string {
    static $m = [
        'html'=>'text/html; charset=utf-8', 'htm'=>'text/html; charset=utf-8',
        'css'=>'text/css; charset=utf-8', 'js'=>'application/javascript; charset=utf-8',
        'mjs'=>'application/javascript; charset=utf-8', 'json'=>'application/json; charset=utf-8',
        'png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif',
        'svg'=>'image/svg+xml','webp'=>'image/webp','ico'=>'image/x-icon','bmp'=>'image/bmp',
        'avif'=>'image/avif','woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf',
        'otf'=>'font/otf','eot'=>'application/vnd.ms-fontobject','txt'=>'text/plain; charset=utf-8',
        'pdf'=>'application/pdf','mp4'=>'video/mp4','webm'=>'video/webm','mp3'=>'audio/mpeg',
        'map'=>'application/json; charset=utf-8',
    ];
    return $m[$ext] ?? 'application/octet-stream';
}

function serve_public(string $path): void {
    $base = public_base();
    if ($base === '') public_fallback(404);

    // Ruta relativa dentro de la carpeta publica.
    $prefix = '/' . trim(SITE_DIR, '/');
    $rel = substr($path, strlen($prefix));            // lo que sigue al prefijo
    $rel = rawurldecode($rel);
    if (strpos($rel, "\0") !== false) public_fallback(404);  // byte nulo
    $rel = ltrim($rel, '/');

    $candidate = $rel === '' ? $base : $base . '/' . $rel;
    $real = realpath($candidate);

    // Si no existe o es un directorio, intentar index.html dentro.
    if ($real === false || is_dir($real)) {
        $dir = ($real !== false && is_dir($real)) ? $real : $candidate;
        $idx = realpath(rtrim($dir, '/') . '/index.html');
        if ($idx !== false) $real = $idx; else public_fallback(404);
    }
    if ($real === false) public_fallback(404);

    // Debe quedar DENTRO de la base (bloquea ../ y enlaces fuera).
    $baseReal = $base . DIRECTORY_SEPARATOR;
    if ($real !== $base && strncmp($real, $baseReal, strlen($baseReal)) !== 0) public_fallback(403);

    // No servir archivos ocultos ni codigo ejecutable.
    $name = basename($real);
    if ($name[0] === '.') public_fallback(403);
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    if (in_array($ext, ['php','phtml','php3','php4','php5','php7','phps','phar','htaccess','ht'], true))
        public_fallback(403);
    if (!is_file($real) || !is_readable($real)) public_fallback(404);

    header('Content-Type: ' . public_mime($ext));
    header('Content-Length: ' . filesize($real));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=300');
    readfile($real);
    exit;
}
