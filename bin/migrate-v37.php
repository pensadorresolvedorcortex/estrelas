<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/schema.php';
try { migrate(db()); echo "Migração concluída.\n"; exit(0); }
catch (Throwable $e) { fwrite(STDERR, 'Falha: '.$e->getMessage()."\n"); exit(1); }
