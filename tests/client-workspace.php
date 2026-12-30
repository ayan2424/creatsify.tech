<?php
declare(strict_types=1);
use App\Models\ClientWorkspace as Workspace;

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/ClientWorkspace'] as $file) require "$file.php";
function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $call, int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {check($e->getCode()===$code,$title);return;}
    throw new RuntimeException($title);
}
$role='super_admin';
Workspace::ensure();
\App\Models\Billing::ensure();
\App\Models\Contract::ensure();
\App\Models\Proposal::ensure();
\App\Models\Delivery::ensure();
\App\Models\ClientHistory::ensure();
\App\Controllers\GumroadWebhookController::ensure();
foreach (['billing_invoices','billing_entries','contract_versions','contract_reviews','proposal_versions','proposal_reviews',
    'delivery_files','gumroad_sales','client_purchases','crm_contacts','crm_clients','inquiries','crm_notes','crm_tickets','agency_projects','agency_project_tasks'] as $t) {
    // Create isolated tables without parent constraints or data.
    db()->query("CREATE TEMPORARY TABLE tmp_client_$t LIKE $t");
    db()->query("ALTER TABLE tmp_client_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->query("INSERT INTO roles VALUES ('rep',?),('reader',?)",[
    json_encode(['permissions'=>['clients.view','clients.edit','tickets.view','notes.view','notes.create','inquiries.view'],
        'scopes'=>array_fill_keys(['clients','tickets','notes','inquiries'],'assigned')]),
    json_encode(['permissions'=>['clients.view'],'scopes'=>['clients'=>'all']])]);
foreach ([1,2] as $id) {
    db()->insert('crm_clients',['id'=>$id,'name'=>'Sample','assigned_to'=>10+$id,'email'=>'main@example.invalid','inquiry_id'=>2]);
    db()->insert('inquiries',['id'=>$id,'name'=>'Private lead','owner_id'=>10+$id,'email'=>'main@example.invalid','message'=>'Hello']);
    db()->insert('crm_tickets',['client_id'=>1,'assigned_to'=>10+$id,'ticket_number'=>"T$id",'client_name'=>'Sample','client_email'=>'main@example.invalid','subject'=>"Ticket $id",'description'=>'Details']);
    db()->insert('agency_projects',['id'=>$id,'client_id'=>$id,'project_code'=>"P$id",'title'=>"Project $id"]);
    db()->insert('agency_project_tasks',['agency_project_id'=>$id,'title'=>"Task $id"]);
}
for ($i=0;$i<12;$i++) {
    db()->insert('crm_notes',['client_id'=>1,'user_id'=>11,'author_name'=>'Staff','title'=>"Staff $i",'content'=>'Private',
        'type'=>$i===0?'meeting':'note']);
}
$view=Workspace::activity(1);
check($view['total']===17 && $view['counts']['tasks']===1 && $view['counts']['meetings']===1,'Count explicit links, tasks, support and meetings once');
check(count($view['events'])===10 && count(Workspace::activity(1,'',2)['events'])===7,'Page activity across record types');
check(Workspace::activity(1,'inquiries')['events'][0]['id']===2,'Only include linked inquiry, never match by email');
$account=Workspace::activity(1);
check(!$account['lifetime']['values'],'Ignore deal estimates in lifetime value');
$invoice=['client_id'=>1,'title'=>'Site','currency'=>'USD','total_minor'=>12500,'paid_minor'=>7000,'credit_minor'=>1000,
    'due_date'=>'2030-06-30','snapshot'=>'{}','created_by'=>11];
foreach (['USD','PKR'] as $code) {
    $i=db()->insert('billing_invoices',['currency'=>$code,'nonce'=>bin2hex(random_bytes(16))]+$invoice);
    foreach (['payment'=>8000,'refund'=>1000,'credit'=>1000,'expense'=>500] as $kind=>$amount) {
        db()->insert('billing_entries',['invoice_id'=>$i,'kind'=>$kind,'amount_minor'=>$amount,'provider'=>0,
            'reference'=>'Local test','dedupe'=>bin2hex(random_bytes(32))]);
    }
}
db()->insert('billing_invoices',['client_id'=>2,'nonce'=>bin2hex(random_bytes(16))]+$invoice);
db()->insert('delivery_files',['project_id'=>1,'user_id'=>11,'series'=>bin2hex(random_bytes(16)),'revision'=>1,
    'bytes'=>1,'content'=>'a','digest'=>hash('sha256','a'),'name'=>'Proof.pdf']);
