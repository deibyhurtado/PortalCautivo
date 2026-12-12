<?php
require __DIR__ . '/../lib/net.php';
require __DIR__ . '/../lib/csrf.php';
require __DIR__ . '/_layout.php';
boot_session();
if (empty($_SESSION['admin'])) { header('Location: ' . ADMIN_BASE . '/login.php'); exit; }

$msg = ''; $cls = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'revocar') {
    if (!csrf_valid()) { $msg = 'Acción no válida (CSRF).'; $cls = 'err'; }
    else {
        $ip = $_POST['ip'] ?? '';
        if (valid_portal_ip($ip)) {
            $r = revoke($ip);
            if ($r['code'] === 0) { $msg = "Sesión revocada: $ip"; $cls = 'ok'; error_log("[portal-admin] revocar $ip"); }
            else { $msg = 'Error: ' . $r['out']; $cls = 'err'; }
        } else { $msg = 'IP no válida.'; $cls = 'err'; }
    }
}

$E       = portal_env();
$list    = sessions();
$st      = status_report();
$mode    = current_mode();
$mbps    = RATE_KBIT > 0 ? round(RATE_KBIT / 1024, 1) . ' Mbit/s' : 'sin límite';
$dot     = fn($b) => $b === null ? '<span class="dot" title="desconocido"></span>'
                   : ($b ? '<span class="dot ok"></span>' : '<span class="dot err"></span>');
$dotcls  = fn($b) => 'dot' . ($b === null ? '' : ($b ? ' ok' : ' err'));
$apOn    = ($st['ap_state'] ?? '') === 'ENABLED' || !empty($st['hostapd']);

