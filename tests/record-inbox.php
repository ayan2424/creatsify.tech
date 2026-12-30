<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\RecordInbox;
function auth_id(): int {return 17;}
function auth(): array {return ['role'=>'record_inbox','id'=>17,'name'=>'Studio'];}
foreach(['roles','crm_tickets','crm_ticket_replies','inquiries'] as $table){
    db()->query("CREATE TEMPORARY TABLE tmp_$table LIKE $table");
    db()->query("ALTER TABLE tmp_$table RENAME TO $table");
}
db()->insert('roles',['slug'=>'record_inbox','name'=>'QA','permissions'=>json_encode(['permissions'=>['tickets.view','tickets.send','inquiries.view'],'scopes'=>['tickets'=>'assigned','inquiries'=>'assigned']])]);
foreach([17,18] as $id){
    db()->insert('crm_tickets',['id'=>$id,'ticket_number'=>'T'.$id,'subject'=>'Brief','assigned_to'=>$id,'client_name'=>'Sample','client_email'=>'test@example.invalid','description'=>'Request']);
    db()->insert('inquiries',['name'=>'Demo','owner_id'=>$id,'email'=>'test@example.invalid','message'=>'Help']);
}
db()->insert('crm_ticket_replies',['ticket_id'=>17,'author_name'=>'Staff','message'=>'Private','is_internal_note'=>1]);
foreach(['tickets','email'] as $channel) check(count(db()->fetchAll(RecordInbox::query($channel)))===1,'Assignment scope for '.$channel);
try { RecordInbox::feed('tickets',18,0);throw new RuntimeException('Cross-scope access'); } catch(DomainException $e){check($e->getCode()===403,'Deny guessed thread');}
check(!str_contains(json_encode(RecordInbox::feed('tickets',17,0)),'Private'),'Keep private notes out of threads');
