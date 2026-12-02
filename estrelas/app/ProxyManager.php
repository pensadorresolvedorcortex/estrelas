<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

/** Pool de proxies por organização. SQL portátil: sem RAND(), NOW() ou UNIX_TIMESTAMP(). */
final class ProxyManager {
    public function __construct(
        private int $orgId,
        private int $cooldown = 3600
    ) {
        if ($this->orgId < 1) throw new LogicException('Organização obrigatória.');
    }

    public function pick(?string $region = null): ?array {
        $sql = 'SELECT id,ip,port,username,password,region FROM proxies
                WHERE org_id=? AND is_active=1
                  AND (last_used_at IS NULL OR last_used_at < ?)';
        $args = [$this->orgId, gmdate('Y-m-d H:i:s', time() - $this->cooldown)];

        if ($region !== null && $region !== '') {
            $sql .= ' AND LOWER(region) LIKE ?';
            $args[] = '%'.strtolower($region).'%';
        }
        $sql .= ' ORDER BY id LIMIT 200';

        $pool = q($sql, $args)->fetchAll();
        if (!$pool) return null;

        $p = $pool[array_rand($pool)];
        q('UPDATE proxies SET last_used_at=? WHERE id=? AND org_id=?', [now(), $p['id'], $this->orgId]);
        return $p;
    }

    public function add(string $ip, int $port, string $user, string $pass, string $region): bool {
        if (q('SELECT 1 FROM proxies WHERE org_id=? AND ip=? AND port=?',
             [$this->orgId, $ip, $port])->fetchColumn()) {
            return false;
        }
        q('INSERT INTO proxies(org_id,ip,port,username,password,region,is_active) VALUES(?,?,?,?,?,?,1)',
          [$this->orgId, $ip, $port, $user, $pass, $region]);
        return true;
    }

    public function toggle(int $id, int $orgId): void {
        $r = q('SELECT is_active FROM proxies WHERE id=? AND org_id=?', [$id, $orgId])->fetch();
        if (!$r) throw new DomainException('Proxy não encontrado.');
        q('UPDATE proxies SET is_active=? WHERE id=? AND org_id=?',
          [(int)$r['is_active'] === 1 ? 0 : 1, $id, $orgId]);
    }

    public function purge(int $id, int $orgId): void {
        if (!q('DELETE FROM proxies WHERE id=? AND org_id=?', [$id, $orgId])->rowCount()) {
            throw new DomainException('Proxy não encontrado.');
        }
    }

    public function stats(): array {
        $r = q('SELECT COUNT(*) total,
                       SUM(CASE WHEN is_active=1 THEN 1 ELSE 0 END) ativos
                FROM proxies WHERE org_id=?', [$this->orgId])->fetch();
        return ['total' => (int)($r['total'] ?? 0), 'ativos' => (int)($r['ativos'] ?? 0)];
    }
}