admin_head('Resumen', ADMIN_BASE . '/');
?>
  <?php if ($msg): ?><div class="alert <?= $cls ?>" role="status"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if (empty($st['ok'])): ?>
    <div class="alert warn" role="status">Estado del sistema no disponible (se necesita el permiso de <code>status.sh</code>). Ejecuta <code>sudo ./install.sh</code>.</div>
  <?php endif; ?>

  <!-- ===== Resumen ===== -->
  <section class="bento" aria-label="Resumen">
    <div class="tile">
      <h3>Access Point</h3>
      <div class="big sm"><span id="ap-dot" class="<?= $dotcls($apOn) ?>"></span> <span id="ap-text"><?= $apOn ? 'Activo' : 'Parado' ?></span></div>
      <p class="sub"><span id="ap-state"><?= htmlspecialchars($st['ap_state'] ?: '—') ?></span> · modo <b id="ap-mode"><?= htmlspecialchars($mode) ?></b></p>
    </div>
    <div class="tile">
      <h3>Procesos</h3>
      <p class="mt" style="line-height:1.9">
        <span id="proc-hostapd" class="<?= $dotcls($st['hostapd'] ?? null) ?>"></span> hostapd &nbsp;
        <span id="proc-dnsmasq" class="<?= $dotcls($st['dnsmasq'] ?? null) ?>"></span> dnsmasq &nbsp;
        <span id="proc-php" class="<?= $dotcls($st['php'] ?? null) ?>"></span> portal
      </p>
    </div>
    <div class="tile">
      <h3>Velocidad configurada</h3>
      <div class="big sm"><?= htmlspecialchars($mbps) ?></div>
      <p class="sub"><?= intdiv(SESSION_SECS,60) ?> min por sesión</p>
    </div>
    <div class="tile col6">
      <h3>Clientes / sesiones</h3>
      <div class="kpis">
        <div class="kpi"><b id="kpi-sessions"><?= count($list) ?></b><small>sesiones activas</small></div>
        <div class="kpi"><b id="kpi-auth"><?= (int)($st['auth_count'] ?? 0) ?></b><small>autorizados (ipset)</small></div>
        <div class="kpi"><b id="kpi-fw"><?= (int)($st['fw_rules'] ?? 0) ?></b><small>reglas de firewall</small></div>
      </div>
    </div>
    <div class="tile col6">
      <h3>Control de red</h3>
      <p class="mt">
        <span class="pill <?= !empty($st['tc']) ? 'ok' : '' ?>" id="pill-tc">tc <?= !empty($st['tc']) ? 'activo' : 'inactivo' ?></span>
        <span class="pill info">mode: <span id="pill-mode"><?= htmlspecialchars($mode) ?></span></span>
        <?php if ($mode === 'redireccion'): ?><span class="pill" id="pill-garden">jardín: <?= (int)($st['garden_count'] ?? 0) ?> IP</span><?php endif; ?>
      </p>
    </div>
  </section>

  <!-- ===== Red ===== -->
  <h2 class="mt">Red</h2>
  <section class="bento" aria-label="Red">
    <div class="tile col6"><h3>Inalámbrica</h3>
      <dl class="spec">
        <dt>SSID</dt><dd><?= htmlspecialchars($E['SSID'] ?? SSID_NAME) ?></dd>
        <dt>Interfaz Wi-Fi</dt><dd class="mono"><?= htmlspecialchars($E['LAN_IF'] ?? '—') ?></dd>
        <dt>IP del AP</dt><dd class="mono"><?= htmlspecialchars($E['AP_IP'] ?? AP_IP) ?></dd>
      </dl>
    </div>
    <div class="tile col6"><h3>Conexión</h3>
      <dl class="spec">
        <dt>WAN</dt><dd class="mono"><?= htmlspecialchars($E['WAN_IF'] ?? '—') ?></dd>
        <dt>Subred</dt><dd class="mono"><?= htmlspecialchars($E['SUBNET'] ?? '—') ?></dd>
        <dt>DHCP</dt><dd class="mono"><?= htmlspecialchars(($E['DHCP_START'] ?? '—') . ' – ' . ($E['DHCP_END'] ?? '—')) ?></dd>
      </dl>
    </div>
  </section>

  <!-- ===== Clientes ===== -->
  <h2 class="mt">Clientes <span class="sub">· en vivo <span id="live-dot" class="dot ok" title="actualizando"></span></span></h2>
  <section aria-label="Clientes" id="clients">
  <?php if (!$list): ?>
    <div class="empty"><div class="logo" aria-hidden="true">📭</div><p>No hay clientes autorizados ahora mismo.</p></div>
  <?php else: ?>
    <table>
      <caption class="sr-only">Sesiones activas</caption>
      <thead><tr><th scope="col">IP</th><th scope="col">Estado</th><th scope="col">Tiempo restante</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($list as $s): ?>
        <tr>
          <td class="mono"><?= htmlspecialchars($s['ip']) ?></td>
          <td><span class="pill ok">Autorizado</span></td>
          <td><span class="pill"><?= fmt_mmss($s['remaining']) ?></span></td>
          <td class="r">
            <form method="post" class="inline" onsubmit="return confirm('¿Revocar el acceso de <?= htmlspecialchars($s['ip']) ?>? Se desconectará de inmediato.')">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="revocar">
              <input type="hidden" name="ip" value="<?= htmlspecialchars($s['ip']) ?>">
              <button type="submit" class="btn danger sm">Revocar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  </section>

  <!-- ===== Sistema ===== -->
  <h2 class="mt">Sistema</h2>
  <section class="bento" aria-label="Sistema">
    <div class="tile col6">
      <h3>Servicios</h3>
      <p class="mt"><span id="sys-hostapd" class="<?= $dotcls($st['hostapd'] ?? null) ?>"></span> hostapd &nbsp; <span id="sys-dnsmasq" class="<?= $dotcls($st['dnsmasq'] ?? null) ?>"></span> dnsmasq &nbsp; <span id="sys-php" class="<?= $dotcls($st['php'] ?? null) ?>"></span> portal web</p>
    </div>
    <div class="tile col6">
      <h3>Control del sistema (CLI)</h3>
      <p class="sub">Por seguridad, iniciar/detener/reiniciar/limpiar se hacen por terminal (no desde la web):</p>
      <p class="mono" style="line-height:1.9">
        sudo ./portal start · stop · restart<br>
        sudo ./portal status · logs · cleanup
      </p>
      <p class="sub">⚠ <b>restart</b> y <b>stop</b> desconectan temporalmente a los clientes.</p>
    </div>
  </section>

