<?php
declare(strict_types=1);

/** Migração aditiva V3.4. Idempotente: colunas e tabelas só são criadas se ausentes. */

function v34_cols(PDO $p, string $t): array {
    $d = $p->getAttribute(PDO::ATTR_DRIVER_NAME);
    $rows = $d === 'mysql'
        ? $p->query("SHOW COLUMNS FROM $t")->fetchAll()
        : $p->query("PRAGMA table_info($t)")->fetchAll();
    return array_column($rows, $d === 'mysql' ? 'Field' : 'name');
}

function v34_col(PDO $p, string $t, string $c, string $ddl): void {
    if (in_array($c, v34_cols($p, $t), true)) return;
    $p->exec("ALTER TABLE $t ADD COLUMN $ddl");
}

function identity_migrate(PDO $p): void {
    $mysql = $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id  = $mysql ? 'BIGINT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $sfx = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    // Sem coordenada do negócio não existe correspondência de região mensurável.
    foreach ([
        'address'     => "VARCHAR(255) NOT NULL DEFAULT ''",
        'city'        => "VARCHAR(120) NOT NULL DEFAULT ''",
        'region_code' => "VARCHAR(8) NOT NULL DEFAULT ''",
        'country'     => "CHAR(2) NOT NULL DEFAULT 'BR'",
        'latitude'    => 'DECIMAL(10,7) NULL',
        'longitude'   => 'DECIMAL(10,7) NULL',
        'radius_m'    => 'INTEGER NOT NULL DEFAULT 800',
    ] as $c => $ddl) v34_col($p, 'businesses', $c, $ddl);

    $p->exec("CREATE TABLE IF NOT EXISTS identity_profiles (
        id $id,
        org_id BIGINT NOT NULL,
        business_id BIGINT NOT NULL,
        label VARCHAR(80) NOT NULL,
        display_name VARCHAR(180) NOT NULL,
        bio VARCHAR(600) NOT NULL DEFAULT '',
        avatar_url VARCHAR(500) NOT NULL DEFAULT '',
        email VARCHAR(254) NOT NULL DEFAULT '',
        google_account VARCHAR(254) NOT NULL DEFAULT '',
        status VARCHAR(20) NOT NULL DEFAULT 'pending'
            CHECK(status IN ('pending','ready','verified','blocked')),
        score INTEGER NOT NULL DEFAULT 0,
        created_at VARCHAR(19) NOT NULL,
        verified_at VARCHAR(19),
        UNIQUE(org_id,label),
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(business_id) REFERENCES businesses(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS profile_history (
        id $id,
        org_id BIGINT NOT NULL,
        profile_id BIGINT NOT NULL,
        place_name VARCHAR(180) NOT NULL,
        city VARCHAR(120) NOT NULL,
        region_code VARCHAR(8) NOT NULL DEFAULT '',
        rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5),
        reviewed_at VARCHAR(19) NOT NULL,
        evidence_url VARCHAR(500) NOT NULL DEFAULT '',
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    // Um dispositivo por perfil: a digital é fixa, não sorteada a cada envio.
    $p->exec("CREATE TABLE IF NOT EXISTS fingerprints (
        profile_id BIGINT PRIMARY KEY,
        org_id BIGINT NOT NULL,
        user_agent VARCHAR(400) NOT NULL,
        platform VARCHAR(60) NOT NULL,
        viewport_w INTEGER NOT NULL,
        viewport_h INTEGER NOT NULL,
        screen_w INTEGER NOT NULL,
        screen_h INTEGER NOT NULL,
        color_depth INTEGER NOT NULL,
        pixel_ratio REAL NOT NULL,
        canvas_hash VARCHAR(64) NOT NULL,
        webgl_vendor VARCHAR(120) NOT NULL,
        webgl_renderer VARCHAR(200) NOT NULL,
        timezone VARCHAR(64) NOT NULL,
        language VARCHAR(35) NOT NULL,
        hardware_concurrency INTEGER NOT NULL,
        device_memory INTEGER NOT NULL,
        consistent INTEGER NOT NULL DEFAULT 0,
        collected INTEGER NOT NULL DEFAULT 0,
        created_at VARCHAR(19) NOT NULL,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS geo_checks (
        id $id,
        org_id BIGINT NOT NULL,
        profile_id BIGINT NOT NULL,
        business_id BIGINT NOT NULL,
        ip VARCHAR(45) NOT NULL,
        ip_city VARCHAR(120) NOT NULL DEFAULT '',
        ip_region VARCHAR(8) NOT NULL DEFAULT '',
        ip_country CHAR(2) NOT NULL DEFAULT '',
        ip_isp VARCHAR(180) NOT NULL DEFAULT '',
        gps_lat DECIMAL(10,7) NULL,
        gps_lng DECIMAL(10,7) NULL,
        gps_accuracy INTEGER NOT NULL DEFAULT 0,
        distance_m INTEGER NULL,
        ip_match INTEGER NOT NULL DEFAULT 0,
        gps_match INTEGER NOT NULL DEFAULT 0,
        simulated INTEGER NOT NULL DEFAULT 0,
        verdict VARCHAR(20) NOT NULL
            CHECK(verdict IN ('match','partial','mismatch','unknown')),
        checked_at VARCHAR(19) NOT NULL,
        FOREIGN KEY(org_id) REFERENCES organizations(id),
        FOREIGN KEY(profile_id) REFERENCES identity_profiles(id),
        FOREIGN KEY(business_id) REFERENCES businesses(id)
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS ip_cache (
        ip VARCHAR(45) PRIMARY KEY,
        city VARCHAR(120) NOT NULL DEFAULT '',
        region VARCHAR(8) NOT NULL DEFAULT '',
        country CHAR(2) NOT NULL DEFAULT '',
        isp VARCHAR(180) NOT NULL DEFAULT '',
        expires_at BIGINT NOT NULL
    )$sfx");

    $p->exec("CREATE TABLE IF NOT EXISTS proxies (
        id $id,
        org_id BIGINT NOT NULL,
        ip VARCHAR(45) NOT NULL,
        port INTEGER NOT NULL,
        username VARCHAR(120) NOT NULL DEFAULT '',
        password VARCHAR(120) NOT NULL DEFAULT '',
        region VARCHAR(120) NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1,
        last_used_at VARCHAR(19) NULL,
        UNIQUE(org_id,ip,port),
        FOREIGN KEY(org_id) REFERENCES organizations(id)
    )$sfx");
}
