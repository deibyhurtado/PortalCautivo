<?php
require __DIR__ . '/lib/net.php';
require __DIR__ . '/lib/csrf.php';

// En modo solo-redireccion no se conceden sesiones.
if (current_mode() === 'redireccion')       { header('Location: /index.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /index.php'); exit; }
if (!csrf_valid())                          { header('Location: /index.php?e=csrf'); exit; }

// La IP a autorizar es SIEMPRE la del cliente (REMOTE_ADDR), nunca un parametro.
$ip = client_ip();
if (!valid_portal_ip($ip))                  { header('Location: /index.php?e=ip'); exit; }
if (($_POST['acepto'] ?? '') !== '1')       { header('Location: /index.php?e=terminos'); exit; }

$r = grant($ip, SESSION_SECS, RATE_KBIT);
if ($r['code'] !== 0) {
    error_log('grant fallo para ' . $ip . ': ' . $r['out']);
    header('Location: /index.php?e=fail');
    exit;
}
$visit = preg_replace('/[\x00-\x1f\x7f]/', '', (string)($_POST['visitante'] ?? ''));
error_log('[portal] acceso concedido ' . $ip . ($visit !== '' ? ' (' . mb_substr($visit, 0, 48) . ')' : ''));
header('Location: ' . post_auth_target());
exit;
