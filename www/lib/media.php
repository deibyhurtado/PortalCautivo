<?php
// Sirve medios subidos por el admin (logo/fondo/favicon) desde www/data/assets.
// Solo imagenes; nunca ejecuta PHP; con proteccion anti path-traversal.
require_once __DIR__ . '/config.php';

function media_dir(): string { return DATA_DIR . '/assets'; }

function media_mime(string $ext): string {
    static $m = ['png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif',
                 'webp'=>'image/webp','svg'=>'image/svg+xml','ico'=>'image/x-icon'];
    return $m[$ext] ?? 'application/octet-stream';
}

function serve_media(string $path): void {
    $name = substr($path, strlen('/media/'));
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $name) || str_contains($name, '..')) { http_response_code(404); exit; }
    $base = realpath(media_dir());
    if ($base === false) { http_response_code(404); exit; }
    $real = realpath($base . '/' . $name);
    if ($real === false || strncmp($real, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) !== 0) { http_response_code(404); exit; }
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    if (!in_array($ext, ['png','jpg','jpeg','gif','webp','svg','ico'], true)) { http_response_code(404); exit; }
    header('Content-Type: ' . media_mime($ext));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($real));
    header('Cache-Control: public, max-age=300');
    readfile($real);
    exit;
}

/**
 * Guarda una imagen subida en www/data/assets con validacion estricta.
 * Devuelve [ok(bool), ref(string "/media/...") | motivo].
 */
function media_save_upload(array $file, string $prefix): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'sin archivo'];
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) return [false, 'error de subida'];
    if (($file['size'] ?? 0) <= 0 || $file['size'] > 2 * 1024 * 1024) return [false, 'tamaño máximo 2 MB'];
    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp) && !is_file($tmp)) return [false, 'archivo no válido'];

    // Detectar tipo real por contenido, no por la extension enviada.
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($tmp) ?: '';
    $map = ['image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp','image/svg+xml'=>'svg','image/x-icon'=>'ico','image/vnd.microsoft.icon'=>'ico'];
    if (!isset($map[$mime])) return [false, 'formato no permitido (usa PNG/JPG/GIF/WEBP/SVG/ICO)'];
    $ext = $map[$mime];

    // SVG puede contener scripts: lo rechazamos salvo saneo basico.
    if ($ext === 'svg') {
        $svg = (string)file_get_contents($tmp);
        if (preg_match('/<script|onload=|javascript:/i', $svg)) return [false, 'SVG con scripts no permitido'];
    }

    $dir = media_dir();
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $fname = preg_replace('/[^a-z0-9]/', '', strtolower($prefix)) . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    $dest = $dir . '/' . $fname;
    if (!@move_uploaded_file($tmp, $dest) && !@rename($tmp, $dest)) return [false, 'no se pudo guardar'];
    @chmod($dest, 0644);
    return [true, '/media/' . $fname];
}
