<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = null; $revert = in_array('--revert', $argv, true);
foreach ($argv as $a) if (str_starts_with($a, '--root=')) $root = rtrim(substr($a, 7), '/');
if (!$root || !is_dir($root)) { fwrite(STDERR, "Use --root=/caminho/de/estrelas\n"); exit(2); }

$pkg = dirname(__DIR__);
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pkg, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($pkg) + 1);
    if (str_starts_with($rel, 'bin/install-v37.php') || str_starts_with($rel, '.git')) continue;
    $files[] = $rel;
}
sort($files);

$fail = 0;
foreach ($files as $rel) {
    $src = $pkg.'/'.$rel;
    $dst = $root.'/'.$rel;

    if ($revert) {
        if (is_file($dst.'.v37bak') && rename($dst.'.v37bak', $dst)) echo "REVERT $rel\n";
        continue;
    }

    $dir = dirname($dst);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) { echo "FAIL   $rel\n"; $fail++; continue; }
    if (is_file($dst) && !is_file($dst.'.v37bak') && !copy($dst, $dst.'.v37bak')) { echo "FAIL   $rel backup\n"; $fail++; continue; }
    if (!copy($src, $dst)) { echo "FAIL   $rel copia\n"; $fail++; continue; }
    echo "OK     $rel\n";
}

if ($revert) exit($fail ? 1 : 0);
echo "\n".count($files)." arquivo(s). Backup em .v37bak.\nAgora: php bin/migrate-v37.php && php bin/verify-v37.php\n";
exit($fail ? 1 : 0);
