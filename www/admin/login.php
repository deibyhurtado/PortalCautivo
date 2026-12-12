<?php
require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/csrf.php';
boot_session();

// Si ya esta logueado, al panel.
if (!empty($_SESSION['admin'])) { header('Location: ' . ADMIN_BASE . '/'); exit; }

$err = '';
$_SESSION['try'] = $_SESSION['try'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err = 'Sesión caducada, inténtalo de nuevo.';
    } elseif (ADMIN_PASS_HASH === '') {
        $err = 'Login deshabilitado: configura ADMIN_PASS_HASH en config.local.php.';
    } elseif ($_SESSION['try'] >= 5 && (time() - ($_SESSION['try_at'] ?? 0)) < 30) {
        $err = 'Demasiados intentos. Espera unos segundos e inténtalo de nuevo.';
    } else {
        $u = (string)($_POST['user'] ?? '');
        $p = (string)($_POST['pass'] ?? '');
        if (hash_equals(ADMIN_USER, $u) && password_verify($p, ADMIN_PASS_HASH)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            unset($_SESSION['try'], $_SESSION['try_at']);
            header('Location: ' . ADMIN_BASE . '/');
            exit;
        }
        $_SESSION['try']++; $_SESSION['try_at'] = time();
        error_log('[portal-admin] login fallido (intento ' . $_SESSION['try'] . ')');
        usleep(min(400000 * $_SESSION['try'], 2000000)); // retardo escalado anti fuerza bruta
        $err = 'Credenciales incorrectas.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title>Admin · <?= htmlspecialchars(PORTAL_NAME) ?></title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main class="card narrow" role="main">
  <div class="brand">
    <div class="logo" aria-hidden="true">🛠️</div>
    <div><h1>Panel admin</h1><p class="sub"><?= htmlspecialchars(PORTAL_NAME) ?></p></div>
  </div>
  <?php if ($err): ?><div class="alert err" role="alert"><?= htmlspecialchars($err) ?></div><?php endif; ?>
  <form method="post" class="mt">
    <?= csrf_field() ?>
    <div class="field">
      <label for="user">Usuario</label>
      <input id="user" type="text" name="user" autofocus autocomplete="username" required>
    </div>
    <div class="field">
      <label for="pass">Contraseña</label>
      <input id="pass" type="password" name="pass" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn block">Entrar</button>
  </form>
</main>
</body>
</html>
