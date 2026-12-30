<?php
declare(strict_types=1);
use App\Payments\{Stripe,Settings};

require __DIR__.'/bootstrap.php';
require_once 'app/Payments/Gateway.php';
require_once 'app/Payments/Stripe.php';
require_once 'app/Payments/Settings.php';

function reject(callable $fn,int $code,string $title): void {
    try { $fn(); } catch (DomainException $e) { check($e->getCode()===$code,$title); return; }
    throw new RuntimeException($title);
}
function signFixture(string $raw,string $secret,int $offset=0): array {
    $time=time()+$offset;
    return ['stripe-signature'=>"t=$time,v1=".hash_hmac('sha256',$time.'.'.$raw,$secret)];
}
function verifyFixture(string $type,array $object,bool $live=false): array {
    global $keys;
    $raw=json_encode(['livemode'=>$live,'type'=>$type,'data'=>['object'=>$object]],JSON_THROW_ON_ERROR);
    return Stripe::verify($raw,signFixture($raw,$keys['WEBHOOK_SECRET']),$keys,true);
}
$keys=['SECRET_KEY'=>'sk_test_'.bin2hex(random_bytes(18)),'WEBHOOK_SECRET'=>'whsec_'.bin2hex(random_bytes(16))];
check(Settings::providers()['stripe']===Stripe::class,'Register Stripe with the provider allowlist');
reject(fn()=>Stripe::validate($keys,false),409,'Prevent test keys in live mode');
reject(fn()=>Stripe::validate(['SECRET_KEY'=>$keys['SECRET_KEY']],true),409,'Require webhook signing configuration');
$ref='P'.strtoupper(bin2hex(random_bytes(9)));
$order=['reference'=>$ref,'currency'=>'USD','amount'=>345678,'expires'=>time()+2100,'sandbox'=>true,
    'return'=>'https://example.invalid/pay?returned=1'];
$url='https://checkout.stripe.com/c/pay/cs_test_fixture';
$session=['object'=>'checkout.session','id'=>'cs_test_fixture','mode'=>'payment','livemode'=>false,
    'client_reference_id'=>$ref,'metadata'=>['reference'=>$ref,'flow'=>'creatsify_invoice'],
    'amount_total'=>345678,'currency'=>'usd','payment_status'=>'paid','payment_intent'=>'pi_fixture','url'=>$url];
$result=Stripe::checkout($order,$keys,static function($endpoint,$headers,$body) use ($order,$session,$ref) {
    parse_str($body,$payload);
    check($endpoint==='https://api.stripe.com/v1/checkout/sessions' && $payload['mode']==='payment','Use hosted one-time checkout');
    check(in_array('Idempotency-Key: creatsify-'.$ref,$headers,true),'Use one checkout key per reference');
    check($payload['line_items'][0]['price_data']['unit_amount']==='345678' &&
        $payload['line_items'][0]['price_data']['currency']==='usd','Send exact minor units and currency');
    check($payload['client_reference_id']===$ref && $payload['metadata']['reference']===$ref &&
        $payload['payment_intent_data']['metadata']===$payload['metadata'],'Bind checkout and payment metadata to the reference');
    check((int)$payload['expires_at']===$order['expires'] && $payload['success_url']===$order['return']
        && $payload['cancel_url']===$order['return'],'Set checkout expiry and neutral return URLs');
    return $session;
});
check($result===['url'=>$url],'Expose only the approved hosted checkout URL');
reject(fn()=>Stripe::checkout($order,$keys,fn()=>['url'=>'https://example.invalid/']+$session),503,'Reject an unexpected checkout destination');
reject(fn()=>Stripe::checkout($order,$keys,fn()=>['livemode'=>true]+$session),503,'Reject mismatched hosted session mode');
reject(fn()=>Stripe::checkout($order,$keys,fn()=>['amount_total'=>1]+$session),503,'Reject changed hosted amount');
reject(fn()=>Stripe::checkout($order,$keys,fn()=>['currency'=>'gbp']+$session),503,'Reject changed hosted currency');
reject(fn()=>Stripe::checkout(['amount'=>Stripe::MAX_MINOR+1]+$order,$keys,fn()=>[]),422,'Validate processor amount cap');
reject(fn()=>Stripe::checkout(['currency'=>'JPY']+$order,$keys,fn()=>[]),422,'Disable unsupported minor unit conventions');

$complete='checkout.session.completed';
$raw=json_encode(['livemode'=>false,'type'=>$complete,'data'=>['object'=>$session]],JSON_THROW_ON_ERROR);
$secret=$keys['WEBHOOK_SECRET'];
$headers=signFixture($raw,$secret);
reject(fn()=>Stripe::verify($raw,[],$keys,true),400,'Require webhook authentication');
reject(fn()=>Stripe::verify($raw.' ',$headers,$keys,true),400,'Verify the original body before decoding');
reject(fn()=>Stripe::verify($raw,signFixture($raw,$secret,-310),$keys,true),400,'Reject expired webhook timestamp');
reject(fn()=>Stripe::verify($raw,signFixture($raw,$secret,310),$keys,true),400,'Reject future webhook timestamp');
reject(fn()=>Stripe::verify($raw,['stripe-signature'=>$headers['stripe-signature'].',t=10'],$keys,true),400,'Disallow ambiguous timestamp');
reject(fn()=>verifyFixture($complete,$session,true),400,'Reject wrong webhook mode');
reject(fn()=>verifyFixture($complete,['client_reference_id'=>'OTHER']+$session),400,'Reject conflicting checkout reference');
$headers['stripe-signature']='v1='.str_repeat('0',64).','.$headers['stripe-signature'];
$event=Stripe::verify($raw,$headers,$keys,true);
check($event===['id'=>'cs_test_fixture','payment'=>'pi_fixture','reference'=>$ref,'currency'=>'USD',
    'kind'=>'payment','amount'=>345678],'Accept rotated signatures and retain the confirmed payment identity');
check(verifyFixture('checkout.session.async_payment_succeeded',$session)===$event,'Deduplicate delivery variants by checkout ID');
check(!verifyFixture($complete,['payment_status'=>'unpaid']+$session),'Wait for actual settlement');
check(!verifyFixture($complete,['metadata'=>[]]+$session),'Ignore unrelated merchant transactions');
check(verifyFixture('checkout.session.expired',['payment_status'=>'unpaid','payment_intent'=>null]+$session)['kind']==='failed',
    'Record a checkout expiry without a payment intent');
$refund=['object'=>'refund','id'=>'re_fixture','payment_intent'=>'pi_fixture','currency'=>'usd','amount'=>1250,'status'=>'succeeded'];
check(!verifyFixture('refund.created',['status'=>'pending']+$refund),'Ignore pending refunds');
check(!verifyFixture('charge.refunded',$refund),'Never sum cumulative charge notifications');
$confirmed=verifyFixture('refund.created',$refund);
check($confirmed===verifyFixture('refund.updated',$refund) && $confirmed['kind']==='refund' && $confirmed['payment']==='pi_fixture'
    && $confirmed['id']==='re_fixture' && $confirmed['amount']===1250,'Use one refund ID for each confirmed incremental refund');
reject(fn()=>verifyFixture('refund.created',['payment_intent'=>null]+$refund),400,'Require payment identity on refunds');
