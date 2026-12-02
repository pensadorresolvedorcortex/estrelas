<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__.'/../app/core.php';
require __DIR__.'/../app/schema.php';

try {
    migrate(db());
    echo "Migração V3.4 concluída.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Falha: '.$e->getMessage()."\n");
    exit(1);
}
