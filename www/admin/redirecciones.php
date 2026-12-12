<?php
require __DIR__ . '/../lib/net.php';
require __DIR__ . '/../lib/csrf.php';
require __DIR__ . '/_layout.php';
boot_session();
if (empty($_SESSION['admin'])) { header('Location: ' . ADMIN_BASE . '/login.php'); exit; }

$msg = ''; $cls = 'ok';
function log_admin(string $what): void { error_log('[portal-admin] ' . $what); }
function flash(&$m, &$c, bool $ok, string $okMsg, string $errMsg): void { $m = $ok ? $okMsg : $errMsg; $c = $ok ? 'ok' : 'err'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { $msg = 'Acción no válida (CSRF).'; $cls = 'err'; }
    else {
        $a = $_POST['accion'] ?? '';
        switch ($a) {
            case 'modo':
                $m = $_POST['modo'] ?? '';
                flash($msg, $cls, set_mode($m), "Modo cambiado a: $m (reinicia para aplicar la red)", 'Modo no válido.');
                if ($cls === 'ok') log_admin("modo => $m");
                break;
            case 'add':
                [$ok, $why] = destination_add($_POST['nombre'] ?? '', $_POST['url'] ?? '');
                flash($msg, $cls, $ok, 'Destino agregado.', "No se agregó: $why");
                if ($ok) log_admin('add destino: ' . ($_POST['nombre'] ?? ''));
                break;
            case 'edit':
                [$ok, $why] = destination_update($_POST['id'] ?? '', $_POST['nombre'] ?? '', $_POST['url'] ?? '');
                flash($msg, $cls, $ok, 'Destino actualizado.', "No se actualizó: $why");
                if ($ok) log_admin('edit destino: ' . ($_POST['id'] ?? ''));
                break;
            case 'enable': case 'disable':
                $en = $a === 'enable';
                flash($msg, $cls, destination_set_enabled($_POST['id'] ?? '', $en), $en ? 'Destino activado.' : 'Destino desactivado.', 'No se pudo cambiar el estado.');
                if ($cls === 'ok') log_admin(($en?'enable':'disable') . ' destino: ' . ($_POST['id'] ?? ''));
                break;
            case 'default':
                flash($msg, $cls, set_active_destination($_POST['id'] ?? ''), 'Destino predeterminado actualizado.', 'No se pudo fijar (¿está habilitado?).');
                if ($cls === 'ok') log_admin('default => ' . ($_POST['id'] ?? ''));
                break;
            case 'delete':
                flash($msg, $cls, destination_delete($_POST['id'] ?? ''), 'Destino eliminado.', 'No se pudo eliminar.');
                if ($cls === 'ok') log_admin('delete destino: ' . ($_POST['id'] ?? ''));
                break;
            case 'hosts':
                $arr = preg_split('/[\s,]+/', (string)($_POST['hosts'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                flash($msg, $cls, set_allowed_hosts($arr), 'Dominios permitidos guardados (reinicia para aplicar).', 'No se pudieron guardar.');
                if ($cls === 'ok') log_admin('hosts actualizados');
                break;
        }
    }
}

$mode   = current_mode();
$dests  = destinations_all();
$activo = active_destination_id();
$hosts  = allowed_hosts();
$edit   = (($_GET['edit'] ?? '') !== '') ? destination_get($_GET['edit']) : null;
$siteIdx = is_file(__DIR__ . '/../' . trim(SITE_DIR, '/') . '/index.html');

admin_head('Redirecciones', ADMIN_BASE . '/redirecciones.php');
?>
  <?php if ($msg): ?><div class="alert <?= $cls ?>" role="status"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <!-- ===== Configuración / Modo ===== -->
  <section class="bento" aria-label="Configuración">
    <div class="tile col6">
      <h3>Modo de funcionamiento</h3>
      <form method="post" class="mt">
        <?= csrf_field() ?><input type="hidden" name="accion" value="modo">
        <label class="terms"><input type="radio" name="modo" value="autorizacion" <?= $mode==='autorizacion'?'checked':'' ?>> <span><b>A</b> · Portal con autorización (sesiones)</span></label>
        <label class="terms"><input type="radio" name="modo" value="redireccion" <?= $mode==='redireccion'?'checked':'' ?>> <span><b>B</b> · Solo redirección</span></label>
        <button type="submit" class="btn sm" onclick="return confirm('Cambiar el modo. El cambio de red se aplica al reiniciar el portal.')">Guardar modo</button>
      </form>
    </div>
    <div class="tile col6">
      <h3>Identidad / sesiones / límites</h3>
      <dl class="spec">
        <dt>Nombre</dt><dd><?= htmlspecialchars(PORTAL_NAME) ?></dd>
        <dt>Sesión</dt><dd><?= intdiv(SESSION_SECS,60) ?> min</dd>
        <dt>Velocidad</dt><dd><?= RATE_KBIT>0 ? round(RATE_KBIT/1024,1).' Mbit/s' : 'sin límite' ?></dd>
      </dl>
      <p class="sub">Se cambian con <code>sudo ./setup/configure.sh</code>.</p>
    </div>
  </section>

  <!-- ===== Página pública ===== -->
  <h2 class="mt">Página pública</h2>
  <section class="bento" aria-label="Página pública">
    <div class="tile col6"><h3>Directorio activo</h3><div class="big sm mono">www/<?= htmlspecialchars(trim(SITE_DIR,'/')) ?>/</div></div>
    <div class="tile col6"><h3>index.html</h3>
      <div class="big sm"><?= $siteIdx ? '<span class="pill ok">presente</span>' : '<span class="pill warn">no encontrado</span>' ?></div>
      <p class="sub">Coloca tu sitio (HTML/CSS/JS/imágenes, rutas relativas). El destino <code>sitio</code> lo sirve.</p>
    </div>
  </section>

  <!-- ===== Destinos web ===== -->
  <h2 class="mt">Destinos web</h2>
  <section aria-label="Destinos web">
  <?php if (!$dests): ?>
    <div class="empty"><div class="logo" aria-hidden="true">🔗</div><p>No hay destinos. Agrega uno abajo.</p></div>
  <?php else: ?>
    <table>
      <thead><tr><th scope="col">Nombre</th><th scope="col">URL</th><th scope="col">Estado</th><th scope="col">Activo</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($dests as $d): $en = !empty($d['enabled']); $is = ($d['id'] === $activo); ?>
        <tr>
          <td><?= htmlspecialchars($d['name']) ?></td>
          <td class="mono"><?= htmlspecialchars($d['url']) ?></td>
          <td><span class="pill <?= $en?'ok':'' ?>"><?= $en?'Activa':'Inactiva' ?></span></td>
          <td><?= $is ? '<span class="pill ok">★ predeterminado</span>' : '' ?></td>
          <td class="r">
            <form method="post" class="inline row-actions"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= htmlspecialchars($d['id']) ?>">
              <?php if ($en): ?>
                <button class="btn ghost sm" name="accion" value="disable">Desactivar</button>
                <button class="btn secondary sm" name="accion" value="default" <?= $is?'disabled':'' ?>>Predeterminar</button>
              <?php else: ?>
                <button class="btn ghost sm" name="accion" value="enable">Activar</button>
              <?php endif; ?>
              <a class="btn ghost sm" href="?edit=<?= urlencode($d['id']) ?>">Editar</a>
              <button class="btn danger sm" name="accion" value="delete" onclick="return confirm('¿Eliminar el destino «<?= htmlspecialchars($d['name']) ?>»?')">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  </section>

  <!-- ===== Alta / edición ===== -->
  <h2 class="mt"><?= $edit ? 'Editar destino' : 'Agregar destino' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="accion" value="<?= $edit?'edit':'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= htmlspecialchars($edit['id']) ?>"><?php endif; ?>
    <div class="field"><label for="nombre">Nombre</label>
      <input id="nombre" type="text" name="nombre" maxlength="64" required value="<?= $edit?htmlspecialchars($edit['name']):'' ?>"></div>
    <div class="field"><label for="url">URL (http/https)</label>
      <input id="url" type="url" name="url" placeholder="https://ejemplo.com" required value="<?= $edit?htmlspecialchars($edit['url']):'' ?>"></div>
    <button type="submit" class="btn"><?= $edit?'Guardar cambios':'Agregar destino' ?></button>
    <?php if ($edit): ?><a class="btn ghost" href="<?= htmlspecialchars(ADMIN_BASE) ?>/redirecciones.php">Cancelar</a><?php endif; ?>
    <p class="sub">Solo <code>http://</code> o <code>https://</code>. Sin credenciales ni <code>javascript:</code>, <code>data:</code>, <code>file:</code>. No es una redirección abierta.</p>
  </form>

  <!-- ===== Dominios permitidos (modo B) ===== -->
  <h2 class="mt">Dominios permitidos en la red <span class="sub">· modo B (jardín vallado)</span></h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="accion" value="hosts">
    <label for="hosts" class="sub">Dominios que la red deja alcanzar en modo solo-redirección (el del destino activo se incluye solo). Uno por línea. Se aplica al reiniciar.</label>
    <textarea id="hosts" name="hosts" rows="4" placeholder="ejemplo.com&#10;cdn.ejemplo.com"><?= htmlspecialchars(implode("\n", $hosts)) ?></textarea>
    <button type="submit" class="btn sm">Guardar dominios</button>
  </form>
<?php admin_foot();
