<?php
// Run only against disposable SQLite in memory. No production DB writes.
require __DIR__.'/../app/schema.php';
if(!in_array('sqlite',PDO::getAvailableDrivers(),true)){echo "SKIP: pdo_sqlite missing\n";exit(77);}
$p=new PDO('sqlite::memory:');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$p->exec('PRAGMA foreign_keys=ON');migrate($p);migrate($p);
$p->exec("INSERT INTO organizations(name) VALUES('A'),('B'); INSERT INTO businesses(org_id,name,review_url) VALUES(1,'A','https://g.page/a'),(2,'B','https://g.page/b'); INSERT INTO clients(org_id,business_id,name,email,consent) VALUES(1,1,'Client','a@example.com',1); INSERT INTO campaigns(org_id,business_id,name,created_at) VALUES(1,1,'Campaign','2026-12-01 00:00:00'); INSERT INTO invites(org_id,client_id,campaign_id,status,created_at) VALUES(1,1,1,'pending','2026-12-01 00:00:00');");
$tests=['foreign tenant FK'=>"INSERT INTO clients(org_id,business_id,name,email,consent) VALUES(2,1,'Other','b@example.com',1)",'duplicate invite'=>"INSERT INTO invites(org_id,client_id,campaign_id,status,created_at) VALUES(1,1,1,'pending','2026-12-01 00:00:00')",'invalid rating'=>"INSERT INTO reviews(org_id,business_id,source_id,reviewer,rating,body,reply,observed_at) VALUES(1,1,'1','Client',6,'','','2026-12-01 00:00:00')"];
foreach($tests as $n=>$sql){try{$p->exec($sql);echo "FAIL $n\n";exit(1);}catch(PDOException){echo "PASS $n\n";}}echo "3/3 database checks\n";
