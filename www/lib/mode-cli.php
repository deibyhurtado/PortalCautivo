<?php
// CLI: imprime el modo actual ('autorizacion' | 'redireccion'). Lo usa ./portal.
require __DIR__ . '/store.php';
echo current_mode(), "\n";
