<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Portal\Support;
use App\Models\{CrmTicket,DeliveryFiles};
Support::ensure();
function rejected(callable $fn,string $name): void {
    try { $fn(); } catch(DomainException) {check(true,$name);return;}
    throw new RuntimeException($name);
}
function user(): array {
    $email=bin2hex(random_bytes(8)).'@example.invalid';
    return ['id'=>0,'name'=>'Test','email'=>$email,'client_id'=>(int)db()->insert('crm_clients',['name'=>'Test','email'=>$email])];
}
$a=user();$b=user();$id=$a['client_id'];$other=$b['client_id'];
$slots=[];
try {
    $start=(intdiv(time(),1800)+random_int(500,9000))*1800;
    foreach ([$start,$start+1800,$start+3600] as $s) {
        Support::slots(['kind'=>'publish','starts'=>$s]);
        $slots[]=$s;
    }
    rejected(fn()=>Support::slots(['kind'=>'publish','starts'=>$start]),'Duplicate availability rejected');
    Support::book($id,['topic'=>'Project call','starts'=>$start]);
    rejected(fn()=>Support::book($other,['topic'=>'Another call','starts'=>$start]),'Booking collision rejected');
    rejected(fn()=>Support::book($other,['previous'=>$start,'revision'=>1]),'Cannot cancel another client meeting');
    Support::book($other,['topic'=>'Another call','starts'=>$start+1800]);
    $change=['previous'=>$start,'revision'=>1];
    rejected(fn()=>Support::book($id,$change+['starts'=>$start+1800]),'Reschedule collision rejected');
    check(Support::meetings($id)[0]['starts']==$start,'Failed move preserves original booking');
    Support::book($id,$change+['starts'=>$start+3600]);
    check(Support::meetings($id)[0]['starts']==$start+3600,'Move confirmed in UTC');
    Support::book($id,['previous'=>$start+3600,'revision'=>1]);
    check(!Support::meetings($id) && count(Support::inbox($a,1)['alerts'])===4,'Cancellation frees slot and notifies client');
    $ticket=Support::write($a,['kind'=>'new','subject'=>'Support test','body'=>'Please help','priority'=>'high'],null);
    $file=(int)db()->insert('portal_attachments',['ticket_id'=>$ticket,'client_id'=>$id]+DeliveryFiles::validate('notes.txt','Sample document'));
    check(Support::attachment($file,$id)['content']==='Sample document','Private attachment bytes');
    rejected(fn()=>Support::attachment($file,$other),'Cross-client attachment rejected');
    rejected(fn()=>Support::write($b,['ticket'=>$ticket,'kind'=>'reply','body'=>'Test'],null),'Cannot reply to another client');
    CrmTicket::addReply(['ticket_id'=>$ticket,'author_name'=>'Staff','message'=>'Internal note','is_internal_note'=>1]);
    CrmTicket::addReply(['ticket_id'=>$ticket,'author_name'=>'Staff','message'=>'Public response','is_internal_note'=>0]);
    check(count(Support::ticket($id,$ticket)['messages'])===1 && count(Support::inbox($a,1)['replies'])===1,'No internal notes or alerts');
    db()->query("UPDATE crm_tickets SET status='resolved' WHERE id=?",[$ticket]);
    $rating=['ticket'=>$ticket,'kind'=>'feedback','rating'=>5];
    Support::write($a,$rating,null);
    rejected(fn()=>Support::write($a,$rating,null),'Rating submitted once');
} finally {
    if (isset($ticket)) CrmTicket::delete($ticket);
    foreach ($slots as $s) db()->query('DELETE FROM portal_slots WHERE starts=?',[$s]);
    db()->query('DELETE FROM crm_clients WHERE id IN (?,?)',[$id,$other]);
}
