<?php
require_once __DIR__.'/monitor.php';
require_once __DIR__.'/schema-v34.php';
require_once __DIR__.'/schema-v37.php';
function migrate(PDO $p): void {
 $mysql=$p->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
 $id=$mysql?'BIGINT PRIMARY KEY AUTO_INCREMENT':'INTEGER PRIMARY KEY AUTOINCREMENT';
 $suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4':'';
 $tables=[
 "organizations (id $id, name VARCHAR(180) NOT NULL)",
 "users (id $id, org_id BIGINT NOT NULL, name VARCHAR(180) NOT NULL, email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, active INTEGER NOT NULL DEFAULT 1, FOREIGN KEY(org_id) REFERENCES organizations(id))",
 "businesses (id $id, org_id BIGINT NOT NULL, name VARCHAR(180) NOT NULL, review_url VARCHAR(1000) NOT NULL, UNIQUE(org_id,id), FOREIGN KEY(org_id) REFERENCES organizations(id))",
 "clients (id $id, org_id BIGINT NOT NULL, business_id BIGINT NOT NULL, name VARCHAR(180) NOT NULL, email VARCHAR(254) NOT NULL, consent INTEGER NOT NULL, consent_at VARCHAR(19), UNIQUE(org_id,id), UNIQUE(org_id,business_id,email), FOREIGN KEY(org_id,business_id) REFERENCES businesses(org_id,id))",
 "campaigns (id $id, org_id BIGINT NOT NULL, business_id BIGINT NOT NULL, name VARCHAR(180) NOT NULL, created_at VARCHAR(19) NOT NULL, UNIQUE(org_id,id), FOREIGN KEY(org_id,business_id) REFERENCES businesses(org_id,id))",
 "invites (id $id, org_id BIGINT NOT NULL, client_id BIGINT NOT NULL, campaign_id BIGINT NOT NULL, status VARCHAR(20) NOT NULL, created_at VARCHAR(19) NOT NULL, sent_at VARCHAR(19), UNIQUE(org_id,client_id), FOREIGN KEY(org_id,client_id) REFERENCES clients(org_id,id), FOREIGN KEY(org_id,campaign_id) REFERENCES campaigns(org_id,id))",
 "reviews (id $id, org_id BIGINT NOT NULL, business_id BIGINT NOT NULL, source_id VARCHAR(180) NOT NULL, reviewer VARCHAR(180) NOT NULL, rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5), body TEXT NOT NULL, reply TEXT NOT NULL, observed_at VARCHAR(19) NOT NULL, UNIQUE(org_id,business_id,source_id), FOREIGN KEY(org_id,business_id) REFERENCES businesses(org_id,id))",
 "audit_logs (id $id, org_id BIGINT NOT NULL, user_id BIGINT NOT NULL, action VARCHAR(80) NOT NULL, detail VARCHAR(255) NOT NULL, created_at VARCHAR(19) NOT NULL, FOREIGN KEY(org_id) REFERENCES organizations(id))",
 "login_limits (bucket VARCHAR(64) PRIMARY KEY, attempts INTEGER NOT NULL, expires_at BIGINT NOT NULL)"
 ]; foreach($tables as $t) $p->exec('CREATE TABLE IF NOT EXISTS '.$t.$suffix);
 monitor_migrate($p); identity_migrate($p); v37_migrate($p);
}
