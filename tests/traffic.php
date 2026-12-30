<?php
declare(strict_types=1);
use App\Models\Traffic;
require __DIR__.'/bootstrap.php';
require 'app/Models/Traffic.php';
db()->query('CREATE TEMPORARY TABLE traffic_sessions (
    id CHAR(32) PRIMARY KEY, started_at DATETIME, last_seen DATETIME, source VARCHAR(12), device VARCHAR(12),
    views INT, stage INT, converted INT, whatsapp INT)');
foreach (['pageview','service','work','brief','accepted','accepted','whatsapp','whatsapp'] as $event) {
    Traffic::save('one','search','mobile',$event);
}
foreach (['pageview','brief','service','work','accepted'] as $event) {
    Traffic::save('two','social','desktop',$event);
}
Traffic::save('three','search','desktop','pageview');
$report = Traffic::report(7,'','');
check(count($report['daysList']) === 7 && $report['totals']['sessions'] === 3, 'Seven day series with three sessions');
check($report['totals']['inquiries'] === 2 && $report['totals']['completed'] === 1, 'Count direct and ordered conversions separately');
check($report['totals']['whatsapp'] === 1, 'Do not double count outbound clicks');
check(Traffic::report(14,'search','mobile')['totals']['sessions'] === 1,'Apply source and device together');
check(Traffic::report(30,'social','tablet')['totals']['sessions'] === 0,'Empty cohort reports zero');
check(Traffic::device('Android Tablet')==='tablet','Tablet detection');
check(Traffic::report(7,'search','',true)===['recent'=>2],'Live count respects filters and omits trend queries');
check(array_sum(array_column($report['devices'],'sessions'))===3,'Every session belongs to one device group');
check(Traffic::report(7,'social','')['devices'][0]['device']==='desktop','Apply source selection to the device chart');
$previous=Traffic::report(3,'','',false,new DateTimeImmutable('yesterday'));
check(count($previous['daysList'])===3 && $previous['totals']['sessions']===0,'Custom comparison period excludes sessions after its end date');

use App\Models\TrafficContext;
require 'app/Models/TrafficContext.php';
require 'app/Models/AnalyticsVisit.php';
$consent=['studio_measure'=>'yes'];
check(!TrafficContext::allowed([],[]) && TrafficContext::allowed([],$consent),'Opt in before collecting analytics');
foreach (['HTTP_DNT'=>'1','HTTP_SEC_GPC'=>'1','HTTP_USER_AGENT'=>'WhatsApp/2.0','HTTP_SEC_PURPOSE'=>'prefetch'] as $key=>$value) {
    check(!TrafficContext::allowed([$key=>$value],$consent),"Honor $key");
}
check(TrafficContext::publicEvent('page_view')===TrafficContext::publicEvent('pageview'),'Canonical and old page events share one deduplication key');
foreach (['accepted','inquiry_accepted','purchase_verified','project_won','first_staff_reply','handoff_requested','chat_started'] as $event) {
    check(TrafficContext::publicEvent($event)===null,"Reject public $event");
}
$attrs=TrafficContext::attributes(['HTTP_USER_AGENT'=>'Android Chrome','HTTP_CF_IPCOUNTRY'=>'US'],
    ['campaign'=>'secret','medium'=>'email','source'=>'google'],['studio_seen'=>'1']);
check($attrs['country']==='Unknown' && $attrs['campaign']==='Unknown' && $attrs['returning']===1
    && $attrs['browser']==='Chrome' && $attrs['os']==='Android','Coarse browser, no trusted location or raw campaign');
check(App\Models\AnalyticsVisit::normalize('/portfolio/private?email=secret')==='/portfolio/detail','No query strings or slugs');
TrafficContext::ensure();
$ddl=db()->fetchOne('SHOW CREATE TABLE traffic_context')['Create Table'];
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE',$ddl));
TrafficContext::save('one','pageview','/work',['source'=>'google']);
TrafficContext::save('one','pageview','/contact',['source'=>'bing']);
TrafficContext::save('one','service','/contact',['service'=>'web']);
TrafficContext::save('one','service','/contact',['service'=>'brand']);
$context=db()->fetchOne("SELECT * FROM traffic_context WHERE sid='one'");
check($context['landing']==='/work' && $context['exit_page']==='/contact' && $context['channel']==='google'
    && $context['service_key']==='web','Preserve first touch and update exit');
$detail=Traffic::report(7,'','',false,null,true);
check($detail['daysList'][0]['observed']===0 && $detail['daysList'][6]['observed']===1,'Separate missing days from recorded zero outcomes');
foreach ($detail['groups'] as $key=>$rows) {
    check(array_sum(array_column($rows,'sessions'))===3 && array_sum(array_column($rows,'inquiries'))===2,"Reconcile $key and unknown groups");
}
$filtered=Traffic::report(7,'search','mobile',false,null,true);
check($filtered['groups']['services'][0]['label']==='web' && count($filtered['groups']['services'])===1,'Service conversion uses filtered first-touch cohort');
db()->query("UPDATE traffic_context SET created_at=NOW()-INTERVAL 91 DAY");
db()->query("UPDATE traffic_sessions SET started_at=NOW()-INTERVAL 91 DAY WHERE id='one'");
TrafficContext::prune();
check(!db()->fetchValue('SELECT COUNT(*) FROM traffic_context') && (int)db()->fetchValue('SELECT COUNT(*) FROM traffic_sessions')===2,'Expire stale sessions in isolated tables');
