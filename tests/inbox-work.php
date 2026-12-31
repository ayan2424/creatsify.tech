<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\{InboxWork,RecordInbox};
function auth_id(): int {return $GLOBALS['actor'];}
function auth(): array {return ['id'=>auth_id(),'role'=>$GLOBALS['role']];}
InboxWork::ensure();
foreach (['roles','users','inbox_work','inbox_presence','inbox_history','crm_tickets','crm_ticket_replies'] as $table) {
    db()->query("CREATE TEMPORARY TABLE tmp_$table LIKE $table");
    db()->query("ALTER TABLE tmp_$table RENAME TO $table");
}
$actor=11;$role='admin';
foreach([11,12] as $n) db()->insert('users',['id'=>$n,'name'=>'Agent '.$n,'email'=>$n.'@example.invalid','password'=>'disabled','role'=>'admin','status'=>'active']);
db()->insert('crm_tickets',['id'=>123,'ticket_number'=>'T-123','client_name'=>'QA','subject'=>'Handoff','description'=>'Help','client_email'=>'sample@example.invalid']);
function change(string $action,int $revision,int $previous=0,string $value=''): array {
    return InboxWork::detail('tickets','123',compact('action','revision','previous','value'));
}
check(change('presence',0,0,'available')['presence']==='available','Track availability');
check(change('claim',0)['owner']==11,'Claim unassigned work');
$actor=12;
try{ change('claim',0); throw new RuntimeException('Stale claim'); }
catch(DomainException $e){check($e->getCode()===409,'Second claim using same revision rejected');}
$actor=11;
check(change('transfer',1,11,'12')['owner']==12,'Transfer to eligible teammate');
$actor=12;
change('note',2,12,'Private context');
check(!str_contains(json_encode(RecordInbox::feed('tickets',123,0)),'Private context'),'Private note separate from messages');
check(change('archive',3)['resolution']['done'],'Archive stops resolution clock');
check(!change('restore',4)['resolution']['done'],'Restoring restarts monitoring');
check(!change('release',5,12)['owner'],'Release to pool');
check(!change('read',6)['flag'] && change('unread',7)['flag'],'Explicit read and unread share the database clock');
$role='editor';
try {InboxWork::detail('tickets','123');throw new RuntimeException('Notes leaked');}
catch(DomainException $e){check($e->getCode()===403,'Other modules cannot see private history');}
