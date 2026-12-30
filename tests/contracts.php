<?php
declare(strict_types=1);

use App\Models\{Contract, ContractReview, CrmClient, Proposal};
require __DIR__.'/bootstrap.php';
function auth_id(): int { return 17; }
function auth(): array { return ['id'=>17,'role'=>$GLOBALS['role']]; }
function reject(callable $fn,int $status,string $message): void {
    try { $fn(); } catch (DomainException $e) { check($e->getCode()===$status,$message); return; }
    throw new RuntimeException($message);
}
$role='super_admin';
Contract::ensure();
Proposal::ensure();
foreach (['crm_clients','contract_versions','contract_reviews','proposal_reviews','proposal_versions'] as $t) {
    db()->query("CREATE TEMPORARY TABLE copy_$t LIKE $t");
    db()->query("ALTER TABLE copy_$t RENAME TO $t");
}
db()->query("CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)");
db()->insert('roles',['slug'=>'staff','permissions'=>json_encode(['permissions'=>['clients.view','contracts.view'],
    'scopes'=>['clients'=>'all','contracts'=>'assigned']])]);
foreach ([1,2] as $id) db()->insert('crm_clients',['id'=>$id,'name'=>'Local client','assigned_to'=>16+$id,'email'=>'qa@example.invalid']);
$draft=['kind'=>'NDA','title'=>'Confidentiality','terms'=>'Keep all shared material confidential.','renewal'=>date('Y-m-d'),'signature'=>true];
reject(fn()=>Contract::save(1,['renewal'=>'2025-02-29']+$draft),0,'Validate agreement renewal dates');
$first=Contract::save(1,$draft);
$role='staff';
reject(fn()=>Contract::read(2,0),404,'Honor assigned contract visibility');
reject(fn()=>ContractReview::manage(1,$first,'issue',0,1),403,'Separate contract sharing permission');
reject(fn()=>Contract::save(1,$draft),403,'Separate contract creation permission');
$role='super_admin';
function verifyLink(int $version):array {
    $link=ContractReview::manage(1,$version,'issue',0,7);
    $send=static function($email,$code) { $GLOBALS['code']=$code;return $email==='qa@example.invalid'; };
    ContractReview::respond('code',$link,$send);
    $proof=ContractReview::respond('verify',$link+['code'=>$GLOBALS['code']],$send);
    return ['token'=>$link['token'],'proof'=>$proof['proof'],'version'=>$version,'confirmed'=>true,'decision'=>'accepted','name'=>'QA Client'];
}
$input=verifyLink($first);
$second=Contract::save(1,['base'=>$first]+$draft);
reject(fn()=>ContractReview::respond('decide',$input,fn()=>false),410,'Revoke old proofs after amendment');
reject(fn()=>Contract::save(1,['base'=>$first]+$draft),409,'Reject concurrent revisions');
$input=verifyLink($second);
reject(fn()=>ContractReview::respond('decide',$input,fn()=>false),422,'Require explicit signature consent');
reject(fn()=>ContractReview::respond('decide',['version'=>$first,'signature'=>true]+$input,fn()=>false),403,'Bind consent to revision');
ContractReview::respond('decide',['signature'=>true]+$input,fn()=>false);
$record=Contract::read(1,$second);
check($record['review']['signer']==='QA Client' && $record['review']['verified'] && $record['review']['closed'],'Record signer and timestamps');
reject(fn()=>ContractReview::respond('decide',['signature'=>true]+$input,fn()=>false),410,'Reject repeated acceptance');
$next=Contract::save(1,['base'=>$second,'renewal'=>'','signature'=>false]+$draft);
check(Contract::read(1,0)['due'][0]['id']===$second,'Preserve reminders while changes are pending');
check(Contract::read(1,$second)['digest']===$record['digest'],'Preserve evidence across revisions');
$input=verifyLink($next);
ContractReview::respond('decide',$input,fn()=>false);
check(!Contract::read(1,0)['due'],'Retire prior reminders on acceptance');
$another=Contract::save(1,['kind'=>'Maintenance']+$draft);
$input=verifyLink($another);
CrmClient::update(1,['email'=>'change@example.invalid']);
CrmClient::update(1,['email'=>'qa@example.invalid']);
reject(fn()=>ContractReview::respond('decide',$input,fn()=>false),410,'Restoring email does not restore review');
reject(fn()=>CrmClient::delete(1),409,'Retain contract history');
