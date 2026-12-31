<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require 'core/Request.php';
require 'core/Response.php';
use App\Controllers\Api\DeskSettingsController;
use App\Models\{InboxChannels as Controls,InboxDispatch};
function auth_id(): int {return 10;}
function has_role(string ...$roles): bool {return false;}
function audit_log(...$args): void {$GLOBALS['log'][]=$args;}
function setting(string $name,mixed $default=null): mixed {return in_array($name,['smtp_pass','wa_verify_token','sms_pak_api_key','sms_twilio_token','wa_access_token'],true)?'do-not-export':$default;}
$controller=new DeskSettingsController();
check($controller->control(new Core\Request(),'email')->getStatusCode()===403 && $controller->health(new Core\Request())->getStatusCode()===403,'Non-owner cannot read health or change policy');
check(!str_contains(json_encode(DeskSettingsController::form()),'do-not-export'),'Sender secret values never returned');
InboxDispatch::ensure();
foreach (['inbox_channels','inbox_dispatch','inbox_suppression'] as $table) {
    db()->query("CREATE TEMPORARY TABLE tmp_$table LIKE $table");
    db()->query("ALTER TABLE tmp_$table RENAME TO $table");
}
function guard(string $mode,int $quota=1): void {
    Controls::change('sms',['action'=>'save','mode'=>$mode,'quota'=>$quota]);
}
function attempt(int $status): void {
    try {
        InboxDispatch::run('sms','15550000001',str_repeat('X',161),bin2hex(random_bytes(16)),fn()=>['success'=>false]);
        throw new RuntimeException('Expected rejection');
    } catch (DomainException $e) {check($e->getCode()===$status,'Dispatch guard '.$status);}
}
foreach (['paused','disabled','sandbox'] as $mode) {
    guard($mode);
    attempt(409);
}
check(Controls::change('sms',['action'=>'test'])==='Simulation passed','Sandbox has a local check');
guard('live');
attempt(429);
guard('live',2);
attempt(502);
$row=Controls::health()['sms'];
check($row['used']==2 && count($row['holds'])===1 && !str_contains(json_encode($row),'15550000001'),'Pending units reserved and recipient masked');
$action=['action'=>'failed','id'=>$row['holds'][0]['id']];
Controls::change('sms',$action);
check(Controls::health()['sms']['used']==0 && count($log)===7,'Provider rejection releases quota with audit trail');
try {Controls::change('sms',$action);throw new RuntimeException('Duplicate reconciliation');}
catch(DomainException $e){check($e->getCode()===409,'Reconciliation cannot be applied twice');}
