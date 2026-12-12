<?php
// === Capa de datos editable por el panel ===
// Persiste en www/data/*.json (escribible solo por PORTAL_USER). Lectura y
// escritura atomicas con bloqueo. No contiene secretos.
require_once __DIR__ . '/config.php';

function store_dir(): string {
    $d = DATA_DIR;
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

function store_read(string $file, $default) {
    $p = DATA_DIR . '/' . $file;          // lectura: NO crear el directorio
    if (!is_file($p)) return $default;
    $raw = file_get_contents($p);
    $j = json_decode($raw, true);
    return is_array($j) ? $j : $default;
}

function store_write(string $file, $data): bool {
    $dir = store_dir();
    $p   = $dir . '/' . $file;
    $tmp = $p . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    @chmod($tmp, 0600);
    return rename($tmp, $p);
}

// ---------------- Modo de funcionamiento ----------------
// 'autorizacion' (A: portal con sesiones) | 'redireccion' (B: solo redirigir)
function current_mode(): string {
    $s = store_read('state.json', []);
    $m = $s['mode'] ?? PORTAL_MODE;
    return in_array($m, ['autorizacion', 'redireccion'], true) ? $m : 'autorizacion';
}
function set_mode(string $m): bool {
    if (!in_array($m, ['autorizacion', 'redireccion'], true)) return false;
    $s = store_read('state.json', []);
    $s['mode'] = $m;
    return store_write('state.json', $s);
}

// ---------------- Validacion de URL de destino ----------------
/** Devuelve [ok(bool), motivo(string)]. Solo http/https, sin credenciales ni esquemas peligrosos. */
function validate_dest_url(string $url): array {
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048)            return [false, 'URL vacia o demasiado larga'];
    if (preg_match('/[\x00-\x1f\x7f]/', $url))          return [false, 'contiene caracteres de control'];
    // esquema explicito http/https
    if (!preg_match('#^https?://#i', $url))             return [false, 'solo se permite http:// o https://'];
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']))      return [false, 'URL malformada'];
    $scheme = strtolower($parts['scheme'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true))    return [false, 'esquema no permitido'];
    if (isset($parts['user']) || isset($parts['pass'])) return [false, 'no se permiten credenciales incrustadas'];
    if (strpos($url, '@') !== false && !preg_match('#^https?://[^@/]+(/|$)#i', $url))
                                                         return [false, 'no se permiten credenciales incrustadas'];
    // no apuntar al propio portal / endpoints internos
    $host = strtolower($parts['host']);
    $internos = [strtolower(AP_IP), '127.0.0.1', 'localhost', '::1', '0.0.0.0'];
    if (in_array($host, $internos, true))               return [false, 'no se permite apuntar al propio portal'];
    return [true, ''];
}

/** Host (dominio) de una URL ya validada, en minusculas. */
function url_host(string $url): string {
    $h = parse_url($url, PHP_URL_HOST);
    return $h ? strtolower($h) : '';
}

// ---------------- Destinos web ----------------
function destinations_all(): array {
    return store_read('destinations.json', []);
}
function destinations_save(array $list): bool {
    return store_write('destinations.json', array_values($list));
}
function destination_get(string $id): ?array {
    foreach (destinations_all() as $d) if (($d['id'] ?? '') === $id) return $d;
    return null;
}
function destination_add(string $name, string $url): array {
    [$ok, $why] = validate_dest_url($url);
    if (!$ok) return [false, $why];
    $name = trim($name);
    if ($name === '' || strlen($name) > 64 || preg_match('/[\x00-\x1f\x7f]/', $name))
        return [false, 'nombre invalido'];
    $list = destinations_all();
    $list[] = ['id' => bin2hex(random_bytes(6)), 'name' => $name, 'url' => $url, 'enabled' => true];
    return [destinations_save($list), 'agregado'];
}
function destination_update(string $id, string $name, string $url): array {
    [$ok, $why] = validate_dest_url($url);
    if (!$ok) return [false, $why];
    $name = trim($name);
    if ($name === '' || strlen($name) > 64 || preg_match('/[\x00-\x1f\x7f]/', $name))
        return [false, 'nombre invalido'];
    $list = destinations_all(); $found = false;
    foreach ($list as &$d) if (($d['id'] ?? '') === $id) { $d['name'] = $name; $d['url'] = $url; $found = true; }
    unset($d);
    return $found ? [destinations_save($list), 'actualizado'] : [false, 'no existe'];
}
function destination_set_enabled(string $id, bool $en): bool {
    $list = destinations_all(); $found = false;
    foreach ($list as &$d) if (($d['id'] ?? '') === $id) { $d['enabled'] = $en; $found = true; }
    unset($d);
    if (!$en && active_destination_id() === $id) set_active_destination(''); // no dejar activo uno deshabilitado
    return $found && destinations_save($list);
}
function destination_delete(string $id): bool {
    $list = array_values(array_filter(destinations_all(), fn($d) => ($d['id'] ?? '') !== $id));
    if (active_destination_id() === $id) set_active_destination('');
    return destinations_save($list);
}

