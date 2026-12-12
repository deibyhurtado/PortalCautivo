<?php
require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/store.php';
require __DIR__ . '/../lib/media.php';
require __DIR__ . '/../lib/csrf.php';
require __DIR__ . '/_layout.php';
boot_session();
if (empty($_SESSION['admin'])) { header('Location: ' . ADMIN_BASE . '/login.php'); exit; }

$msg = ''; $cls = 'ok';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { $msg = 'Acción no válida (CSRF).'; $cls = 'err'; }
    elseif (($_POST['accion'] ?? '') === 'reset') {
        reset_theme(); $msg = 'Apariencia restaurada a los valores predeterminados.'; error_log('[portal-admin] tema restaurado');
    } else {
        $in = [
            'texts'      => $_POST['texts'] ?? [],
            'colors'     => $_POST['colors'] ?? [],
            'appearance' => $_POST['appearance'] ?? [],
            'form'       => $_POST['form'] ?? [],
        ];
        // Imagenes: subida nueva > quitar > conservar actual (hidden).
        foreach (['logo_image' => 'logo', 'bg_image' => 'bg', 'favicon' => 'favicon'] as $key => $fld) {
            if (!empty($_FILES[$fld]['name'])) {
                [$ok, $ref] = media_save_upload($_FILES[$fld], $fld);
                if ($ok) { $in['appearance'][$key] = $ref; }
                else { $msg = "Imagen ($fld): $ref"; $cls = 'err'; }
            } elseif (!empty($_POST['clear'][$key])) {
                $in['appearance'][$key] = '';
            } else {
                $in['appearance'][$key] = $_POST['appearance'][$key] ?? '';
            }
        }
        if ($cls !== 'err') {
            save_theme($in);
            $msg = 'Apariencia guardada.'; error_log('[portal-admin] tema actualizado');
        }
    }
}

