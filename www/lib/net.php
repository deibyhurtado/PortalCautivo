<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/store.php';

/** IP del cliente (normaliza IPv4-mapped). */
function client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (str_starts_with($ip, '::ffff:')) $ip = substr($ip, 7);
    return $ip;
}

/** Valida que la IP pertenezca a la subred /24 del portal (derivada de AP_IP). */
function valid_portal_ip(string $ip): bool {
    $p = explode('.', AP_IP);
    if (count($p) !== 4) return false;
    $prefix = preg_quote("$p[0].$p[1].$p[2]", '/');
    if (!preg_match('/^' . $prefix . '\.(\d{1,3})$/', $ip, $m)) return false;
    $o = (int)$m[1];
    return $o >= 1 && $o <= 254;
}

/** Ejecuta un script de bin/ como root via sudo -n. Devuelve [out, code]. */
function run_bin(string $script, array $args): array {
    // lista blanca de scripts permitidos
    if (!in_array($script, ['grant.sh', 'revoke.sh', 'list.sh', 'status.sh'], true)) {
        return ['out' => 'script no permitido', 'code' => 255];
    }
    $cmd = 'sudo -n ' . escapeshellarg(realpath(BIN_DIR) . '/' . $script);
    foreach ($args as $a) $cmd .= ' ' . escapeshellarg((string)$a);
    $cmd .= ' 2>&1';
    exec($cmd, $o, $code);
    return ['out' => implode("\n", $o), 'code' => $code];
}

function grant(string $ip, int $secs, int $rate): array {
    if (!valid_portal_ip($ip)) return ['out' => 'ip invalida', 'code' => 2];
    return run_bin('grant.sh', [$ip, $secs, $rate]);
}

function revoke(string $ip): array {
    if (!valid_portal_ip($ip)) return ['out' => 'ip invalida', 'code' => 2];
    return run_bin('revoke.sh', [$ip]);
}

/** Sesiones activas: [['ip'=>.., 'remaining'=>segundos], ...] */
function sessions(): array {
    $r = run_bin('list.sh', []);
    $out = [];
    foreach (explode("\n", trim($r['out'])) as $line) {
        if ($line === '') continue;
        $p = preg_split('/\s+/', $line);
        if (!valid_portal_ip($p[0] ?? '')) continue;
        $out[] = ['ip' => $p[0], 'remaining' => (int)($p[1] ?? 0)];
    }
    return $out;
}

/** Segundos restantes de una IP (0 si no esta autorizada). */
function remaining_for(string $ip): int {
    foreach (sessions() as $s) if ($s['ip'] === $ip) return $s['remaining'];
    return 0;
}

/** Estado del sistema (solo lectura, via bin/status.sh como root). Degrada si no hay sudo. */
function status_report(): array {
    $r = run_bin('status.sh', []);
    $j = json_decode(trim($r['out']), true);
    if (!is_array($j)) {
        return ['ok' => false, 'hostapd' => null, 'dnsmasq' => null, 'php' => null,
                'ap_state' => '', 'fw_rules' => 0, 'tc' => null, 'auth_count' => 0, 'garden_count' => 0];
    }
    $j['ok'] = true;
    return $j;
}

function fmt_mmss(int $secs): string {
    return sprintf('%02d:%02d', intdiv($secs, 60), $secs % 60);
}

/** Destino tras aceptar condiciones, segun REDIRECT_TARGET (config). */
function redirect_target(): string {
    $d = REDIRECT_TARGET;
    if ($d === 'sitio') return '/' . trim(SITE_DIR, '/') . '/';
    if ($d === 'destino') { $u = active_destination_url(); if ($u !== '') return $u; }
    if (preg_match('#^https?://#i', $d)) return $d;
    return '/status.php';
}

/** Destino tras una autorizacion correcta: el destino activo del admin si existe,
 *  si no, el configurado en REDIRECT_TARGET. */
function post_auth_target(): string {
    $u = active_destination_url();
    return $u !== '' ? $u : redirect_target();
}
