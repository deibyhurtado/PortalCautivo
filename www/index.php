<?php
require __DIR__ . '/lib/net.php';
require __DIR__ . '/lib/csrf.php';
require __DIR__ . '/lib/public-page.php';

$ip   = client_ip();
$mode = current_mode();
$th   = theme();

if ($mode === 'redireccion') {
    render_public_portal($th, ['mode' => 'redireccion', 'dest' => active_destination_url()]);
    exit;
}

// Modo A: ya autorizado -> a su destino.
if (valid_portal_ip($ip) && remaining_for($ip) > 0) {
    header('Location: ' . post_auth_target());
    exit;
}

render_public_portal($th, [
    'mode'  => 'autorizacion',
    'ip'    => $ip,
    'mins'  => intdiv(SESSION_SECS, 60),
    'mbps'  => RATE_KBIT > 0 ? round(RATE_KBIT / 1024, 1) . ' Mbit/s' : 'sin límite',
    'csrf'  => csrf_field(),
    'flash' => isset($_GET['ok']) ? 'ok' : (string)($_GET['e'] ?? ''),
]);
