<?php
declare(strict_types=1);
namespace App\Payments;

/** Hosted EasyPay auto-redirect. The return only identifies a local order. */
final class Easypaisa implements Gateway
{
    public const MAX_MINOR=999999999999;
    public const LABEL='Easypaisa';
    public const CURRENCIES=['PKR'];
    public const KEYS=['STORE_ID','ACCOUNT_NUM','HASH_KEY','USERNAME','PASSWORD'];
    private const REFERENCE='/^P[A-F0-9]{18}$/D';

    public static function validate(array $keys,bool $sandbox): void
    {
        foreach (self::KEYS as $field) {
            if (($keys[$field]??'')==='') throw new \DomainException('Incomplete Easypaisa credentials.',409);
        }
        if (strlen($keys['HASH_KEY'])!==16 || !preg_match('/^[A-Za-z0-9_-]{1,50}$/D',$keys['STORE_ID'])
            || str_contains($keys['USERNAME'],':') || !function_exists('openssl_encrypt')
            || !filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN)) {
            throw new \DomainException('Check Easypaisa credentials and HTTPS support.',409);
        }
        $other='PAY_EASYPAISA_'.($sandbox?'LIVE':'SANDBOX').'_HASH_KEY';
        if (hash_equals($keys['HASH_KEY'],trim((string)env($other,'')))) {
            throw new \DomainException('Use separate Easypaisa credentials for each environment.',409);
        }
    }

    private static function origin(bool $sandbox): string
    {
        return $sandbox ? 'https://easypaystg.easypaisa.com.pk' : 'https://easypay.easypaisa.com.pk';
    }

    public static function checkout(array $order,array $keys): array
    {
        self::validate($keys,$order['sandbox']);
        $amount=$order['amount'];
        if ($order['currency']!=='PKR' || !is_int($amount) || $amount<=0 || $amount>self::MAX_MINOR
            || !preg_match(self::REFERENCE,$order['reference']) || $order['expires']<=time()) {
            throw new \DomainException('Invalid Easypaisa order.',422);
        }
        $fields=[
            'amount'=>sprintf('%d.%02d',intdiv($amount,100),$amount%100),
            'autoRedirect'=>'1','orderRefNum'=>$order['reference'],'paymentMethod'=>'InitialRequest',
            'postBackURL'=>$order['callback'],'storeId'=>$keys['STORE_ID'],
        ];
        // EasyPay's hosted profile specifies sorted, nonempty, unescaped key=value pairs.
        ksort($fields,SORT_STRING);
        $pairs=[];
        foreach ($fields as $key=>$value) $pairs[]=$key.'='.$value;
        $cipher=openssl_encrypt(implode('&',$pairs),'AES-128-ECB',$keys['HASH_KEY'],OPENSSL_RAW_DATA);
        if ($cipher===false) throw new \DomainException('Easypaisa checkout unavailable.',503);
        $fields['merchantHashedReq']=base64_encode($cipher);
        return ['url'=>self::origin($order['sandbox']).'/easypay/Index.jsf','fields'=>$fields];
    }

    private static function referenceFromReturn(string $raw): string
    {
        if (strlen($raw)>32768) throw new \DomainException('Easypaisa response too large.',413);
        $references=[];
        if (str_starts_with(ltrim($raw),'{')) {
            $body=json_decode($raw,true,8);
            if (is_array($body)) $references=array_intersect_key($body,array_flip(['orderRefNumber','orderRefNum','orderId']));
        } else {
            foreach (explode('&',$raw) as $part) {
                [$key,$value]=array_pad(explode('=',$part,2),2,'');
                if (in_array($key,['orderRefNumber','orderRefNum','orderId'],true)) $references[]=urldecode($value);
            }
        }
        $ref=reset($references);
        if (count($references)!==1 || !is_string($ref) || !preg_match(self::REFERENCE,$ref)) {
            throw new \DomainException('Missing or ambiguous Easypaisa reference.',400);
        }
        return $ref;
    }

    private static function inquire(string $ref,array $keys,bool $sandbox): string
    {
        $url=self::origin($sandbox).'/easypay-service/rest/v4/inquire-transaction';
        $auth=base64_encode($keys['USERNAME'].':'.$keys['PASSWORD']);
        $options=stream_context_create(['http'=>[
            'method'=>'POST','timeout'=>6,'follow_location'=>0,'max_redirects'=>0,
            'header'=>"Content-Type: application/json\r\nAccept: application/json\r\nCredentials: $auth\r\nConnection: close",
            'content'=>json_encode(['storeId'=>$keys['STORE_ID'],'accountNum'=>$keys['ACCOUNT_NUM'],'orderId'=>$ref],JSON_THROW_ON_ERROR)
        ],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
        $stream=@fopen($url,'rb',false,$options);
        if (!$stream) throw new \DomainException('Easypaisa verification unavailable.',503);
        try {
            $status=stream_get_meta_data($stream)['wrapper_data'][0]??'';
            $body=stream_get_contents($stream,65537);
            if (!preg_match('~^HTTP/\S+ 200(?: |$)~D',$status) || $body===false || strlen($body)>65536
                || stream_get_meta_data($stream)['timed_out']) throw new \DomainException('Easypaisa inquiry failed.',503);
            return $body;
        } finally {
            fclose($stream);
        }
    }

    /** Only a server inquiry may assert an amount or payment state. */
    public static function verify(string $raw,array $headers,array $keys,bool $sandbox): array
    {
        self::validate($keys,$sandbox);
        $ref=self::referenceFromReturn($raw);
        $local=db()->fetchOne("SELECT amount_minor FROM payment_orders WHERE gateway='easypaisa' AND mode=?
            AND reference=? AND currency='PKR' AND state IN ('started','paid','refunded')",[$sandbox?'sandbox':'live',$ref]);
        if (!$local) throw new \DomainException('Easypaisa order unavailable.',404);
        return self::normalize(self::inquire($ref,$keys,$sandbox),$ref,$keys,(int)$local['amount_minor']);
    }

    private static function normalize(string $body,string $ref,array $keys,int $original): array
    {
        // Preserve the wire decimal for numeric JSON amounts, without a float conversion.
        $quoted=preg_replace('/("transactionAmount"\s*:\s*)([0-9]+(?:\.[0-9]+)?)\s*(?=[,}])/', '$1"$2"', $body);
        $data=json_decode($quoted,true,8,JSON_BIGINT_AS_STRING);
        if (!is_array($data) || ($data['responseCode']??'')!=='0000' || ($data['orderId']??'')!==$ref
            || ($data['storeId']??'')!==$keys['STORE_ID'] || ($data['accountNum']??'')!==$keys['ACCOUNT_NUM']
            || ($data['currency']??'PKR')!=='PKR' || ($data['transactionCurrency']??'PKR')!=='PKR') {
            throw new \DomainException('Easypaisa inquiry did not confirm the order.',409);
        }
        $amount=$data['transactionAmount']??null;
        if (!is_string($amount) || !preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D',$amount,$match)) {
            throw new \DomainException('Invalid Easypaisa amount.',422);
        }
        $minor=(int)$match[1]*100+(int)str_pad($match[2]??'',2,'0');
        if ($minor<=0) throw new \DomainException('Invalid Easypaisa amount.',422);
        $state=$data['transactionStatus']??'';
        if ($state==='PAID' && ($data['settlementStatus']??'')==='FAILED') {
            throw new \DomainException('Check Easypaisa settlement with the provider.',409);
        }
        if ($state==='REVERSED' && $minor!==$original) throw new \DomainException('Review this partial reversal.',409);
        $kind=match ($state) {
            'PAID'=>'payment','REVERSED'=>'refund','FAILED','EXPIRED'=>'failed',
            default=>null
        };
        if ($kind===null) return [];
        return ['reference'=>$ref,'id'=>"$kind:$ref",'payment'=>$ref,'kind'=>$kind,'currency'=>'PKR','amount'=>$minor];
    }
}
