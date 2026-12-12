<?php
// Layout compartido del panel admin: cabecera, navegacion y pie.
function admin_head(string $title, string $current = ''): void {
    $b = ADMIN_BASE;
    $nav = [$b . '/' => 'Inicio', $b . '/redirecciones.php' => 'Portal', $b . '/apariencia.php' => 'Apariencia'];
    $name = htmlspecialchars(PORTAL_NAME);
    $t = htmlspecialchars($title);
    echo <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title>Admin · $t · $name</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<a href="#main" class="skip">Saltar al contenido</a>
<main id="main" class="card wide" role="main">
  <div class="brand between">
    <div class="brand"><div class="logo" aria-hidden="true">🛠️</div>
      <div><h1>$t</h1><p class="sub">$name · panel de administración</p></div></div>
    <nav class="nav" aria-label="Secciones del panel">

HTML;
    foreach ($nav as $href => $label) {
        $cur = ($href === $current) ? ' aria-current="page"' : '';
        printf('      <a href="%s"%s>%s</a>' . "\n", htmlspecialchars($href), $cur, htmlspecialchars($label));
    }
    printf('      <a href="%s/logout.php">Salir</a>' . "\n", htmlspecialchars(ADMIN_BASE));
    echo "    </nav>\n  </div>\n\n";
}

function admin_foot(): void {
    echo "</main>\n</body>\n</html>\n";
}
