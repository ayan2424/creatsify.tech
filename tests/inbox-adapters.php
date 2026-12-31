<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Controllers\Api\InboxRelayController as Relay;
use App\Models\{InboxDispatch as Ledger,RecordInbox,WhatsAppEvents,SmsMessage};
function auth_id(): int {return 14;}
Ledger::ensure();
App\Models\StudioJobs::ensure(true);
RecordInbox::ensure('email');
SmsMessage::ensure();
db()->query('CREATE TEMPORARY TABLE whatsapp_events (message_id VARBINARY(150),event_type VARCHAR(12),occurred_at DATETIME,PRIMARY KEY(message_id,event_type))');
foreach (['inbox_channels','inbox_dispatch','inbox_email','sms_preferences','sms_messages','whatsapp_messages'] as $table) {
    db()->query("CREATE TEMPORARY TABLE tmp_$table LIKE $table");
    db()->query("ALTER TABLE tmp_$table RENAME TO $table");
}
db()->query('CREATE TEMPORARY TABLE inquiries(id INT,email VARCHAR(120),archived_at DATETIME)');
db()->query("INSERT INTO inquiries(id,email) VALUES (1,'a@example.invalid')");
$secret=random_bytes(32);
$stamp=(string)time();
$mac=hash_hmac('sha256',$stamp.'.{}',$secret);
check(Relay::valid($secret,$stamp,'{}',$mac) && !Relay::valid($secret,$stamp,'[]',$mac) && !Relay::valid('',$stamp,'{}',$mac),'Accept only signed relay bodies');
$event=['type'=>'email','id'=>'E1','email'=>'a@example.invalid','message'=>'Hi','inquiry'=>1];
Relay::apply($event);
Relay::apply($event);
Relay::apply(['email'=>'other@example.invalid','id'=>'E2']+$event);
check(db()->fetchValue('SELECT COUNT(*) FROM inbox_email')==1,'Deduplicate replies and reject unrelated addresses');
Relay::apply(['type'=>'sms','id'=>'S1','phone'=>'+15550000001','message'=>'STOP']);
check(SmsMessage::blocked('+15550000001'),'Regional opt-out');
check(Ledger::segments(str_repeat('A',160))===1 && Ledger::segments(str_repeat('^',81))===2 && Ledger::segments(str_repeat('🙂',36))===2,'Count extension characters and surrogate pairs');
$phone='15550000001';
foreach ([['Hello',90000,false,false],['STOP',60,true,true],['START',500,true,true],['START',5,true,false]] as $i=>[$body,$age,$open,$blocked]) {
    WhatsAppEvents::receive(['entry'=>[['changes'=>[['value'=>['messages'=>[['from'=>$phone,'timestamp'=>time()-$age,'id'=>'x'.$i,'text'=>['body'=>$body]]]]]]]]],'');
    $policy=WhatsAppEvents::policy($phone);
    check($policy===['windowOpen'=>$open,'blocked'=>$blocked],'WhatsApp event time and consent '.$i);
}
$calls=0;
$submit=function() use (&$calls){++$calls;return ['success'=>true];};
$key=bin2hex(random_bytes(16));
for ($i=0;$i<2;$i++) Ledger::run('sms',$phone,'Hi',$key,$submit);
check($calls===1,'Duplicate acknowledged send does not submit twice');
Relay::apply(['type'=>'complaint']+$event);
foreach ([['sms',$phone,502],['sms',$phone,409],['email',$event['email'],409]] as [$channel,$to,$status]) {
    try {Ledger::run($channel,$to,'Hello',bin2hex(random_bytes(16)),fn()=>['success'=>false]);throw new RuntimeException('Expected blocked send');}
    catch(DomainException $e){check($e->getCode()===$status,"Protect $channel delivery $status");}
}
