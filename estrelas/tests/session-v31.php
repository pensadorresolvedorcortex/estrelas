<?php
require __DIR__.'/../app/core.php';
$t=30000; $tests=[
'guest'=>!session_expired([], $t,1800),
'active'=>!session_expired(['uid'=>1,'last'=>$t-5,'issued'=>$t-100],$t,1800),
'idle expired'=>session_expired(['uid'=>1,'last'=>$t-1801,'issued'=>$t-2000],$t,1800),
'absolute expired'=>session_expired(['uid'=>1,'last'=>$t-5,'issued'=>$t-28801],$t,1800),
'legacy session'=>session_expired(['uid'=>1,'last'=>$t-5],$t,1800),
'binding stable'=>hash_equals(session_binding('hash-a'),session_binding('hash-a')),
'binding changes'=>!hash_equals(session_binding('hash-a'),session_binding('hash-b')),
]; foreach($tests as $name=>$ok) echo ($ok?'PASS':'FAIL')." $name\n"; echo count(array_filter($tests)).'/'.count($tests)." checks\n"; exit(in_array(false,$tests,true)?1:0);
