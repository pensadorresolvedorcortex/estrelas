<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/ProxyManager.php';

function proxy_action(array $u, string $a): string {
    $o = (int)$u['org_id'];
    $m = new ProxyManager($o);

    if ($a === 'proxy_add') {
        $ip = required('ip', 45);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) throw new DomainException('IP inválido.');

        $port = (int)field('port', 5);
        if ($port < 1 || $port > 65535) throw new DomainException('Porta inválida.');

        if (!$m->add($ip, $port, field('username', 120), field('password', 120), required('region', 120))) {
            throw new DomainException('Esse IP e porta já estão cadastrados.');
        }
        return 'proxies';
    }

    $id = (int)field('id');
    match ($a) {
        'proxy_toggle' => $m->toggle($id, $o),
        'proxy_purge' => $m->purge($id, $o),
        default => throw new DomainException('Operação de proxy inválida.'),
    };
    return 'proxies';
}
