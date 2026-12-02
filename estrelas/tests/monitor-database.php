<?php
require __DIR__.'/../app/schema.php';
if(!in_array('sqlite',PDO::getAvailableDrivers(),true)){echo "SKIP: pdo_sqlite missing\n";exit(77);}
$p=new PDO('sqlite::memory:');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$p->exec('PRAGMA foreign_keys=ON');
migrate($p);
$p->exec("INSERT INTO organizations(name) VALUES('A'); INSERT INTO users(org_id,name,email,password_hash,role) VALUES(1,'Admin','a@example.com','test','admin'); INSERT INTO businesses(org_id,name,review_url) VALUES(1,'A','https://g.page/a'); INSERT INTO reviews(org_id,business_id,source_id,reviewer,rating,body,reply,observed_at) VALUES(1,1,'test','Test',4,'','','2026-12-01 00:00:00');");
migrate($p);
if((int)$p->query('SELECT COUNT(*) FROM reviews')->fetchColumn()!==1)throw new RuntimeException('Existing data lost');
$p->exec("INSERT INTO review_provenance VALUES(1,1,1,'2026-12-01 00:00:00'); INSERT INTO review_observations(org_id,review_id,user_id,visibility,note,observed_at) VALUES(1,1,1,'absent','','2026-12-01 00:00:00'); INSERT INTO review_incidents(org_id,review_id,user_id,status,evidence,protocol,opened_at,updated_at) VALUES(1,1,1,'open','test','','2026-12-01 00:00:00','2026-12-01 00:00:00');");
$bad=["INSERT INTO review_observations(org_id,review_id,user_id,visibility,note,observed_at) VALUES(1,1,1,'invalid','','2026-12-01 00:00:00')","INSERT INTO review_provenance VALUES(1,1,1,'2026-12-01 00:00:00')","INSERT INTO review_incidents(org_id,review_id,user_id,status,evidence,protocol,opened_at,updated_at) VALUES(1,1,1,'open','test','','2026-12-01 00:00:00','2026-12-01 00:00:00')"];
foreach($bad as $sql){try{$p->exec($sql);throw new RuntimeException('Constraint missing');}catch(PDOException){echo "PASS constraint\n";}}
echo "PASS idempotent migration and existing data\n";