// ---------------- Destino activo (predeterminado) ----------------
function active_destination_id(): string {
    $s = store_read('state.json', []);
    return (string)($s['active_destination'] ?? '');
}
function set_active_destination(string $id): bool {
    if ($id !== '') {
        $d = destination_get($id);
        if (!$d || empty($d['enabled'])) return false;   // solo uno habilitado puede ser activo
    }
    $s = store_read('state.json', []);
    $s['active_destination'] = $id;
    return store_write('state.json', $s);
}
function active_destination(): ?array {
    $id = active_destination_id();
    if ($id === '') return null;
    $d = destination_get($id);
    return ($d && !empty($d['enabled'])) ? $d : null;
}
function active_destination_url(): string {
    $d = active_destination();
    return $d['url'] ?? '';
}

// ---------------- Hosts permitidos (politica de red, modo B) ----------------
function allowed_hosts(): array {
    return array_values(store_read('allowed-hosts.json', []));
}
function set_allowed_hosts(array $hosts): bool {
    $clean = [];
    foreach ($hosts as $h) {
        $h = strtolower(trim($h));
        if ($h === '') continue;
        // dominio simple o host valido (sin esquema, sin barra, sin control)
        if (preg_match('/^[a-z0-9.-]+$/', $h) && strlen($h) <= 253) $clean[$h] = true;
    }
    return store_write('allowed-hosts.json', array_keys($clean));
}

/** Hosts que la politica de red debe permitir en modo B: los configurados + el del destino activo. */
function garden_hosts(): array {
    $hosts = allowed_hosts();
    $u = active_destination_url();
    if ($u !== '') { $h = url_host($u); if ($h !== '') $hosts[] = $h; }
    return array_values(array_unique($hosts));
}

// ============================================================================
//  Tema / apariencia del portal publico (editable desde el panel, sin codigo)
// ============================================================================
function theme_defaults(): array {
    return [
        'texts' => [
            'welcome_title' => 'Acceso a Internet',
            'subtitle'      => '',
            'description'   => 'Conéctate a la red de forma rápida y segura.',
            'btn_text'      => 'Conectarme',
            'terms_text'    => 'Servicio de acceso a Internet para prácticas. Al conectarte aceptas un uso responsable y legal de la red y entiendes que la sesión tiene tiempo y velocidad limitados.',
            'terms_label'   => 'He leído y acepto las condiciones de uso.',
            'success_msg'   => '✓ Acceso habilitado. ¡Ya puedes navegar!',
            'error_msg'     => 'No se pudo habilitar el acceso. Inténtalo de nuevo.',
            'footer'        => '',
        ],
        'colors' => [
            'bg' => '#0B1120', 'surface' => '#151F32', 'text' => '#F1F5F9',
            'primary' => '#22D3EE', 'success' => '#34D399', 'secondary' => '#6366F1',
            'warning' => '#FBBF24', 'error' => '#FB7185', 'border' => '#94A3B8',
        ],
        'appearance' => [
            'bg_mode'     => 'gradient',   // gradient | solid | image
            'bg_image'    => '',
            'logo_image'  => '',
            'favicon'     => '',
            'card_opacity'=> 62,           // 0..100
            'radius'      => 16,           // px
            'width'       => 440,          // px (ancho tarjeta)
            'align'       => 'center',     // center | left
            'logo_size'   => 46,           // px
            'font'        => 'system',     // system | serif | mono | rounded
            'btn_style'   => 'solid',      // solid | outline
        ],
        'form' => [
            'ask_name'   => false,
            'name_label' => 'Tu nombre',
            'name_help'  => 'Solo para identificar tu equipo (opcional).',
        ],
    ];
}

