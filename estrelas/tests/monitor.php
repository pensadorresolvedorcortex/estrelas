<?php
require __DIR__.'/../app/monitor.php';
$tests=[
 'visible label'=>monitor_visibility('visible')==='Visível (observação manual)',
 'absent not deletion'=>monitor_visibility('absent')==='Não localizada (observação manual)',
 'unknown label'=>monitor_visibility('unknown')==='Inconclusiva',
 'unverified default'=>monitor_visibility('')==='Não verificada',
 'open to submitted'=>monitor_transition('open','submitted'),
 'open to resolved'=>monitor_transition('open','resolved'),
 'submitted to resolved'=>monitor_transition('submitted','resolved'),
 'resolved to open'=>monitor_transition('resolved','open'),
 'no direct resolved to submitted'=>!monitor_transition('resolved','submitted'),
 'no invalid transition'=>!monitor_transition('bad','open'),
 'no same state'=>!monitor_transition('open','open'),
 'unknown incident status'=>monitor_status('')==='Sem incidente',
];
foreach($tests as $n=>$ok){echo ($ok?'PASS ':'FAIL ').$n."\n";if(!$ok)exit(1);}echo count($tests).'/'.count($tests)." monitor checks\n";
