<?php
declare(strict_types=1);
use App\Models\{LeadPipeline as Leads,Inquiry};
use App\Helpers\DeskRows;

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/Inquiry','app/Models/DeskPage','app/Models/LeadPipeline'] as $file) require "$file.php";
function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $call, int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {check($e->getCode()===$code,$title);return;}
    throw new RuntimeException($title);
}
$role='super_admin';
Leads::ensure();
foreach (['inquiries','users','inquiry_history','lead_settings','lead_details','lead_links','crm_clients'] as $t) {
    $ddl=db()->fetchOne("SHOW CREATE TABLE $t")['Create Table'];
    db()->query(preg_replace('/^CREATE TABLE/','CREATE TEMPORARY TABLE',$ddl));
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
db()->query("INSERT INTO roles VALUES ('sales',?),('reader',?)",[
    json_encode(['permissions'=>['inquiries.view','inquiries.edit'],'scopes'=>['inquiries'=>'assigned']]),
    json_encode(['permissions'=>['inquiries.view'],'scopes'=>['inquiries'=>'all']])]);
foreach (range(1,15) as $id) Inquiry::create(['id'=>$id,'owner_id'=>$id===1?11:12,'name'=>"Contact $id",'email'=>'same@example.invalid','message'=>'Example']);
$input=['id'=>1,'revision'=>0,'source'=>'Referral','stage'=>'proposal','estimated_value'=>'650.07','currency'=>'USD','probability'=>70,'score'=>80,'follow_up'=>'2025-10-12'];
check(count(Leads::board('','',1,false)['leads'])===12 && count(Leads::board('','new',2,false)['leads'])===3,'Paginate each pipeline stage');
db()->query("UPDATE inquiries SET project_type='Web',timeline='Next month' WHERE id=1");
$lead=Leads::board('Contact 1','new',1,false)['leads'];
$lead=array_column($lead,null,'id')[1];
check((int)$lead['brief_score']===70 && $lead['score']===null && str_contains($lead['brief_summary'],'Budget open'),'Missing budget leaves manual score unset');
db()->query("UPDATE inquiries SET budget='USD 25' WHERE id=1");
$role='reader';
denied(fn()=>Leads::save($input),403,'Reject read-only stage changes');
$role='sales';
check(count(Leads::board('Contact','',1,false)['leads'])===1,'Scope board and search to assigned inquiries');
denied(fn()=>Leads::save(['id'=>2]+$input),403,'Lock and verify lead owner');
denied(fn()=>Leads::save(['owner_id'=>0]+$input),403,'Require assignment grant');
denied(fn()=>Leads::save(['stage'=>'lost']+$input),0,'Lost requires a reason');
denied(fn()=>Leads::save(['estimated_value'=>'1.001']+$input),0,'Reject excess precision');
Leads::save($input);
$lead=Leads::board('','',1,false)['leads'][0];
check((int)$lead['brief_score']===100 && (int)$lead['score']===80,'Manual score overrides suggested completeness');
db()->query("UPDATE inquiries SET status='converted' WHERE id=1");
check(Leads::board('','',1,false)['leads'][0]['brief_score']===null,'Stop suggestions after conversion');
db()->query("UPDATE inquiries SET status='new' WHERE id=1");

denied(fn()=>Leads::save($input),409,'Reject stale lead revision');
$rows=(new DeskRows('pipeline',['facet'=>'proposal']))->rows(12);
check(count($rows)===1 && $rows[0]['estimated_value']==='650.07' && count(Leads::board('','',1,true)['leads'])===1,'Table, board and reminders agree');
denied(fn()=>Leads::review(1),403,'Restrict duplicate review');
$role='super_admin';
$settings=Leads::settings();
$settings['labels']['proposal']='Quote';
Leads::configure($settings);
denied(fn()=>Leads::configure($settings),409,'Reject stale configuration');
Leads::save(['id'=>2]+$input);
$merge=['id'=>1,'revision'=>1,'duplicate'=>2,'duplicate_revision'=>1,'confirmed'=>true];
denied(fn()=>Leads::merge(['duplicate_revision'=>0]+$merge),409,'Reject merge after duplicate changed');
Leads::merge($merge);
check(count(Leads::timeline(1))===4 && !Inquiry::findById(2),'Combine history without deleting the original');
$role='sales';
check(count(Leads::timeline(1))===2,'Keep out-of-scope history private');
$role='super_admin';
check(Inquiry::change(2,2,'restore','',11)==='changed' && count(Leads::timeline(1))===2,'Restoring duplicate separates timelines');