$th = theme();
$C = $th['colors']; $A = $th['appearance']; $T = $th['texts']; $F = $th['form'];
$col = fn($k, $label) => '<div class="field"><label for="c_' . $k . '">' . $label . '</label><input id="c_' . $k . '" type="color" name="colors[' . $k . ']" value="' . htmlspecialchars($C[$k]) . '" style="height:40px;padding:4px"></div>';
$rng = fn($k, $label, $min, $max, $v, $suf = '') => '<div class="field"><label>' . $label . ': <output id="o_' . $k . '">' . $v . $suf . '</output></label><input type="range" name="appearance[' . $k . ']" min="' . $min . '" max="' . $max . '" value="' . $v . '" oninput="document.getElementById(\'o_' . $k . '\').textContent=this.value+\'' . $suf . '\'"></div>';
admin_head('Apariencia', ADMIN_BASE . '/apariencia.php');
?>
  <?php if ($msg): ?><div class="alert <?= $cls ?>" role="status"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <p class="sub">Personaliza el portal público sin tocar código. Los cambios no afectan a la seguridad ni a las reglas de red. <span class="badge info">vista previa a la derecha</span></p>

  <div class="bento" style="align-items:start">
    <!-- ===== Editor ===== -->
    <form id="ed" class="tile col6" method="post" enctype="multipart/form-data" action="<?= htmlspecialchars(ADMIN_BASE) ?>/apariencia.php">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="save">

      <h2>Identidad e imágenes</h2>
      <?php
      foreach (['logo_image' => 'Logotipo', 'bg_image' => 'Imagen de fondo', 'favicon' => 'Favicon'] as $k => $lbl):
        $cur = $A[$k]; ?>
        <fieldset><legend><?= $lbl ?></legend>
          <?php if ($cur): ?><p class="sub mono"><?= htmlspecialchars($cur) ?>
            <label class="terms" style="display:inline-flex"><input type="checkbox" name="clear[<?= $k ?>]" value="1"> <span>quitar</span></label></p><?php endif; ?>
          <input type="hidden" name="appearance[<?= $k ?>]" value="<?= htmlspecialchars($cur) ?>">
          <input type="file" name="<?= $k==='logo_image'?'logo':($k==='bg_image'?'bg':'favicon') ?>" accept="image/*">
        </fieldset>
      <?php endforeach; ?>

      <h2>Textos</h2>
      <div class="field"><label>Título de bienvenida</label><input type="text" name="texts[welcome_title]" maxlength="80" value="<?= htmlspecialchars($T['welcome_title']) ?>"></div>
      <div class="field"><label>Subtítulo</label><input type="text" name="texts[subtitle]" maxlength="80" value="<?= htmlspecialchars($T['subtitle']) ?>"></div>
      <div class="field"><label>Descripción</label><input type="text" name="texts[description]" maxlength="160" value="<?= htmlspecialchars($T['description']) ?>"></div>
      <div class="field"><label>Texto del botón</label><input type="text" name="texts[btn_text]" maxlength="40" value="<?= htmlspecialchars($T['btn_text']) ?>"></div>
      <div class="field"><label>Etiqueta de aceptación</label><input type="text" name="texts[terms_label]" maxlength="120" value="<?= htmlspecialchars($T['terms_label']) ?>"></div>
      <div class="field"><label>Texto de condiciones</label><textarea name="texts[terms_text]" rows="3"><?= htmlspecialchars($T['terms_text']) ?></textarea></div>
      <div class="field"><label>Mensaje de éxito</label><input type="text" name="texts[success_msg]" maxlength="120" value="<?= htmlspecialchars($T['success_msg']) ?>"></div>
      <div class="field"><label>Mensaje de error</label><input type="text" name="texts[error_msg]" maxlength="120" value="<?= htmlspecialchars($T['error_msg']) ?>"></div>
      <div class="field"><label>Pie de página</label><input type="text" name="texts[footer]" maxlength="160" value="<?= htmlspecialchars($T['footer']) ?>"></div>

      <h2>Colores</h2>
      <div class="bento" style="gap:8px">
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('bg','Fondo') ?></div>
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('surface','Tarjetas') ?></div>
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('text','Texto') ?></div>
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('primary','Primario/Botón') ?></div>
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('secondary','Secundario') ?></div>
        <div class="tile" style="grid-column:span 6;min-height:0;padding:10px"><?= $col('border','Bordes') ?></div>
        <div class="tile" style="grid-column:span 4;min-height:0;padding:10px"><?= $col('success','Éxito') ?></div>
        <div class="tile" style="grid-column:span 4;min-height:0;padding:10px"><?= $col('warning','Aviso') ?></div>
        <div class="tile" style="grid-column:span 4;min-height:0;padding:10px"><?= $col('error','Error') ?></div>
      </div>

      <h2>Apariencia</h2>
      <div class="field"><label>Fondo</label>
        <select name="appearance[bg_mode]">
          <option value="gradient" <?= $A['bg_mode']==='gradient'?'selected':'' ?>>Degradado</option>
          <option value="solid" <?= $A['bg_mode']==='solid'?'selected':'' ?>>Color sólido</option>
          <option value="image" <?= $A['bg_mode']==='image'?'selected':'' ?>>Imagen</option>
        </select></div>
      <?= $rng('card_opacity','Transparencia tarjeta',20,100,$A['card_opacity'],'%') ?>
      <?= $rng('radius','Bordes redondeados',0,36,$A['radius'],'px') ?>
      <?= $rng('width','Ancho del contenido',320,900,$A['width'],'px') ?>
      <?= $rng('logo_size','Tamaño del logotipo',28,96,$A['logo_size'],'px') ?>
      <div class="field"><label>Alineación</label><select name="appearance[align]"><option value="center" <?= $A['align']==='center'?'selected':'' ?>>Centrado</option><option value="left" <?= $A['align']==='left'?'selected':'' ?>>Izquierda</option></select></div>
      <div class="field"><label>Tipografía</label><select name="appearance[font]">
        <option value="system" <?= $A['font']==='system'?'selected':'' ?>>Sistema</option>
        <option value="serif" <?= $A['font']==='serif'?'selected':'' ?>>Serif</option>
        <option value="mono" <?= $A['font']==='mono'?'selected':'' ?>>Monoespaciada</option>
        <option value="rounded" <?= $A['font']==='rounded'?'selected':'' ?>>Redondeada</option></select></div>
      <div class="field"><label>Estilo de botón</label><select name="appearance[btn_style]"><option value="solid" <?= $A['btn_style']==='solid'?'selected':'' ?>>Sólido</option><option value="outline" <?= $A['btn_style']==='outline'?'selected':'' ?>>Contorno</option></select></div>

      <h2>Formulario del visitante</h2>
      <label class="terms"><input type="checkbox" name="form[ask_name]" value="1" <?= !empty($F['ask_name'])?'checked':'' ?>> <span>Pedir nombre/identificador del visitante</span></label>
      <div class="field"><label>Etiqueta del campo</label><input type="text" name="form[name_label]" maxlength="48" value="<?= htmlspecialchars($F['name_label']) ?>"></div>
      <div class="field"><label>Ayuda del campo</label><input type="text" name="form[name_help]" maxlength="120" value="<?= htmlspecialchars($F['name_help']) ?>"></div>

      <div class="row-actions" style="justify-content:flex-start;margin-top:14px">
        <button type="submit" class="btn">Guardar cambios</button>
        <a class="btn ghost" href="<?= htmlspecialchars(ADMIN_BASE) ?>/apariencia.php">Cancelar</a>
      </div>
    </form>

    <!-- ===== Vista previa ===== -->
    <div class="tile col6" style="position:sticky;top:14px">
      <div class="brand between"><h3>Vista previa</h3>
        <div class="nav"><button type="button" class="btn ghost sm" onclick="pvSize(390)">Móvil</button>
          <button type="button" class="btn ghost sm" onclick="pvSize('100%')">Escritorio</button></div></div>
      <div style="overflow:auto;border:1px solid var(--border);border-radius:12px;margin-top:8px;background:#000">
        <iframe id="pv" title="Vista previa del portal" style="width:100%;height:560px;border:0;display:block"></iframe>
      </div>
      <p class="sub">La vista previa no autoriza ni cambia sesiones. Las imágenes recién elegidas se ven tras guardar.</p>
      <form method="post" action="<?= htmlspecialchars(ADMIN_BASE) ?>/apariencia.php" onsubmit="return confirm('¿Restaurar la apariencia a los valores predeterminados?')">
        <?= csrf_field() ?><input type="hidden" name="accion" value="reset">
        <button type="submit" class="btn danger sm">Restaurar valores predeterminados</button>
      </form>
    </div>
  </div>

<script>
var PV_URL = <?= json_encode(ADMIN_BASE . '/preview.php') ?>;
var ed = document.getElementById('ed'), pv = document.getElementById('pv'), tmr;
function pvSize(w){ pv.parentElement.style.maxWidth = (w==='100%'?'100%':w+'px'); }
function refresh(){
  var fd = new FormData(ed);
  fd.delete('logo'); fd.delete('bg'); fd.delete('favicon'); // no enviar archivos al preview
  fetch(PV_URL, {method:'POST', body:fd, credentials:'same-origin'})
    .then(function(r){return r.text();}).then(function(html){ pv.srcdoc = html; })
    .catch(function(){});
}
ed.addEventListener('input', function(){ clearTimeout(tmr); tmr = setTimeout(refresh, 250); });
ed.addEventListener('change', refresh);
refresh();
</script>
<?php admin_foot();
