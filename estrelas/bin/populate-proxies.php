<?php
// bin/populate-proxies.php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/core.php';
require __DIR__ . '/../app/ProxyManager.php';

$proxyManager = new ProxyManager();

// Exemplo de como adicionar proxies manualmente ou via API externa
$proxies = [
    ['ip' => '177.50.12.45', 'port' => 8080, 'username' => 'user1', 'password' => 'pass1', 'region' => 'São Paulo, SP'],
    ['ip' => '189.68.102.11', 'port' => 8080, 'username' => 'user2', 'password' => 'pass2', 'region' => 'São Paulo, SP'],
    ['ip' => '177.140.55.99', 'port' => 8080, 'username' => 'user3', 'password' => 'pass3', 'region' => 'Rio de Janeiro, RJ'],
];

foreach ($proxies as $proxyData) {
    $proxyManager->addProxy(
        $proxyData['ip'],
        $proxyData['port'],
        $proxyData['username'],
        $proxyData['password'],
        $proxyData['region']
    );
    echo "Proxy adicionado: {$proxyData['ip']} em {$proxyData['region']}\n";
}

echo "Proxies populados com sucesso!\n";