<script>
(function(){
  "use strict";
  var API  = <?= json_encode(ADMIN_BASE . '/api.php') ?>;
  var BASE = <?= json_encode(ADMIN_BASE . '/') ?>;
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var INTERVAL = 10000;
  var busy = false, timer = null, lastSig = null;

  function esc(s){ return String(s).replace(/[&<>"']/g, function(c){
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function dot(id, v){ var e=document.getElementById(id); if(!e) return;
    var cls='dot'+(v===true?' ok':(v===false?' err':'')); if(e.className!==cls) e.className=cls; }
  function txt(id, v){ var e=document.getElementById(id); if(e && e.textContent!==String(v)) e.textContent=v; }

  function renderClients(list){
    var box=document.getElementById('clients'); if(!box) return;
    if(!list || !list.length){
      box.innerHTML='<div class="empty"><div class="logo" aria-hidden="true">📭</div>'
        +'<p>No hay clientes autorizados ahora mismo.</p></div>'; return;
    }
    var rows=list.map(function(c){
      return '<tr><td class="mono">'+esc(c.ip)+'</td>'
        +'<td><span class="pill ok">Autorizado</span></td>'
        +'<td><span class="pill">'+esc(c.mmss)+'</span></td>'
        +'<td class="r"><form method="post" class="inline js-revoke" data-ip="'+esc(c.ip)+'" action="'+esc(BASE)+'">'
        +'<input type="hidden" name="csrf" value="'+esc(CSRF)+'">'
        +'<input type="hidden" name="accion" value="revocar">'
        +'<input type="hidden" name="ip" value="'+esc(c.ip)+'">'
        +'<button type="submit" class="btn danger sm">Revocar</button></form></td></tr>';
    }).join('');
    box.innerHTML='<table><caption class="sr-only">Sesiones activas</caption>'
      +'<thead><tr><th scope="col">IP</th><th scope="col">Estado</th>'
      +'<th scope="col">Tiempo restante</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>'
      +'<tbody>'+rows+'</tbody></table>';
  }

  function apply(d){
    dot('ap-dot', d.ap_on); txt('ap-text', d.ap_on?'Activo':'Parado');
    txt('ap-state', d.ap_state || '—'); txt('ap-mode', d.mode);
    dot('proc-hostapd', d.hostapd); dot('proc-dnsmasq', d.dnsmasq); dot('proc-php', d.php);
    dot('sys-hostapd', d.hostapd);  dot('sys-dnsmasq', d.dnsmasq);  dot('sys-php', d.php);
    txt('kpi-sessions', d.sessions); txt('kpi-auth', d.auth_count); txt('kpi-fw', d.fw_rules);
    var tc=document.getElementById('pill-tc');
    if(tc){ var c='pill'+(d.tc?' ok':''); if(tc.className!==c) tc.className=c;
      var t='tc '+(d.tc?'activo':'inactivo'); if(tc.textContent!==t) tc.textContent=t; }
    txt('pill-mode', d.mode);
    var g=document.getElementById('pill-garden'); if(g) txt('pill-garden','jardín: '+d.garden_count+' IP');
    var sig=JSON.stringify(d.clients); if(sig!==lastSig){ lastSig=sig; renderClients(d.clients); }
  }

  function schedule(){ clearTimeout(timer); timer=setTimeout(poll, INTERVAL); }
  function poll(){
    if(busy || document.hidden){ schedule(); return; }
    busy=true;
    fetch(API, {credentials:'same-origin', headers:{'Accept':'application/json'}})
      .then(function(r){ return r.json(); })
      .then(function(d){ if(d && d.ok){ apply(d); dot('live-dot', true); } else { dot('live-dot', false); } })
      .catch(function(){ dot('live-dot', false); })   // conserva los ultimos valores mostrados
      .then(function(){ busy=false; schedule(); });
  }

  document.addEventListener('visibilitychange', function(){ if(!document.hidden) poll(); });

  var box=document.getElementById('clients');
  if(box) box.addEventListener('submit', function(ev){
    var f=ev.target.closest && ev.target.closest('form.js-revoke'); if(!f) return;
    ev.preventDefault();
    var ip=f.getAttribute('data-ip')||'';
    if(!confirm('¿Revocar el acceso de '+ip+'? Se desconectará de inmediato.')) return;
    var btn=f.querySelector('button'); if(btn) btn.disabled=true;   // evita doble envio
    fetch(API, {method:'POST', credentials:'same-origin',
      body:new URLSearchParams({csrf:CSRF, accion:'revocar', ip:ip})})
      .then(function(r){ return r.json(); })
      .then(function(d){ if(d && d.ok){ lastSig=null; apply(d); } else { alert('No se pudo revocar.'); if(btn) btn.disabled=false; } })
      .catch(function(){ alert('Error de conexión.'); if(btn) btn.disabled=false; });
  });

  schedule();
})();
</script>
<?php admin_foot();
