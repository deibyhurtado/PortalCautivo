<?php
// Endpoint JSON del panel para actualizaciones parciales (sin recargar la pagina).
// Solo lectura por GET; accion 'revocar' por POST con CSRF. Requiere sesion admin.
require __DIR__ . '/../lib/net.php';
require __DIR__ . '/../lib/csrf.php';
boot_session();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

if (empty($_SESSION['admin'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'no-auth']);
    exit;
}

// --- Acciones que cambian estado: POST + CSRF ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'csrf']); exit; }
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'revocar') {
        $ip = $_POST['ip'] ?? '';
        if (!valid_portal_ip($ip)) { echo json_encode(['ok' => false, 'error' => 'ip']); exit; }
        $r = revoke($ip);
        if (($r['code'] ?? 1) !== 0) { echo json_encode(['ok' => false, 'error' => 'fail']); exit; }
        error_log("[portal-admin] revocar $ip");
        // sigue y devuelve el estado fresco con 'done'
        $done = ['accion' => 'revocar', 'ip' => $ip];
    } else {
        http_response_code(400); echo json_encode(['ok' => false, 'error' => 'accion']); exit;
    }
}

// --- Estado actual (lectura) ---
$st   = status_report();
$list = sessions();
$mode = current_mode();
$apOn = (($st['ap_state'] ?? '') === 'ENABLED') || !empty($st['hostapd']);

$clients = [];
foreach ($list as $s) {
    $clients[] = ['ip' => $s['ip'], 'remaining' => (int)$s['remaining'], 'mmss' => fmt_mmss((int)$s['remaining'])];
}

echo json_encode([
    'ok'           => true,
    'ts'           => time(),
    'status_ok'    => !empty($st['ok']),
    'ap_on'        => $apOn,
    'ap_state'     => $st['ap_state'] ?? '',
    'mode'         => $mode,
    'hostapd'      => $st['hostapd'] ?? null,
    'dnsmasq'      => $st['dnsmasq'] ?? null,
    'php'          => $st['php'] ?? null,
    'tc'           => !empty($st['tc']),
    'auth_count'   => (int)($st['auth_count'] ?? 0),
    'fw_rules'     => (int)($st['fw_rules'] ?? 0),
    'garden_count' => (int)($st['garden_count'] ?? 0),
    'sessions'     => count($list),
    'clients'      => $clients,
    'done'         => $done ?? null,
]);
