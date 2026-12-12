<?php
// CLI: imprime los dominios que la red debe permitir en modo B (uno por linea).
// = hosts configurados por el admin + el host del destino activo. Lo usa firewall-redirect.sh.
require __DIR__ . '/store.php';
foreach (garden_hosts() as $h) {
    if (preg_match('/^[a-z0-9.-]+$/i', $h)) echo $h, "\n";   // defensa extra antes de pasar a bash
}
