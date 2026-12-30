<?php
declare(strict_types=1);
use App\Payments\JazzCash;

if (PHP_SAPI!=='cli' || getenv('CREATSIFY_LOCAL_TEST')!=='1') exit(1);
require_once __DIR__.'/../app/Payments/Gateway.php';
require_once __DIR__.'/../app/Payments/JazzCash.php';

function env(string $key,mixed $default=null):mixed { return $GLOBALS['settings'][$key]??$default; }
function verifyCondition(bool $ok,string $case):void {
    if (!$ok) throw new RuntimeException($case);
    echo "PASS $case\n";
}
function rejected(callable $call,string $case):void {
    try { $call(); } catch (DomainException) { verifyCondition(true,$case);return; }
    throw new RuntimeException($case);
}
$keys=['MERCHANT_ID'=>'M12345','INTEGRITY_SALT'=>'local-test-salt'];
$order=['sandbox'=>true,'currency'=>'PKR','amount'=>1009,'reference'=>JazzCash::reference(),
    'expires'=>time()+1800,'callback'=>'https://example.invalid/api/webhooks/payments/jazzcash/sandbox'];
$start=JazzCash::checkout($order,$keys);
$fields=$start['fields'];
verifyCondition($fields['pp_Amount']==='1009' && $fields['pp_BillReference']===$order['reference']
    && parse_url($start['url'],PHP_URL_HOST)==='sandbox.jazzcash.com.pk','JazzCash uses paisa and isolated sandbox');
verifyCondition(!str_contains(json_encode($start),'local-test-salt') && !isset($fields['pp_Password']),'No JazzCash secrets in form');
verifyCondition(parse_url(JazzCash::checkout(['sandbox'=>false]+$order,$keys)['url'],PHP_URL_HOST)==='payments.jazzcash.com.pk','Choose only the JazzCash production host for live');
rejected(fn()=>JazzCash::checkout(['currency'=>'USD']+$order,$keys),'Reject non-PKR JazzCash checkout');
rejected(fn()=>JazzCash::checkout(['amount'=>0]+$order,$keys),'Reject zero JazzCash checkout');
rejected(fn()=>JazzCash::verify(http_build_query($fields),[],$keys,true),'A signed checkout is not a payment');
$callback=['pp_TxnType'=>'MPAY','pp_TxnRefNo'=>$order['reference'],'pp_ResponseCode'=>'000',
    'pp_RetreivalReferenceNo'=>'12345678','pp_MerchantID'=>'M12345','pp_Amount'=>'1009',
    'pp_BillReference'=>$order['reference'],'pp_TxnCurrency'=>'PKR'];
function signedForm(array $cb):string {
    $payload='local-test-salt&'.$cb['pp_Amount'].'&'.$cb['pp_BillReference'].'&'.$cb['pp_MerchantID'].'&'
        .$cb['pp_ResponseCode'].'&'.$cb['pp_RetreivalReferenceNo'].'&'.$cb['pp_TxnCurrency'].'&'.$cb['pp_TxnRefNo'].'&'.$cb['pp_TxnType'];
    return http_build_query($cb+['pp_SecureHash'=>hash_hmac('sha256',$payload,'local-test-salt')]);
}
$read=fn(string $raw)=>JazzCash::verify($raw,[],$keys,true);
$raw=signedForm($callback);
$event=$read($raw);
verifyCondition($event['kind']==='payment' && $event['amount']===1009 && $event['reference']===$order['reference']
    && $read($raw)===$event,'Normalize repeatable signed JazzCash event');
$refund=$read(signedForm(['pp_TxnType'=>'REFUND','pp_Amount'=>'199','pp_RetreivalReferenceNo'=>'98765']+$callback));
verifyCondition($refund['kind']==='refund' && $refund['payment']===$event['payment'] && $refund['amount']===199
    && $refund['id']!==$event['id'],'Bind a signed partial JazzCash refund to original order');
verifyCondition(!$read(signedForm(['pp_ResponseCode'=>'124']+$callback)),'Do not post pending JazzCash notifications');
rejected(fn()=>$read($raw.'&pp_Amount=1234'),'Reject duplicate JazzCash fields');
rejected(fn()=>$read(str_replace('1009','2009',$raw)),'Reject tampered JazzCash amount');
rejected(fn()=>$read(signedForm(['pp_TxnCurrency'=>'USD']+$callback)),'Reject wrong signed JazzCash currency');
rejected(fn()=>$read(signedForm(['pp_MerchantID'=>'other']+$callback)),'Reject a different JazzCash merchant');
rejected(fn()=>$read(signedForm(['pp_BillReference'=>'other']+$callback)),'Reject inconsistent JazzCash order');
rejected(fn()=>$read(http_build_query($callback)),'Require JazzCash signature');
$settings=['PAY_JAZZCASH_LIVE_INTEGRITY_SALT'=>$keys['INTEGRITY_SALT']];
rejected(fn()=>$read($raw),'Reject shared JazzCash sandbox and live salt');
