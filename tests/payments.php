<?php
declare(strict_types=1);

use App\Payments\{Cycles,Settings,Orders,Settlement};
use App\Models\Billing;

require __DIR__.'/bootstrap.php';
foreach (['Helpers/DeskAccess','Helpers/DeskRows','Models/Role','Models/Proposal','Models/Billing',
    'Payments/Gateway','Payments/Orders','Payments/Settlement','Payments/Settings','Payments/Cycles'] as $file) {
    require_once "app/$file.php";
}
function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>$GLOBALS['role']]; }
function denied(callable $fn,int $status,string $title): void {
    try { $fn(); } catch (DomainException $e) { check($status===$e->getCode(),$title); return; }
    throw new RuntimeException($title);
}
$role='super_admin';
Billing::ensure();
Orders::ensure();
foreach (['crm_clients','billing_invoices','billing_entries','payment_cycles','payment_renewals','payment_events','payment_orders','payment_options'] as $name) {
    db()->query("CREATE TEMPORARY TABLE temp_$name LIKE $name");
    db()->query("ALTER TABLE temp_$name RENAME TO $name");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->insert('roles',['slug'=>'rep','permissions'=>json_encode(['permissions'=>['clients.view','billing.view'],
    'scopes'=>['clients'=>'all','billing'=>'assigned']])]);
db()->insert('crm_clients',['id'=>1,'assigned_to'=>12,'name'=>'Client','email'=>'qa@example.invalid']);
$draft=['title'=>'Design','due_date'=>'2099-01-31','amount'=>'10.10','tax'=>'5','currency'=>'USD'];
$id=Billing::issue(1,$draft+['nonce'=>bin2hex(random_bytes(16))]);
$role='rep';
denied(fn()=>Settings::admin(null),403,'Restrict payment settings to integrations staff');
denied(fn()=>Orders::history($id),404,'Check client assignment before showing events');
denied(fn()=>Orders::manage($id,[]),403,'Require invoice send access');
$role='super_admin';
$defaults=Settings::admin(null);
check($defaults['policy']==='manual' && !Settings::methods($defaults,'USD'),'Default to manual with no enabled payment links');
$manual=['revision'=>0,'policy'=>'manual','instructions'=>'Transfer using your code',
    'channels'=>array_fill_keys(array_keys(Settings::providers()),'off')];
Settings::admin($manual);
denied(fn()=>Settings::admin($manual),409,'Reject stale settings revision');
$link=['action'=>'issue','gateway'=>'transfer','mode'=>'manual','previous'=>0,'amount'=>1061];
denied(fn()=>Orders::manage($id,['amount'=>1000]+$link),409,'Check invoice balance before sending a link');
$token=Orders::manage($id,$link)['token'];
$preview=Orders::checkout($token,false);
check($preview['amount']===1061 && $preview['instructions']===$manual['instructions'] && !isset($preview['email']),'Show limited transfer details');
check(db()->fetchValue('SELECT token_digest FROM payment_orders')===hash('sha256',$token),'Store only a digest of the share token');
denied(fn()=>Orders::manage($id,$link),409,'Prevent stale link replacements');
Orders::manage($id,['action'=>'revoke','previous'=>1]);
denied(fn()=>Orders::checkout($token,false),410,'Reject revoked links');
$token=Orders::manage($id,['previous'=>1]+$link)['token'];
db()->query('UPDATE payment_orders SET expires=0 WHERE id=2');
denied(fn()=>Orders::checkout($token,true),410,'Reject expired links');
$token=Orders::manage($id,['previous'=>2]+$link)['token'];
Settings::admin(['revision'=>1,'policy'=>'inquiry']+$manual);
denied(fn()=>Orders::checkout($token,false),410,'Disable open links in inquiry mode');
denied(fn()=>Orders::manage($id,['previous'=>3]+$link),409,'Reject new links in inquiry mode');
Settings::admin(['revision'=>2]+$manual);
denied(fn()=>Orders::checkout($token,false),410,'Re-enabling transfers never restores old links');
check(Orders::history($id)['links'][0]['state']==='invalidated','Show outdated links in reconciliation');
$token=Orders::manage($id,['previous'=>3]+$link)['token'];
Cycles::change($id,['action'=>'schedule','kind'=>'maintenance','months'=>1,'revision'=>0]);
check(Orders::history($id)['cycle']['next_due']==='2099-02-28','Clamp month end renewals to a valid date');
$renew=Cycles::change($id,['action'=>'renew','revision'=>1])['renewed'];
check(Orders::history($id)['cycle']['next_due']==='2099-03-31','Maintain original renewal anchor');
check(Orders::invoice($renew,false,true)['balance']===1061,'Carry forward tax and balance on renewal');
denied(fn()=>Cycles::change($id,['action'=>'renew','revision'=>1]),409,'Disallow a repeated renewal');
Cycles::change($id,['action'=>'renew','revision'=>2]);
check(!Orders::history($renew)['can_schedule'],'Protect historical renewals against nested subscriptions');
Cycles::change($id,['action'=>'toggle','revision'=>3]);
denied(fn()=>Cycles::change($id,['action'=>'renew','revision'=>4]),409,'Do not issue renewals while paused');
check(Cycles::next('2028-02-29',12,29)==='2029-02-28','Handle yearly leap-day subscriptions');

// Local normalized fixtures exercise settlement independently of any merchant credentials or network.
function started(int $invoice,string $mode,string $ref):array {
    db()->insert('payment_orders',['invoice_id'=>$invoice,'staff_id'=>11,'reference'=>$ref,
        'token_digest'=>hash('sha256',random_bytes(32)),'gateway'=>'fixture','mode'=>$mode,
        'revision'=>3,'amount_minor'=>1061,'currency'=>'USD','state'=>'started','expires'=>time()+1800]);
    return ['id'=>$ref,'reference'=>$ref,'amount'=>1061,'currency'=>'USD','kind'=>'payment'];
}
function mode(string $mode):void {
    db()->query('UPDATE payment_options SET channels=?,policy=? WHERE id=1',[json_encode(['fixture'=>$mode]),'online']);
}
function record(array $event,string $mode='live'):string {
    return Settlement::record('fixture',$mode,$event);
}
$sample=started($id,'sandbox','sandbox_1');
denied(fn()=>record($sample,'sandbox'),403,'Reject callbacks when the adapter is disabled');
mode('sandbox');
check(record($sample,'sandbox')==='simulated','Keep sandbox activity separate');
check(record(['kind'=>'refund','id'=>'refund_test']+$sample,'sandbox')==='simulated','Simulate sandbox refunds');
check(!db()->fetchValue('SELECT COUNT(*) FROM billing_entries'),'Keep simulated funds out of ledger');
mode('live');
$payment=started($id,'live','payment_1');
$refund=['kind'=>'refund','id'=>'refund_1','amount'=>201]+$payment;
denied(fn()=>record($refund),409,'Retry a refund delivered before its payment');
check(record(['amount'=>1000,'id'=>'wrong_total']+$payment)==='review','Hold wrong amount for review');
check(record(['currency'=>'EUR','id'=>'wrong_currency']+$payment)==='review','Hold wrong currency for review');
check(record($payment)==='posted','Post confirmed funds against one invoice');
denied(fn()=>Orders::checkout($token,false),410,'Invalidate a link after a payment changes the balance');
check(record($payment)==='duplicate','Ignore duplicate payments');
denied(fn()=>record(['payment'=>'changed']+$payment),409,'Reject conflicting payment identity');
check(record($refund)==='posted' && record($refund)==='duplicate','Apply each incremental refund once');
check(Orders::invoice($id,false,true)['balance']===201,'Keep partially refunded balance exact');
check(record(['id'=>'over','amount'=>861]+$refund)==='review','Prevent refund above original payment');
check(record(['id'=>'rest','amount'=>860]+$refund)==='posted','Reconcile final refund');
check(Orders::invoice($id,false,true)['balance']===1061,'Restore the original balance after full refund');
denied(fn()=>Orders::checkout($token,false),410,'Do not reactivate a stale link after refund');
check(count(Orders::history($id)['events'])===8,'Persist review and settlement events for staff');
$failed=started($id,'live','payment_2');
check(record(['kind'=>'failed']+$failed)==='failed','Retain failed payment evidence');
check(record(['id'=>'late']+$failed)==='review','Hold late success after terminal failure');
check((int)db()->fetchValue('SELECT COUNT(*) FROM billing_entries')===3,'Only confirmed local fixtures have ledger entries');
