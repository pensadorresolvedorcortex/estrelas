<?php
declare(strict_types=1);

function v36_cols(PDO $p, string $t): array {
    $d = $p->getAttribute(PDO::ATTR_DRIVER_NAME);
    $rows = $d === 'mysql' ? $p->query("SHOW COLUMNS FROM $t")->fetchAll()
                           : $p->query("PRAGMA table_info($t)")->fetchAll();
    return array_column($rows, $d === 'mysql' ? 'Field' : 'name');
}

function v36_col(PDO $p, string $t, string $c, string $ddl): void {
    if (in_array($c, v36_cols($p, $t), true)) return;
    $p->exec("ALTER TABLE $t ADD COLUMN $ddl");
}

function trust_migrate(PDO $p): void {
    $mysql = $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id  = $mysql ? 'BIGINT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $sfx = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    v36_col($p, 'identity_profiles', 'frozen_until', 'VARCHAR(19) NULL');
    v36_col($p, 'identity_profiles', 'survived', 'INTEGER NOT NULL DEFAULT 0');
    v36_col($p, 'identity_profiles', 'watched', 'INTEGER NOT NULL DEFAULT 0');
    v36_col($p, 'businesses', 'traffic_tier', "VARCHAR(8) NOT NULL DEFAULT 'medio'");
    v36_col($p, 'fingerprints', 'observed_canvas_hash', "VARCHAR(64) NOT NULL DEFAULT ''");

    try { $p->exec('CREATE UNIQUE INDEX IF NOT EXISTS ux_fp_canvas ON fingerprints(org_id, canvas_hash)'); }
    catch (Throwable) {}

    $p->exec("CREATE TABLE IF NOT EXISTS review_watch (
        id $id,
        org_id BIGINT NOT NULL,
        review_id BIGINT NOT NULL,
        checkpoint VARCHAR(8) NOT NULL CHECK(checkpoint IN ('2h','12h','48h','7d')),
        due_at VARCHAR(19) NOT NULL,
        checked_at VARCHAR(19) NULL,
        result VARCHAR(14) NOT NULL DEFAULT 'pending'
            CHECK(result IN ('pending','present','missing','unverifiable')),
        note VARCHAR(300) NOT NULL DEFAULT '',
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(review_id) REFERENCES reviews(id)
    )$sfx");

    try { $p->exec('CREATE INDEX IF NOT EXISTS ix_watch_due ON review_watch(result, due_at)'); }
    catch (Throwable) {}
}