/** Tema efectivo: lo guardado fusionado sobre los valores por defecto. */
function theme(): array {
    $d = theme_defaults();
    $s = store_read('theme.json', []);
    foreach ($d as $sec => $vals) {
        if (isset($s[$sec]) && is_array($s[$sec])) $d[$sec] = array_merge($vals, array_intersect_key($s[$sec], $vals));
    }
    return $d;
}

function sane_hex(string $c, string $def): string {
    $c = trim($c);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtoupper($c) : $def;
}
function sane_text(string $t, int $max): string {
    $t = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $t); // quita control (deja \n \t)
    if (mb_strlen($t) > $max) $t = mb_substr($t, 0, $max);
    return trim($t);
}
function sane_int(string $v, int $min, int $max, int $def): int {
    if (!preg_match('/^-?\d+$/', trim($v))) return $def;
    return max($min, min($max, (int)$v));
}
function sane_enum(string $v, array $allowed, string $def): string {
    return in_array($v, $allowed, true) ? $v : $def;
}
/** URL http(s) o referencia local /media/... ; vacío permitido. */
function sane_image_ref(string $v): string {
    $v = trim($v);
    if ($v === '') return '';
    if (str_starts_with($v, '/media/') && preg_match('#^/media/[A-Za-z0-9._-]+$#', $v)) return $v;
    if (preg_match('#^https?://#i', $v) && !preg_match('/[\x00-\x1f\x7f"]/', $v) && strlen($v) <= 2048) return $v;
    return '';
}

/** Construye un tema saneado desde datos de formulario (NO lo guarda). */
function build_theme(array $in): array {
    $d = theme_defaults();
    $t = $in['texts'] ?? [];
    $c = $in['colors'] ?? [];
    $a = $in['appearance'] ?? [];
    $f = $in['form'] ?? [];
    $out = ['texts' => [], 'colors' => [], 'appearance' => [], 'form' => []];

    foreach ($d['texts'] as $k => $def) $out['texts'][$k] = sane_text((string)($t[$k] ?? $def), 600);
    foreach ($d['colors'] as $k => $def) $out['colors'][$k] = sane_hex((string)($c[$k] ?? $def), $def);

    $out['appearance']['bg_mode']    = sane_enum((string)($a['bg_mode'] ?? ''), ['gradient','solid','image'], 'gradient');
    $out['appearance']['bg_image']   = sane_image_ref((string)($a['bg_image'] ?? ''));
    $out['appearance']['logo_image'] = sane_image_ref((string)($a['logo_image'] ?? ''));
    $out['appearance']['favicon']    = sane_image_ref((string)($a['favicon'] ?? ''));
    $out['appearance']['card_opacity']= sane_int((string)($a['card_opacity'] ?? ''), 20, 100, 62);
    $out['appearance']['radius']     = sane_int((string)($a['radius'] ?? ''), 0, 36, 16);
    $out['appearance']['width']      = sane_int((string)($a['width'] ?? ''), 320, 900, 440);
    $out['appearance']['align']      = sane_enum((string)($a['align'] ?? ''), ['center','left'], 'center');
    $out['appearance']['logo_size']  = sane_int((string)($a['logo_size'] ?? ''), 28, 96, 46);
    $out['appearance']['font']       = sane_enum((string)($a['font'] ?? ''), ['system','serif','mono','rounded'], 'system');
    $out['appearance']['btn_style']  = sane_enum((string)($a['btn_style'] ?? ''), ['solid','outline'], 'solid');

    $out['form']['ask_name']   = !empty($f['ask_name']);
    $out['form']['name_label'] = sane_text((string)($f['name_label'] ?? $d['form']['name_label']), 48) ?: $d['form']['name_label'];
    $out['form']['name_help']  = sane_text((string)($f['name_help'] ?? $d['form']['name_help']), 120);

    return $out;
}

/** Valida y guarda el tema a partir de datos de formulario ($in = arrays por seccion). */
function save_theme(array $in): bool {
    return store_write('theme.json', build_theme($in));
}

function reset_theme(): bool {
    $p = DATA_DIR . '/theme.json';
    if (is_file($p)) @unlink($p);
    return true;
}
