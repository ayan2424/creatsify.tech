<?php
declare(strict_types=1);
namespace App\Payments;

/** Hosted MPAY for merchants approved to omit pp_Password in browser forms. */
final class JazzCash implements Gateway
{
    public const MAX_MINOR=999999999999;
    public const LABEL='JazzCash';
    public const CURRENCIES=['PKR'];
    public const KEYS=['MERCHANT_ID','INTEGRITY_SALT'];
    private const REFERENCE='/^T[0-9]{14}[A-F0-9]{6}$/D';

    public static function validate(array $keys,bool $sandbox): void
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/D',$keys['MERCHANT_ID']??'')
            || strlen($keys['INTEGRITY_SALT']??'')<8) {
            throw new \DomainException('Check JazzCash merchant settings.',409);
        }
        $other='PAY_JAZZCASH_'.($sandbox?'LIVE':'SANDBOX').'_INTEGRITY_SALT';
        if (hash_equals($keys['INTEGRITY_SALT'],trim((string)env($other,'')))) {
            throw new \DomainException('Use separate JazzCash credentials for each environment.',409);
        }
    }

    public static function reference(): string
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('Asia/Karachi'));
        return 'T'.$now->format('YmdHis').strtoupper(bin2hex(random_bytes(3)));
    }

    private static function signature(array $data,string $salt): string
    {
        unset($data['pp_SecureHash']);
        ksort($data,SORT_STRING);
        $values=array_filter($data,static fn(string $value):bool=>$value!=='');
        return strtoupper(hash_hmac('sha256',$salt.'&'.implode('&',$values),$salt));
    }

    public static function checkout(array $order,array $keys): array
    {
        self::validate($keys,$order['sandbox']);
        if ($order['currency']!=='PKR' || !is_int($order['amount']) || $order['amount']<=0
            || $order['amount']>self::MAX_MINOR || !preg_match(self::REFERENCE,$order['reference'])
            || $order['expires']<=time()) {
            throw new \DomainException('Invalid JazzCash order.',422);
        }
        $zone=new \DateTimeZone('Asia/Karachi');
        $now=new \DateTimeImmutable('now',$zone);
        $fields=[
            'pp_Version'=>'2.0','pp_TxnType'=>'MPAY','pp_Language'=>'EN',
            'pp_MerchantID'=>$keys['MERCHANT_ID'],'pp_TxnRefNo'=>$order['reference'],
            'pp_Amount'=>(string)$order['amount'],'pp_TxnCurrency'=>'PKR',
            'pp_TxnDateTime'=>$now->format('YmdHis'),
            'pp_TxnExpiryDateTime'=>$now->setTimestamp($order['expires'])->format('YmdHis'),
            'pp_BillReference'=>$order['reference'],'pp_Description'=>'Creatsify invoice',
            'pp_ReturnURL'=>$order['callback'],
        ];
        $fields['pp_SecureHash']=self::signature($fields,$keys['INTEGRITY_SALT']);
        $host=$order['sandbox']?'sandbox.jazzcash.com.pk':'payments.jazzcash.com.pk';
        return ['url'=>"https://$host/CustomerPortal/transactionmanagement/merchantform/",'fields'=>$fields];
    }

    private static function fields(string $raw): array
    {
        // Reject duplicate names and array parameters instead of allowing PHP to
        // merge multiple representations of signed fields.
        if (strlen($raw)>32768) throw new \DomainException('JazzCash response is too large.',413);
        $fields=[];
        foreach (explode('&',$raw) as $item) {
            [$key,$value]=array_pad(explode('=',$item,2),2,null);
            if (!preg_match('/^(?:pp_[A-Za-z0-9_]+|ppmpf_[1-5])$/D',$key) || isset($fields[$key])
                || $value===null || preg_match('/%(?![0-9a-f]{2})/i',$value)) {
                throw new \DomainException('Malformed JazzCash response.',400);
            }
            $fields[$key]=urldecode($value);
            if (preg_match('/[&\x00-\x1f]/',$fields[$key])) throw new \DomainException('Ambiguous JazzCash value.',400);
        }
        return $fields;
    }

    public static function verify(string $raw,array $headers,array $keys,bool $sandbox): array
    {
        self::validate($keys,$sandbox);
        $fields=self::fields($raw);
        $mac=self::signature($fields,$keys['INTEGRITY_SALT']);
        if (!hash_equals($mac,strtoupper($fields['pp_SecureHash']??''))
            || ($fields['pp_MerchantID']??'')!==$keys['MERCHANT_ID']) {
            throw new \DomainException('JazzCash verification failed.',403);
        }
        $ref=$fields['pp_TxnRefNo']??'';
        $type=$fields['pp_TxnType']??'';
        $minor=$fields['pp_Amount']??'';
        $code=$fields['pp_ResponseCode']??'';
        if (!preg_match(self::REFERENCE,$ref) || !in_array($type,['MPAY','REFUND'],true)
            || ($fields['pp_BillReference']??$ref)!==$ref || ($fields['pp_TxnCurrency']??'')!=='PKR'
            || !preg_match('/^[0-9]{1,12}$/D',$minor) || (int)$minor<1 || !preg_match('/^\d{3}$/D',$code)) {
            throw new \DomainException('Incomplete JazzCash confirmation.',422);
        }
        // Declines, pending results and unknown codes must never post a credit.
        if ($code!=='000') return [];
        $rrn=$fields['pp_RetreivalReferenceNo']??'';
        if (!preg_match('/^[A-Za-z0-9_-]{1,48}$/D',$rrn)
            || ($type==='MPAY' && !isset($fields['pp_BillReference']))
            || ($fields['pp_PaymentResponseCode']??'000')!=='000') {
            throw new \DomainException('JazzCash reconciliation required.',409);
        }
        $kind=$type==='REFUND'?'refund':'payment';
        return ['reference'=>$ref,'payment'=>$ref,'id'=>"$kind:$ref:$rrn",'kind'=>$kind,'amount'=>(int)$minor,'currency'=>'PKR'];
    }
}
