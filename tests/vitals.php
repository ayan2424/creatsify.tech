<?php
declare(strict_types=1);
use App\Models\WebVitals;
require __DIR__.'/bootstrap.php';
WebVitals::ensure(true);
$yes=['studio_measure'=>'yes'];
WebVitals::record('LCP',35,[],[]);
WebVitals::record('LCP',35,['HTTP_SEC_GPC'=>'1'],$yes);
WebVitals::record('LCP',-1,[],$yes);
WebVitals::record('foo',1,[],$yes);
check(!WebVitals::report(),'Ignore unconsented, blocked and invalid vitals');
foreach ([500,2000,2499,6000] as $v) WebVitals::record('LCP',$v,[],$yes);
WebVitals::record('CLS',.095,['HTTP_USER_AGENT'=>'Mobile'],$yes);
$r=WebVitals::report();
check($r['desktop.LCP']===['samples'=>4,'p75_upper_bound'=>2500] && $r['mobile.CLS']['samples']===1,'Nearest rank and device isolation');
db()->query('UPDATE web_vitals SET day_utc=UTC_DATE()-INTERVAL 28 DAY');
WebVitals::prune();
check(!db()->fetchValue('SELECT COUNT(*) FROM web_vitals'),'Expire 28 day histograms');
