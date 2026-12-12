<?php
// === UNICO secreto del portal ===
// Copia a config.local.php (NO se sube a git) y pon el hash del admin.
// Lo genera el asistente; a mano:
//   php -r 'echo password_hash("TU_CLAVE", PASSWORD_DEFAULT), "\n";'
//
// El resto de valores (usuario admin, sesiones, etc.) estan en setup/portal.env.

define('ADMIN_PASS_HASH', '');
