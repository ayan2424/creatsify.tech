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
foreach (['booked','estimate_complete','accepted','inquiry_accepted','purchase_verified','project_won','first_staff_reply','handoff_requested','chat_started'] as $event) {
    check(TrafficContext::publicEvent($event)===null,"Reject public $event");
}
check(!TrafficContext::allowed([],['studio_measure'=>'no']),'Withdrawal stops measurement');
check(TrafficContext::publicEvent('estimate_started')==='estimate_start','Only estimate starts are public');
$attrs=TrafficContext::attributes(['HTTP_USER_AGENT'=>'Android Chrome','HTTP_CF_IPCOUNTRY'=>'US'],
    ['campaign'=>'secret','medium'=>'email','source'=>'google'],['studio_seen'=>'1']);
check($attrs['country']==='Unknown' && $attrs['campaign']==='Unknown' && $attrs['returning']===1
    && $attrs['browser']==='Chrome' && $attrs['os']==='Android','Coarse browser, no trusted location or raw campaign');
check(App\Models\AnalyticsVisit::normalize('/portfolio/private?email=secret')==='/portfolio/detail','No query strings or slugs');
TrafficContext::ensure();
$ddl=db()->fetchOne('SHOW CREATE TABLE traffic_context')['Create Table'];
check(str_contains($ddl,'utf8mb4_unicode_ci'),'Align traffic_context collation with utf8mb4_unicode_ci');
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
foreach (['estimate_start','estimate_start','estimate_complete','estimate_complete','booked','booked'] as $event) {
    TrafficContext::save('one',$event,'/estimate',[]);
}
TrafficContext::save('three','estimate_start','/estimate',[]);
TrafficContext::save('three','checkout','/software',[]);
$journey=Traffic::report(7,'','',false,null,true)['journey'];
check($journey===['starts'=>2,'completions'=>1,'inquiries'=>2,'bookings'=>1],
    'Deduplicate by stage while retaining incomplete, direct inquiry and later booking journeys');
check(Traffic::report(7,'search','desktop',false,null,true)['journey']===
    ['starts'=>1,'completions'=>0,'inquiries'=>0,'bookings'=>0],'Filter incomplete visits without counting checkout clicks');
db()->query("UPDATE traffic_context SET created_at=NOW()-INTERVAL 91 DAY");
db()->query("UPDATE traffic_sessions SET started_at=NOW()-INTERVAL 91 DAY WHERE id='one'");
TrafficContext::prune();
check(!db()->fetchValue('SELECT COUNT(*) FROM traffic_context') && (int)db()->fetchValue('SELECT COUNT(*) FROM traffic_sessions')===2,'Expire stale sessions in isolated tables');

