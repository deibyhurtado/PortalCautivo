<?php
// Render del tema del portal publico: variables CSS + getters de texto/imagen.
require_once __DIR__ . '/store.php';

if (!function_exists('hex2rgba')) {
function hex2rgba(string $hex, float $a): string {
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) return "rgba(148,163,184,$a)";
    return sprintf('rgba(%d,%d,%d,%s)', hexdec(substr($hex,0,2)), hexdec(substr($hex,2,2)), hexdec(substr($hex,4,2)), rtrim(rtrim(number_format($a,3,'.',''),'0'),'.'));
}
}

/** Texto del tema, ya escapado para HTML. */
function t_text(array $th, string $key, int $flags = ENT_QUOTES): string {
    return htmlspecialchars((string)($th['texts'][$key] ?? ''), $flags);
}
function t_img(array $th, string $key): string {
    return (string)($th['appearance'][$key] ?? '');
}

/** Bloque <style> con las variables y ajustes del tema. */
function theme_style(array $th): string {
    $c = $th['colors']; $a = $th['appearance'];
    $op = max(0, min(100, (int)$a['card_opacity'])) / 100;
    $glass = hex2rgba($c['surface'], $op);
    $brd   = hex2rgba($c['border'], 0.18);
    $ring  = hex2rgba($c['primary'], 0.55);
    $fonts = [
        'system' => 'system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif',
        'serif'  => 'Georgia,"Times New Roman",serif',
        'mono'   => 'ui-monospace,SFMono-Regular,Menlo,Consolas,monospace',
        'rounded'=> '"Trebuchet MS","Segoe UI",system-ui,sans-serif',
    ];
    $font = $fonts[$a['font']] ?? $fonts['system'];
    $radius = (int)$a['radius']; $width = (int)$a['width']; $logo = (int)$a['logo_size'];

    // Fondo segun modo
    if ($a['bg_mode'] === 'image' && t_img($th,'bg_image') !== '') {
        $bgimg = "url('" . str_replace("'", "%27", t_img($th,'bg_image')) . "')";
        $bg = "linear-gradient(rgba(11,17,32,.72),rgba(11,17,32,.82)), $bgimg center/cover fixed no-repeat, {$c['bg']}";
    } elseif ($a['bg_mode'] === 'solid') {
        $bg = $c['bg'];
    } else {
        $bg = "radial-gradient(1100px 600px at 12% -8%, " . hex2rgba($c['secondary'],.16) . ", transparent 60%),"
            . "radial-gradient(900px 520px at 108% 8%, " . hex2rgba($c['primary'],.12) . ", transparent 55%), {$c['bg']}";
    }

    $out = ":root{--bg:{$c['bg']};--surface:{$c['surface']};--text:{$c['text']};"
         . "--primary:{$c['primary']};--success:{$c['success']};--secondary:{$c['secondary']};"
         . "--warning:{$c['warning']};--error:{$c['error']};--muted:" . hex2rgba($c['text'],.62) . ";"
         . "--border:$brd;--glass:$glass;--glass-brd:$brd;--ring:$ring;--radius:{$radius}px}";
    $out .= "body{font-family:$font;background:$bg}";
    $out .= ".card{max-width:{$width}px}";
    $out .= ".logo{width:{$logo}px;height:{$logo}px;font-size:" . round($logo*0.55) . "px}";
    if (($a['align'] ?? 'center') === 'left') $out .= ".card{text-align:left}";
    if (($a['btn_style'] ?? 'solid') === 'outline') {
        $out .= ".btn{background:transparent;color:var(--primary);border-color:var(--primary)}"
              . ".btn:hover{background:" . hex2rgba($c['primary'],.12) . ";filter:none}";
    }
    return "<style>$out</style>";
}

/** Nombre visible de la red (del tema si se definió, si no el SSID de config). */
function net_display_name(array $th): string {
    return SSID_NAME;
}
