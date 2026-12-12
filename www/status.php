<?php
require __DIR__ . '/lib/net.php';
require __DIR__ . '/lib/theme.php';
$ip = client_ip();
$rem = valid_portal_ip($ip) ? remaining_for($ip) : 0;
if ($rem <= 0) { header('Location: /index.php'); exit; }
$th = theme();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title>Sesión activa · <?= htmlspecialchars(PORTAL_NAME) ?></title>
<link rel="stylesheet" href="/style.css">
<?= theme_style($th) ?>
</head>
<body>
<main class="card center" role="main">
  <div class="logo" style="margin:0 auto 10px;font-size:1.8rem" aria-hidden="true">✓</div>
  <h1>Conectado</h1>
  <p class="sub">Ya tienes acceso a Internet en <b><?= htmlspecialchars(SSID_NAME) ?></b></p>
  <div class="big" id="t" style="font-size:2.6rem;margin:14px 0 2px" role="timer" aria-live="polite"><?= fmt_mmss($rem) ?></div>
  <p class="sub">tiempo restante de sesión</p>
  <p><span class="pill info mono"><?= htmlspecialchars($ip) ?></span></p>
  <p class="sub mt" id="msg">Puedes cerrar esta página y navegar.</p>
</main>
<script>
let rem = <?= (int)$rem ?>;
const t = document.getElementById('t'), msg = document.getElementById('msg');
function tick(){
  if (rem <= 0){ t.textContent='00:00';
    msg.textContent='Sesión finalizada. Recarga para volver a solicitar acceso.'; return; }
  rem--;
  t.textContent = String(Math.floor(rem/60)).padStart(2,'0')+':'+String(rem%60).padStart(2,'0');
  setTimeout(tick, 1000);
}
setTimeout(tick, 1000);
</script>
</body>
</html>
