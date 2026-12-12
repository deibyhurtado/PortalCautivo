<?php
// Vista previa del portal con un tema SIN guardar. Requiere sesion admin.
// No autoriza, no toca sesiones, no escribe nada.
require __DIR__ . '/../lib/store.php';
require __DIR__ . '/../lib/public-page.php';
require __DIR__ . '/../lib/csrf.php';
boot_session();
if (empty($_SESSION['admin'])) { http_response_code(403); header('Content-Type: text/plain'); echo 'No autorizado'; exit; }
if (!csrf_valid()) { http_response_code(400); header('Content-Type: text/plain'); echo 'CSRF'; exit; }

$th = build_theme([
    'texts'      => $_POST['texts'] ?? [],
    'colors'     => $_POST['colors'] ?? [],
    'appearance' => $_POST['appearance'] ?? [],
    'form'       => $_POST['form'] ?? [],
]);

render_public_portal($th, [
    'mode'    => 'autorizacion',
    'ip'      => '192.168.50.123',
    'mins'    => intdiv(SESSION_SECS, 60),
    'mbps'    => RATE_KBIT > 0 ? round(RATE_KBIT / 1024, 1) . ' Mbit/s' : 'sin límite',
    'csrf'    => '',
    'flash'   => '',
    'preview' => true,
]);
