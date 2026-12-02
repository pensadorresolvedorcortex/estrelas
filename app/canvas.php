<?php
declare(strict_types=1);
/** PNG determinístico por perfil. Sem GD, cai para SVG em base64. */
function canvas_render(string $seed): string {
    if (!function_exists('imagecreatetruecolor')) {
        $h = substr(hash('sha256', $seed), 0, 12);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="60"><rect width="300" height="60" fill="#f4f4f2"/>'
             . '<text x="8" y="34" font-family="Arial" font-size="15" fill="#0d2f6b">Estrelas ' . $h . '</text></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
    $w = 300; $h = 60;
    $img = imagecreatetruecolor($w, $h);
    mt_srand((int)crc32($seed));
    $bg = imagecolorallocate($img, 238 + mt_rand(0, 16), 238 + mt_rand(0, 16), 236 + mt_rand(0, 16));
    imagefilledrectangle($img, 0, 0, $w, $h, $bg);
    for ($i = 0; $i < 20; $i++) {
        $c = imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
        $x = mt_rand(0, $w - 1); $y = mt_rand(0, $h - 1);
        imageline($img, $x, $y, $x + mt_rand(1, 16), $y + mt_rand(-3, 3), $c);
    }
    $fg = imagecolorallocate($img, mt_rand(0, 50), mt_rand(0, 50), mt_rand(90, 160));
    imagestring($img, 4, mt_rand(4, 14), mt_rand(8, 30), 'Estrelas ' . substr(hash('crc32b', $seed), 0, 6) . ' ' . mt_rand(1000, 9999), $fg);
    ob_start(); imagepng($img); $bin = (string)ob_get_clean();
    imagedestroy($img);
    return 'data:image/png;base64,' . base64_encode($bin);
}
