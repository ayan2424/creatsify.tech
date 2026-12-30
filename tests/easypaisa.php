<?php
declare(strict_types=1);
namespace App\Payments;

if (PHP_SAPI!=='cli' || getenv('CREATSIFY_LOCAL_TEST')!=='1') exit(1);
require_once __DIR__.'/../app/Payments/Gateway.php';
require_once __DIR__.'/../app/Payments/Easypaisa.php';

// Local transport and order fixture. No merchant credentials, network or ledger writes.
function env(string $key,mixed $default=null):mixed { return $GLOBALS['settings'][$key]??$default; }
function db():object {
    return new class {
        public function fetchOne(string $sql,array $params):?array {
            return $params===['sandbox',$GLOBALS['order']['reference']]?['amount_minor'=>12345]:null;
        }
    };
}
function fopen(string $url,string $mode,bool $include,mixed $context):mixed {
    $GLOBALS['url']=$url;
    $GLOBALS['request']=stream_context_get_options($context);
    $stream=\fopen('php://memory','w+');
    fwrite($stream,$GLOBALS['wire']);
    rewind($stream);
    return $stream;
}
function stream_get_meta_data(mixed $stream):array {
    return ['wrapper_data'=>[$GLOBALS['status']??'HTTP/1.1 200 OK'],'timed_out'=>false];
}
function check(bool $ok,string $case):void {
    if (!$ok) throw new \RuntimeException($case);
    echo "PASS $case\n";
}
function rejected(callable $call,string $case):void {
    try { $call(); } catch (\DomainException) { check(true,$case);return; }
    throw new \RuntimeException($case);
}
$keys=['STORE_ID'=>'S123','ACCOUNT_NUM'=>'A123','HASH_KEY'=>'1234567890abcdef','USERNAME'=>'local','PASSWORD'=>'local-test-only'];
$order=['sandbox'=>true,'reference'=>'P000000000000000001','amount'=>12345,'currency'=>'PKR',
    'callback'=>'https://example.invalid/api/webhooks/payments/easypaisa/sandbox','expires'=>time()+1800];
$start=Easypaisa::checkout($order,$keys);
check($start['url']==='https://easypaystg.easypaisa.com.pk/easypay/Index.jsf'
    && $start['fields']['amount']==='123.45','Easypaisa sandbox checkout formats exact PKR');
check(!str_contains(json_encode($start),$keys['PASSWORD']) && !str_contains(json_encode($start),$keys['HASH_KEY']),
    'Keep Easypaisa credentials server side');
$plain='amount=123.45&autoRedirect=1&orderRefNum='.$order['reference'].'&paymentMethod=InitialRequest&postBackURL='.$order['callback'].'&storeId=S123';
check(hash_equals(openssl_encrypt($plain,'AES-128-ECB',$keys['HASH_KEY']),$start['fields']['merchantHashedReq']),
    'Bind store, reference, amount and return address to Easypaisa hosted request');
check(Easypaisa::checkout(['sandbox'=>false]+$order,$keys)['url']==='https://easypay.easypaisa.com.pk/easypay/Index.jsf',
    'Use a separate live Easypaisa host');
rejected(fn()=>Easypaisa::checkout(['currency'=>'USD']+$order,$keys),'Reject non-PKR Easypaisa orders');
rejected(fn()=>Easypaisa::checkout($order,['HASH_KEY'=>'short']+$keys),'Reject invalid Easypaisa key length');
$ref=$order['reference'];
$callback='orderRefNumber='.$ref.'&status=0000&amount=1&transactionStatus=PAID';
$inquiry=['orderId'=>$ref,'storeId'=>'S123','accountNum'=>'A123','responseCode'=>'0000','transactionStatus'=>'PAID',
    'transactionAmount'=>'123.45','currency'=>'PKR'];
$wire=json_encode(['transactionStatus'=>'PENDING']+$inquiry);
$read=fn()=>Easypaisa::verify($callback,[],$keys,true);
check($read()===[],'Never accept a successful Easypaisa return without a paid inquiry');
check($url==='https://easypaystg.easypaisa.com.pk/easypay-service/rest/v4/inquire-transaction'
    && $request['http']['method']==='POST' && !$request['http']['follow_location'] && $request['ssl']['verify_peer_name']
    && str_contains($request['http']['header'],'Credentials: '.base64_encode('local:local-test-only'))
    && json_decode($request['http']['content'],true)===['storeId'=>'S123','accountNum'=>'A123','orderId'=>$ref],
    'Bind HTTPS inquiry to Easypaisa store, account and order');
$wire=str_replace('"123.45"','123.45',json_encode($inquiry));
$paid=$read();
check($paid['amount']===12345 && $paid['kind']==='payment' && $paid['currency']==='PKR' && $paid===$read(),
    'Use exact Easypaisa server amount and stable event ID');
$wire=json_encode(['transactionStatus'=>'REVERSED']+$inquiry);
$refund=$read();
check($refund['kind']==='refund' && $refund['payment']===$paid['payment'] && $refund['id']!==$paid['id'],
    'Match full Easypaisa reversal to the original payment');
foreach (['accountNum'=>'other','storeId'=>'S124','orderId'=>'wrong','currency'=>'USD','transactionAmount'=>'0.001',
    'settlementStatus'=>'FAILED','responseCode'=>'9999'] as $field=>$value) {
    $wire=json_encode([$field=>$value]+$inquiry);
    rejected($read,"Reject mismatched Easypaisa $field");
}
$wire=json_encode(['transactionStatus'=>'REVERSED','transactionAmount'=>'3.10']+$inquiry);
rejected($read,'Require review for partial Easypaisa reversals');
$wire=json_encode($inquiry);
$status='HTTP/1.1 302 Found';
rejected($read,'Never follow an Easypaisa credential redirect');
rejected(fn()=>Easypaisa::verify($callback.'&orderId='.$ref,[],$keys,true),'Reject ambiguous Easypaisa references');
rejected(fn()=>Easypaisa::verify($callback,[],$keys,false),'Never look up a sandbox Easypaisa order in live mode');
$settings=['PAY_EASYPAISA_LIVE_HASH_KEY'=>$keys['HASH_KEY']];
rejected($read,'Reject shared Easypaisa sandbox and live key');