// Verified server outcomes stay separate from visitor attribution and respect role scopes.
function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>$GLOBALS['role']]; }
\App\Controllers\GumroadWebhookController::ensure();
\App\Models\ClientHistory::ensure();
\App\Models\Proposal::ensure();
foreach (['crm_clients','chat_sessions','chat_messages','gumroad_sales','client_purchases','proposal_versions','proposal_reviews'] as $t) {
    db()->query("CREATE TEMPORARY TABLE test_$t LIKE $t");
    db()->query("ALTER TABLE test_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->insert('roles',['slug'=>'assigned_analyst','permissions'=>json_encode([
    'permissions'=>['analytics.view','chat.view','billing.view','proposals.view'],
    'scopes'=>['analytics'=>'all','chat'=>'assigned','billing'=>'assigned','proposals'=>'assigned'],
])]);
db()->insert('crm_clients',['id'=>1,'assigned_to'=>11,'name'=>'Mine','email'=>'mine@example.invalid']);
db()->insert('crm_clients',['id'=>2,'assigned_to'=>22,'name'=>'Other','email'=>'other@example.invalid']);
db()->insert('chat_sessions',['id'=>1,'session_token'=>'tok1','owner_id'=>11]);
db()->insert('chat_sessions',['id'=>2,'session_token'=>'tok2','owner_id'=>22]);
db()->insert('chat_messages',['id'=>1,'session_id'=>1,'sender_type'=>'admin','sender_name'=>'Staff','message'=>'Hi','created_at'=>'2026-04-02 10:00:00']);
db()->insert('chat_messages',['id'=>2,'session_id'=>1,'sender_type'=>'admin','sender_name'=>'Staff','message'=>'Followup','created_at'=>'2026-04-02 11:00:00']);
db()->insert('chat_messages',['id'=>3,'session_id'=>2,'sender_type'=>'admin','sender_name'=>'Staff','message'=>'Other','created_at'=>'2026-04-03 10:00:00']);
db()->insert('gumroad_sales',['sale_id'=>'s1','product_id'=>'p1','project_id'=>1,'amount_minor'=>9900,'currency'=>'USD','revoked'=>0,'created_at'=>'2026-04-02 12:00:00']);
db()->insert('gumroad_sales',['sale_id'=>'s2','product_id'=>'p1','project_id'=>1,'amount_minor'=>9900,'currency'=>'USD','revoked'=>1,'created_at'=>'2026-04-02 12:00:00']);
db()->insert('gumroad_sales',['sale_id'=>'s3','product_id'=>'p1','project_id'=>1,'amount_minor'=>4900,'currency'=>'USD','revoked'=>0,'created_at'=>'2026-04-03 12:00:00']);
db()->insert('client_purchases',['client_id'=>1,'sale_id'=>'s1','staff_id'=>11]);
db()->insert('client_purchases',['client_id'=>2,'sale_id'=>'s3','staff_id'=>11]);
db()->insert('proposal_versions',['id'=>1,'client_id'=>1,'series'=>str_repeat('a',32),'revision'=>1,'author_id'=>11,'title'=>'Won Mine','total_minor'=>250000,'currency'=>'USD','snapshot'=>'{}']);
db()->insert('proposal_versions',['id'=>2,'client_id'=>2,'series'=>str_repeat('b',32),'revision'=>1,'author_id'=>11,'title'=>'Won Other','total_minor'=>150000,'currency'=>'USD','snapshot'=>'{}']);
db()->insert('proposal_versions',['id'=>3,'client_id'=>1,'series'=>str_repeat('c',32),'revision'=>1,'author_id'=>11,'title'=>'Declined','total_minor'=>100000,'currency'=>'USD','snapshot'=>'{}']);
$inWindow=(new DateTimeImmutable('2026-04-02 15:00:00'))->getTimestamp();
$outWindow=(new DateTimeImmutable('2026-03-20 15:00:00'))->getTimestamp();
db()->insert('proposal_reviews',['version_id'=>1,'staff_id'=>11,'token_digest'=>hash('sha256','t1'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'mine@example.invalid','issued'=>$inWindow-60,'expires'=>$inWindow+3600,'state'=>'accepted','closed'=>$inWindow,'verified'=>$inWindow,'signer'=>'Mine']);
db()->insert('proposal_reviews',['version_id'=>2,'staff_id'=>11,'token_digest'=>hash('sha256','t2'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'other@example.invalid','issued'=>$inWindow-60,'expires'=>$inWindow+3600,'state'=>'accepted','closed'=>$inWindow,'verified'=>$inWindow,'signer'=>'Other']);
db()->insert('proposal_reviews',['version_id'=>3,'staff_id'=>11,'token_digest'=>hash('sha256','t3'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'mine@example.invalid','issued'=>$inWindow-60,'expires'=>$inWindow+3600,'state'=>'declined','closed'=>$inWindow,'verified'=>$inWindow,'signer'=>'Mine']);
db()->insert('proposal_reviews',['version_id'=>1,'staff_id'=>11,'token_digest'=>hash('sha256','t4'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'mine@example.invalid','issued'=>$outWindow-60,'expires'=>$outWindow+3600,'state'=>'accepted','closed'=>$outWindow,'verified'=>$outWindow,'signer'=>'Old']);
db()->insert('proposal_reviews',['version_id'=>1,'staff_id'=>11,'token_digest'=>hash('sha256','t5'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'mine@example.invalid','issued'=>$inWindow-60,'expires'=>$inWindow+3600,'state'=>'accepted','closed'=>$inWindow,'verified'=>null,'signer'=>'Unverified']);

$fromDate=new DateTimeImmutable('2026-04-01');
$untilDate=new DateTimeImmutable('2026-04-08');
$GLOBALS['role']='super_admin';
$all=TrafficContext::verifiedOutcomes($fromDate,$untilDate);
check($all===['first_staff_reply'=>2,'purchase_verified'=>2,'project_won'=>2],'Owner receives full verified server outcomes excluding revoked and declined records');
$GLOBALS['role']='assigned_analyst';
$scoped=TrafficContext::verifiedOutcomes($fromDate,$untilDate);
check($scoped===['first_staff_reply'=>1,'purchase_verified'=>1,'project_won'=>1],'Assigned scope restricts verified server outcomes to staff assignments');
$GLOBALS['role']='editor';
check(TrafficContext::verifiedOutcomes($fromDate,$untilDate)===[],'Content editor sees no restricted operational or financial outcomes');
