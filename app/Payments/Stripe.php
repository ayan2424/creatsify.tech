<?php
declare(strict_types=1);
namespace App\Payments;

/** Hosted, one-time Checkout Sessions. No card data passes through Creatsify. */
final class Stripe implements Gateway
{
    public const LABEL='Stripe Checkout';
    public const KEYS=['SECRET_KEY','WEBHOOK_SECRET'];
    public const CURRENCIES=['USD','EUR','GBP','CAD','AUD','AED','SAR','INR','SGD','PKR'];
    public const MAX_MINOR=99999999;
    private const API='https://api.stripe.com/v1/checkout/sessions';

    public static function validate(array $keys,bool $sandbox): void
    {
        $mode=$sandbox?'test':'live';
        if (!preg_match('/^(?:sk|rk)_'.$mode.'_[A-Za-z0-9_]{12,}$/D',$keys['SECRET_KEY']??'')
            || !preg_match('/^whsec_[A-Za-z0-9_]{12,}$/D',$keys['WEBHOOK_SECRET']??'')) {
            throw new \DomainException('Use matching Stripe API and webhook credentials for the selected mode.',409);
        }
    }

    public static function checkout(array $order,array $keys,?callable $send=null): array
    {
        self::validate($keys,$order['sandbox']);
        if (!in_array($order['currency'],self::CURRENCIES,true) || !is_int($order['amount']) ||
            $order['amount']<1 || $order['amount']>self::MAX_MINOR) {
            throw new \DomainException('Choose a different payment method for this amount or currency.',422);
        }
        $ref=$order['reference'];
        $metadata=['flow'=>'creatsify_invoice','reference'=>$ref];
        $fields=[
            'mode'=>'payment','client_reference_id'=>$ref,'metadata'=>$metadata,
            'payment_intent_data'=>['metadata'=>$metadata],
            'payment_method_types'=>['card'],
            'line_items'=>[['quantity'=>1,'price_data'=>[
                'currency'=>strtolower($order['currency']),'unit_amount'=>$order['amount'],
                'product_data'=>['name'=>'Creatsify invoice · '.$ref],
            ]]],
            'expires_at'=>$order['expires'],'success_url'=>$order['return'],'cancel_url'=>$order['return'],
        ];
        $headers=[
            'Authorization: Bearer '.$keys['SECRET_KEY'],'Content-Type: application/x-www-form-urlencoded',
            'Stripe-Version: 2024-06-20','Idempotency-Key: creatsify-'.$ref,
        ];
        $send??=self::send(...);
        $session=$send(self::API,$headers,http_build_query($fields,'','&',PHP_QUERY_RFC3986));
        $url=$session['url']??'';
        if (!is_string($url) || !str_starts_with($url,'https://checkout.stripe.com/c/pay/')
            || ($session['livemode']??null)!==!$order['sandbox'] || ($session['client_reference_id']??null)!==$ref
            || ($session['amount_total']??null)!==$order['amount'] || ($session['currency']??null)!==strtolower($order['currency'])) {
            throw new \DomainException('Stripe checkout could not be confirmed. Ask the studio to check its status.',503);
        }
        return ['url'=>$url];
    }

    private static function send(string $url,array $headers,string $body): array
    {
        $context=stream_context_create(['http'=>[
            'method'=>'POST','header'=>$headers,'content'=>$body,'timeout'=>12,'follow_location'=>0,
        ],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
        // Never return processor diagnostics, request headers or session details to the browser.
        $response=@file_get_contents($url,false,$context,0,1048576);
        $data=json_decode($response?:'',true,32);
        return is_array($data)?$data:[];
    }

    private static function authenticate(string $raw,string $header,string $secret): void
    {
        $timestamp=null;
        $signatures=[];
        foreach (explode(',',$header) as $pair) {
            $pair=trim($pair);
            if (preg_match('/^t=([0-9]{1,12})$/D',$pair,$m)) {
                if ($timestamp!==null) throw new \DomainException('Ambiguous event timestamp.',400);
                $timestamp=$m[1];
            }
            if (preg_match('/^v1=([0-9a-f]{64})$/D',$pair,$m)) $signatures[]=$m[1];
        }
        if ($timestamp!==null && abs(time()-(int)$timestamp)<=300) {
            $expected=hash_hmac('sha256',$timestamp.'.'.$raw,$secret);
            foreach ($signatures as $signature) if (hash_equals($expected,$signature)) return;
        }
        throw new \DomainException('Unverified payment event.',400);
    }

    public static function verify(string $raw,array $headers,array $keys,bool $sandbox): array
    {
        self::validate($keys,$sandbox);
        self::authenticate($raw,(string)($headers['stripe-signature']??''),$keys['WEBHOOK_SECRET']);
        $event=json_decode($raw,true,48);
        $object=$event['data']['object']??null;
        if (!is_array($object) || ($event['livemode']??null)!==!$sandbox || ($object['livemode']??!$sandbox)!==!$sandbox) {
            throw new \DomainException('Invalid payment event or mode.',400);
        }
        $type=$event['type']??'';
        $payment=$object['payment_intent']??'';
        $currency=$object['currency']??'';
        $id=$object['id']??'';
        if (!is_string($currency) || !is_string($payment) || !is_string($id)) {
            throw new \DomainException('Malformed payment event.',400);
        }
        $currency=strtoupper($currency);
        if (in_array($type,['refund.created','refund.updated','charge.refund.updated'],true)) {
            if (($object['status']??null)!=='succeeded') return [];
            if (($object['object']??null)!=='refund' || !str_starts_with($id,'re_') || !str_starts_with($payment,'pi_')) {
                throw new \DomainException('Missing refund evidence.',400);
            }
            // Use the refund id, never a cumulative charge amount or a delivery event id.
            return compact('id','payment','currency')+['kind'=>'refund','amount'=>$object['amount']??null];
        }
        if (!in_array($type,['checkout.session.completed','checkout.session.expired',
            'checkout.session.async_payment_succeeded','checkout.session.async_payment_failed'],true) ||
            ($object['metadata']['flow']??null)!=='creatsify_invoice') return [];
        $reference=$object['client_reference_id']??null;
        if (($object['object']??null)!=='checkout.session' || ($object['mode']??null)!=='payment'
            || !str_starts_with($id,'cs_') || !is_string($reference) || $reference==='' ||
            ($object['metadata']['reference']??null)!==$reference) {
            throw new \DomainException('Mismatched payment reference.',400);
        }
        $kind=in_array($type,['checkout.session.expired','checkout.session.async_payment_failed'],true)?'failed':'payment';
        if ($kind==='payment') {
            if (($object['payment_status']??null)!=='paid') return [];
            if (!str_starts_with($payment,'pi_')) throw new \DomainException('Missing payment evidence.',400);
        } elseif (($object['payment_status']??null)==='paid') {
            throw new \DomainException('Conflicting payment status.',400);
        }
        return compact('id','payment','reference','currency','kind')+['amount'=>$object['amount_total']??null];
    }
}
