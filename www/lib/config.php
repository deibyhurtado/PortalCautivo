<?php
// Idempotente: el router de `php -S` puede incluir este archivo mas de una vez.
if (defined('PORTAL_CONFIG_LOADED')) return;
define('PORTAL_CONFIG_LOADED', 1);

// === Configuracion del portal ===
// Fuente unica NO secreta: setup/portal.env  (leida aqui).
// Unico secreto: www/lib/config.local.php     (solo ADMIN_PASS_HASH).

/** Lee setup/portal.env en un array KEY=>value (tolerante a comentarios y comillas). */
if (!function_exists('portal_env')) {
function portal_env(): array {
    static $env = null;
    if ($env !== null) return $env;
    $env = [];
    $f = __DIR__ . '/../../setup/portal.env';
    if (!is_file($f)) $f = __DIR__ . '/../../setup/portal.env.example';
    if (is_file($f)) {
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (!preg_match('/^\s*([A-Z_][A-Z0-9_]*)=(.*)$/', $line, $m)) continue;
            $rhs = ltrim($m[2]);
            if ($rhs !== '' && $rhs[0] === '"') {
                if (preg_match('/^"([^"]*)"/', $rhs, $q)) $env[$m[1]] = $q[1];
            } else {
                $env[$m[1]] = trim(preg_replace('/\s+#.*$/', '', $rhs));
            }
        }
    }
    return $env;
}
}

$E = portal_env();

// Secreto (hash del admin). Hash vacio => login deshabilitado.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) require $local;

// --- Valores (portal.env manda; config.local.php puede sobrescribir con define()) ---
defined('AP_IP')        || define('AP_IP',        $E['AP_IP']        ?? '192.168.50.1');
defined('PORTAL_PORT')  || define('PORTAL_PORT', (int)($E['PORTAL_PORT'] ?? 8080));
defined('SSID_NAME')    || define('SSID_NAME',    $E['SSID']         ?? 'Portal-Demo');
defined('PORTAL_NAME')  || define('PORTAL_NAME',  $E['PORTAL_NAME']  ?? 'Portal-Demo');
defined('PORTAL_MODE')  || define('PORTAL_MODE',  $E['PORTAL_MODE']  ?? 'autorizacion');
defined('SITE_DIR')     || define('SITE_DIR',     $E['SITE_DIR']     ?? 'sitio');
defined('SESSION_SECS') || define('SESSION_SECS',(int)($E['SESSION_SECS'] ?? 600));
defined('RATE_KBIT')    || define('RATE_KBIT',   (int)($E['RATE_KBIT']    ?? 2048));
defined('REDIRECT_TARGET') || define('REDIRECT_TARGET', $E['REDIRECT_TARGET'] ?? 'status');
defined('REDIRECT_NAME')   || define('REDIRECT_NAME',   $E['REDIRECT_NAME']   ?? '');
defined('ADMIN_USER')   || define('ADMIN_USER',   $E['ADMIN_USER']   ?? 'admin');
defined('ADMIN_PASS_HASH') || define('ADMIN_PASS_HASH', '');

// Ruta del panel (configurable, NO adivinable). Sanitizada: letras/numeros/_-, 3..64.
$ap = $E['ADMIN_PATH'] ?? 'admin';
if (!preg_match('/^[A-Za-z0-9_-]{3,64}$/', $ap)) $ap = 'admin';
defined('ADMIN_PATH') || define('ADMIN_PATH', $ap);
defined('ADMIN_BASE') || define('ADMIN_BASE', '/' . ADMIN_PATH);

define('BIN_DIR', __DIR__ . '/../../bin');
// Estado editable por el panel (modo, destinos, hosts permitidos). Escribible solo por PORTAL_USER.
define('DATA_DIR', __DIR__ . '/../data');