$v=\App\Models\Proposal::save(1,['title'=>'Design','currency'=>'USD','scope'=>'Plan','lines'=>[['description'=>'Plan','qty'=>1,'price'=>'10']]]);
\App\Models\Contract::save(1,['title'=>'Delivery','kind'=>'Scope','terms'=>'Handover']);
$view=Workspace::activity(1);
check($view['counts']['files']===1 && $view['counts']['contracts']===1 && $view['counts']['proposals']===1,'Show private files and agreement history');
check($view['counts']['invoices']===2 && $view['counts']['payments']===6,'Scope invoices, refunds and credits and exclude expense notes');
check($view['lifetime']['values']===[['currency'=>'PKR','amount'=>'70.00'],['currency'=>'USD','amount'=>'70.00']],'Separate net amounts by currency without credits');
$sale=['id'=>'verified_1','price'=>2999,'currency'=>'usd','product_id'=>'license','email'=>'main@example.invalid'];
$lookup=fn()=>$sale;
denied(fn()=>\App\Models\ClientHistory::link(1,'verified_1',$lookup),409,'Reject unknown purchase');
db()->insert('gumroad_sales',['sale_id'=>'verified_1','product_id'=>'license','amount_minor'=>2999,'currency'=>'USD','project_id'=>1,'revoked'=>0]);
denied(fn()=>\App\Models\ClientHistory::link(1,'verified_1',fn()=>['email'=>'other@example.invalid']+$sale),409,'Reject mismatched verified buyer');
\App\Models\ClientHistory::link(1,'verified_1',$lookup);
denied(fn()=>\App\Models\ClientHistory::link(2,'verified_1',$lookup),409,'Prevent double attribution even with shared mailbox');
check(Workspace::activity(1)['lifetime']['values'][1]['amount']==='99.99','Add server-confirmed software purchase once');
db()->query('UPDATE gumroad_sales SET revoked=1');
check(Workspace::activity(1)['lifetime']['values'][1]['amount']==='70.00','Exclude refunded software');
db()->insert('roles',['slug'=>'limited','permissions'=>json_encode(['permissions'=>['clients.view','billing.view','contracts.view','proposals.view'],
    'scopes'=>['clients'=>'all','billing'=>'assigned','contracts'=>'assigned','proposals'=>'assigned']])]);
$role='limited';
check(Workspace::activity(2)['lifetime']===null && Workspace::activity(2)['counts']===[],'Hide unauthorized amounts, counts and versions');
denied(fn()=>\App\Models\ClientHistory::link(1,'verified_1',$lookup),403,'Require edit access before seller lookup');
$role='reader';
check(Workspace::activity(1)['counts']===[] && !Workspace::notesAllowed(['assigned_to'=>11]),'Withhold private notes, activity and counts');
$contact=['name'=>'Ali','email'=>'ali@example.invalid'];
denied(fn()=>Workspace::contact(1,$contact),403,'Deny read-only contact edits');
$role='rep';
denied(fn()=>Workspace::activity(2),404,'Deny unassigned client');
denied(fn()=>Workspace::contact(2,$contact),404,'Deny contact creation on unassigned client');
$view=Workspace::activity(1);
check($view['total']===13 && $view['canLog'] && $view['counts']['tickets']===1 && !$view['counts']['inquiries']
    && !isset($view['counts']['tasks']),'Scope each activity type independently');
denied(fn()=>Workspace::contact(1,['email'=>'malformed']+$contact),0,'Reject invalid email');
Workspace::contact(1,$contact);
denied(fn()=>Workspace::contact(1,$contact),409,'Prevent duplicate addresses');
$edit=['contact'=>Workspace::activity(1)['contacts'][0]['id'],'revision'=>0,'name'=>'Revised']+$contact;
Workspace::contact(1,$edit);
denied(fn()=>Workspace::contact(1,$edit),409,'Reject stale contact');
denied(fn()=>Workspace::contact(1,$edit,true),403,'Require contact deletion permission');
$role='super_admin';
$edit['revision']=1;
denied(fn()=>Workspace::contact(2,$edit,true),409,'Require contact to belong to the requested client');
Workspace::contact(1,$edit,true);
check(!Workspace::activity(1)['contacts'],'Remove only the selected contact');
