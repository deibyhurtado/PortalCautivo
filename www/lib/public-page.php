<?php
// Renderizador unico de la pagina publica (lo usan index.php y la vista previa).
require_once __DIR__ . '/theme.php';

/**
 * @param array $th   tema efectivo
 * @param array $ctx  mode, ip, mins, mbps, dest, csrf(html), flash, preview(bool)
 */
function render_public_portal(array $th, array $ctx): void {
    $mode    = $ctx['mode'] ?? 'autorizacion';
    $preview = !empty($ctx['preview']);
    $logo    = t_img($th, 'logo_image');
    $favi    = t_img($th, 'favicon');
    $name    = htmlspecialchars(PORTAL_NAME);
    $net     = htmlspecialchars(SSID_NAME);
    $askName = !empty($th['form']['ask_name']);

    $logoHtml = $logo !== ''
        ? '<img src="' . htmlspecialchars($logo, ENT_QUOTES) . '" alt="Logotipo" style="width:100%;height:100%;object-fit:contain;border-radius:inherit">'
        : '📶';

    header('Content-Type: text/html; charset=utf-8');
    echo "<!doctype html>\n<html lang=\"es\">\n<head>\n<meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "<meta name=\"color-scheme\" content=\"dark\">\n";
    echo "<title>" . ($mode==='redireccion' ? $name : "Acceso Wi-Fi · $name") . "</title>\n";
    echo "<link rel=\"stylesheet\" href=\"/style.css\">\n";
    if ($favi !== '') echo '<link rel="icon" href="' . htmlspecialchars($favi, ENT_QUOTES) . "\">\n";
    echo theme_style($th) . "\n";
    if ($mode === 'redireccion' && !$preview && ($ctx['dest'] ?? '') !== '')
        echo '<meta http-equiv="refresh" content="2;url=' . htmlspecialchars($ctx['dest'], ENT_QUOTES) . "\">\n";
    echo "</head>\n<body>\n<main class=\"card\" role=\"main\">\n";

    // Marca
    echo '<div class="brand"' . ($mode==='redireccion' ? ' style="justify-content:center"' : '') . '>';
    echo '<div class="logo" aria-hidden="true">' . $logoHtml . '</div>';
    echo '<div' . ($mode==='redireccion' ? ' style="text-align:left"' : '') . '>';
    echo "<h1>" . t_text($th,'welcome_title') . "</h1>";
    $subtitle = t_text($th,'subtitle');
    echo '<p class="sub">Red <b>' . $net . '</b>' . ($subtitle!=='' ? ' · ' . $subtitle : '') . '</p>';
    echo "</div></div>\n";

    if ($mode === 'redireccion') {
        $dest = $ctx['dest'] ?? '';
        if ($dest !== '') {
            echo '<p class="sub mt">' . t_text($th,'description') . '</p>';
            echo '<p class="sub" role="status"><span class="spinner" aria-hidden="true"></span> Redirigiendo…</p>';
            if ($preview) {
                echo '<p class="mt"><span class="btn block">Continuar</span></p>';
            } else {
                echo '<p class="mt"><a class="btn block" href="' . htmlspecialchars($dest, ENT_QUOTES) . '">Continuar</a></p>';
                echo '<script>setTimeout(function(){location.href=' . json_encode($dest) . ';},1500);</script>';
            }
        } else {
            echo '<div class="alert err mt" role="alert">No hay un destino configurado. Contacta con el administrador.</div>';
        }
        echo public_footer($th);
        echo "</main>\n</body>\n</html>\n";
        return;
    }

    // ===== MODO A =====
    $flash = $ctx['flash'] ?? '';
    if ($flash === 'ok')            echo '<div class="alert ok" role="status">' . t_text($th,'success_msg') . '</div>';
    elseif ($flash === 'terminos')  echo '<div class="alert err" role="alert">Debes aceptar las condiciones para continuar.</div>';
    elseif ($flash === 'csrf')      echo '<div class="alert err" role="alert">Sesión caducada. Recarga la página e inténtalo otra vez.</div>';
    elseif ($flash === 'ip')        echo '<div class="alert err" role="alert">No se pudo identificar tu dispositivo. Reconéctate a la red.</div>';
    elseif ($flash === 'fail')      echo '<div class="alert err" role="alert">' . t_text($th,'error_msg') . '</div>';

    $desc = t_text($th,'description');
    if ($desc !== '') echo '<p class="sub mt">' . $desc . '</p>';

    echo '<div class="bento" style="margin-top:14px">';
    echo '<div class="tile" style="grid-column:span 4"><h3>Tiempo</h3><div class="big sm">' . (int)($ctx['mins'] ?? 0) . ' min</div></div>';
    echo '<div class="tile" style="grid-column:span 4"><h3>Velocidad</h3><div class="big sm">' . htmlspecialchars($ctx['mbps'] ?? '') . '</div></div>';
    echo '<div class="tile" style="grid-column:span 4"><h3>Tu equipo</h3><div class="big sm mono">' . htmlspecialchars($ctx['ip'] ?? '—') . '</div></div>';
    echo "</div>\n";

    echo '<form method="post" action="/authorize.php" class="mt" id="f"' . ($preview ? ' onsubmit="return false"' : '') . '>';
    echo $ctx['csrf'] ?? '';
    if ($askName) {
        echo '<div class="field"><label for="visitante">' . htmlspecialchars($th['form']['name_label']) . '</label>';
        echo '<input id="visitante" type="text" name="visitante" maxlength="48" ' . ($preview?'':'required') . '>';
        $nh = htmlspecialchars($th['form']['name_help']);
        if ($nh !== '') echo '<small class="muted">' . $nh . '</small>';
        echo '</div>';
    }
    echo '<div class="terms-box" tabindex="0" aria-label="Condiciones de uso"><strong>Condiciones de uso.</strong> ' . t_text($th,'terms_text') . '</div>';
    echo '<label class="terms"><input type="checkbox" name="acepto" value="1" id="acepto" onchange="document.getElementById(\'go\').disabled=!this.checked"><span>' . t_text($th,'terms_label') . '</span></label>';
    echo '<button type="' . ($preview?'button':'submit') . '" id="go" class="btn block" disabled>' . t_text($th,'btn_text') . '</button>';
    echo "</form>\n";
    echo public_footer($th);
    echo "</main>\n";
    if (!$preview) echo '<script>document.getElementById("f")?.addEventListener("submit",function(){var b=document.getElementById("go");if(b){b.disabled=true;b.innerHTML=\'<span class="spinner" aria-hidden="true"></span> Conectando…\';}});</script>' . "\n";
    echo "</body>\n</html>\n";
}

function public_footer(array $th): string {
    $f = t_text($th, 'footer');
    return $f !== '' ? '<p class="sub center" style="margin-top:18px;opacity:.8">' . $f . '</p>' : '';
}
