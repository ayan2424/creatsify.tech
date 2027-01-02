<?php
declare(strict_types=1);

namespace {
    function auth_id(): int { return 11; }
    function auth(): array { return ['id'=>11,'role'=>'super_admin']; }
}

namespace App\Payments {

// Test configuration is isolated from the operator's .env. No provider checkout is started.
function env(string $key,mixed $default=null): mixed {
    return match($key) {
        'APP_URL'=>'https://example.invalid',
        'PAY_STRIPE_LIVE_SECRET_KEY'=>'sk_live_'.str_repeat('fixture',3),
        'PAY_STRIPE_SANDBOX_SECRET_KEY'=>'sk_test_'.str_repeat('fixture',3),
        'PAY_STRIPE_LIVE_WEBHOOK_SECRET','PAY_STRIPE_SANDBOX_WEBHOOK_SECRET'=>'whsec_'.str_repeat('fixture',3),
        default=>$default
    };
}

use App\Models\Billing;

require __DIR__.'/bootstrap.php';
function denied(callable $fn,int $code,string $title): void {
    try { $fn(); } catch (\DomainException $e) { check($e->getCode()===$code,$title); return; }
    throw new \RuntimeException($title);
}
Billing::ensure();
Orders::ensure();
foreach (['crm_clients','service_packages','billing_invoices','billing_entries','payment_cycles','payment_renewals',
    'payment_events','payment_orders','payment_options'] as $name) {
    db()->query("CREATE TEMPORARY TABLE temp_$name LIKE $name");
    db()->query("ALTER TABLE temp_$name RENAME TO $name");
}
db()->insert('crm_clients',['id'=>1,'assigned_to'=>11,'name'=>'Test client','email'=>'qa@example.invalid']);
db()->insert('service_packages',['slug'=>'logo-identity-starter','title'=>'Logo & Identity Starter',
    'price'=>'$149.01','features'=>"Three logo concepts\nVector files",'billing_unit'=>'pack','category_track'=>'design']);
$defaults=Settings::admin(null);
check(!$defaults['pilot'] && !IdentityPilot::current(),'The pilot is disabled on fresh installations');
$pilot=['terms'=>'Cancel before kickoff for a full refund.','card'=>'25.00','banner'=>'10.74','rate'=>'50','approved'=>true];
$settings=['policy'=>'online','revision'=>0,'instructions'=>'Example transfer','authorized'=>true,'pilot'=>$pilot,
    'channels'=>['stripe'=>'live','easypaisa'=>'off','jazzcash'=>'off']];
denied(fn()=>Settings::admin(['pilot'=>['approved'=>false]+$pilot]+$settings),0,'Require merchant sign-off');
denied(fn()=>Settings::admin(['pilot'=>['terms'=>'']+$pilot]+$settings),0,'Require cancellation terms');
denied(fn()=>Settings::admin(['pilot'=>['rate'=>'100']+$pilot]+$settings),0,'Disallow full prepayment');
denied(fn()=>Settings::admin(['channels'=>['stripe'=>'sandbox']+$settings['channels']]+$settings),409,'Sandbox cannot take deposits');
denied(fn()=>Settings::admin(['policy'=>'manual']+$settings),409,'Manual transfer is not a pilot gateway');
Settings::admin($settings);
$offer=IdentityPilot::current();
check(array_column($offer['options'],'deposit')===[7451,8701,7988,9238],'Round each deposit in minor units, including both add-ons');
check(!isset($offer['channels']) && !isset($offer['instructions']) && $offer['terms']===$pilot['terms'],'Expose only public terms and prices');
$request=['pilot'=>$offer['revision'],'variant'=>'3','approved'=>'yes','due_date'=>'2099-12-31',
    'amount'=>'0.01','currency'=>'GBP','nonce'=>bin2hex(random_bytes(16))];
denied(fn()=>Billing::issue(1,['approved'=>'no']+$request),409,'Require recorded client approval');
denied(fn()=>Billing::issue(1,['variant'=>'7']+$request),409,'Reject unknown add-ons');
db()->query("UPDATE service_packages SET price='$199'");
denied(fn()=>Billing::issue(1,$request),409,'Reject changed CMS price on issue');
db()->query("UPDATE service_packages SET price='$149.01',is_active=0");
check(!IdentityPilot::current(),'Unpublished pack hides the pilot');
db()->query('UPDATE service_packages SET is_active=1');
$id=Billing::issue(1,$request);
$invoice=Orders::invoice($id,false,true);
check($invoice['total_minor']===9238 && $invoice['currency']==='USD' &&
    json_decode($invoice['snapshot'],true)['pilot']['total']===18475,'Ignore submitted price and currency and snapshot the order');
$detail=\App\Models\BillingBook::invoice(1,$id);
check($detail['document']['pilot']['terms']===$pilot['terms'],'Keep approved cancellation terms on issued invoices');
check(str_starts_with(\App\Helpers\BillingPdf::render($detail),'%PDF-'),'Render the agreement with the deposit invoice');
denied(fn()=>Billing::issue(1,$request),409,'Do not issue a second deposit on retry');
check(!Orders::history($id)['can_schedule'],'A deposit is never a recurring invoice');
$link=['action'=>'issue','previous'=>0,'amount'=>9238,'gateway'=>'stripe','mode'=>'live'];
denied(fn()=>Orders::manage($id,['gateway'=>'transfer','mode'=>'manual']+$link),409,'Block alternate channels for deposits');
$token=Orders::manage($id,$link)['token'];
check(Orders::checkout($token,false)['amount']===9238,'Only preview the verified deposit link');
Settings::admin(['pilot'=>null,'revision'=>1]+$settings);
denied(fn()=>Orders::checkout($token,false),410,'Disable pending links with pilot switch');
denied(fn()=>Orders::manage($id,['previous'=>1]+$link),409,'Disable replacement links while pilot is off');

// Exercise the settlement boundary with a simulated historical sandbox order only.
Settings::admin(['revision'=>2,'pilot'=>null,'channels'=>['stripe'=>'sandbox']+$settings['channels']]+$settings);
db()->query("UPDATE payment_orders SET mode='sandbox',state='started'");
$event=['id'=>'test_payment','kind'=>'payment','reference'=>db()->fetchValue('SELECT reference FROM payment_orders'),
    'currency'=>'USD','amount'=>9238];
$refund=['id'=>'test_refund','kind'=>'refund','payment'=>'test_payment']+$event;
check(Settlement::record('stripe','sandbox',$event)==='simulated','Record a simulated deposit');
check(Settlement::record('stripe','sandbox',$refund)==='simulated' &&
    Settlement::record('stripe','sandbox',$refund)==='duplicate','Ignore duplicate sandbox refund');
check(count(Orders::history($id)['events'])===2 && !db()->fetchValue('SELECT COUNT(*) FROM billing_entries')
    && Orders::invoice($id,false,true)['balance']===9238,'Reconcile two sandbox events without changing the invoice ledger');
}
