<?php
declare(strict_types=1);
function v37_cols(PDO $p,string $t): array { $d=$p->getAttribute(PDO::ATTR_DRIVER_NAME); $rows=$d==='mysql'?$p->query("SHOW COLUMNS FROM $t")->fetchAll():$p->query("PRAGMA table_info($t)")->fetchAll(); return array_column($rows,$d==='mysql'?'Field':'name'); }
function v37_col(PDO $p,string $t,string $c,string $ddl): void { if(in_array($c,v37_cols($p,$t),true)) return; $p->exec("ALTER TABLE $t ADD COLUMN $ddl"); }
function v37_migrate(PDO $p): void {
    $mysql=$p->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    $id=$mysql?'BIGINT PRIMARY KEY AUTO_INCREMENT':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $sfx=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4':'';

    v37_col($p,'fingerprints','canvas_data',$mysql?'TEXT NOT NULL':'TEXT NOT NULL DEFAULT \'\'');
    v37_col($p,'reviews','profile_id','BIGINT NULL');
    v37_col($p,'geo_checks','exit_ip',"VARCHAR(45) NOT NULL DEFAULT ''");

    $p->exec("CREATE TABLE IF NOT EXISTS profile_sessions (
        profile_id BIGINT PRIMARY KEY, org_id BIGINT NOT NULL,
        captured_at VARCHAR(19) NOT NULL, login_ok INTEGER NOT NULL DEFAULT 0,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS content_drafts (
        id $id, org_id BIGINT NOT NULL, business_id BIGINT NOT NULL, profile_id BIGINT NOT NULL,
        rating INTEGER NOT NULL, body TEXT NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'draft',
        created_at VARCHAR(19) NOT NULL,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(business_id) REFERENCES businesses(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS dispatch_log (
        id $id, org_id BIGINT NOT NULL, draft_id BIGINT NOT NULL, profile_id BIGINT NOT NULL,
        status VARCHAR(16) NOT NULL DEFAULT 'pending', detail VARCHAR(500) NOT NULL DEFAULT '',
        claimed_at VARCHAR(19) NULL, created_at VARCHAR(19) NOT NULL,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(draft_id) REFERENCES content_drafts(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS review_proofs (
        id $id, org_id BIGINT NOT NULL, review_id BIGINT NOT NULL,
        html MEDIUMTEXT NOT NULL, sha VARCHAR(64) NOT NULL, chain VARCHAR(64) NOT NULL,
        exit_ip VARCHAR(45) NOT NULL DEFAULT '', fp_hash VARCHAR(64) NOT NULL DEFAULT '',
        png_path VARCHAR(300) NOT NULL DEFAULT '', sealed_at VARCHAR(19) NOT NULL,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(review_id) REFERENCES reviews(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS profile_warmup (
        profile_id BIGINT PRIMARY KEY, org_id BIGINT NOT NULL,
        step VARCHAR(24) NOT NULL DEFAULT 'created', started_at VARCHAR(19) NOT NULL,
        last_at VARCHAR(19) NOT NULL, posts_done INTEGER NOT NULL DEFAULT 0,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    try { $p->exec('CREATE INDEX IF NOT EXISTS ix_dispatch_due ON dispatch_log(status, created_at)'); } catch(Throwable) {}
    try { $p->exec('CREATE INDEX IF NOT EXISTS ix_proofs_review ON review_proofs(org_id, review_id)'); } catch(Throwable) {}
}
