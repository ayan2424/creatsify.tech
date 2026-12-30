<?php
declare(strict_types=1);
namespace App\Payments;

use App\Models\Billing;

final class Settlement
{
    public static function callback(string $gateway,string $mode,string $raw,array $headers): string
    {
        if (strlen($raw)>1048576) throw new \DomainException('Event too large.',413);
        [$class,$keys]=Settings::gateway($gateway,$mode);
        Orders::ensure();
        if ((Settings::current()['channels'][$gateway]??'off')!==$mode) throw new \DomainException('Provider disabled.',403);
        $event=$class::verify($raw,$headers,$keys,$mode==='sandbox');
        if (!$event) return 'ignored';
        return self::record($gateway,$mode,$event);
    }

    /** Internal only. Adapters authenticate the provider before passing events here. */
    public static function record(string $gateway,string $mode,array $event): string
    {
        $id=$event['id']??'';
        $kind=$event['kind']??'';
        $currency=$event['currency']??'';
        $amount=$event['amount']??null;
        $payment=$event['payment']??($kind==='payment'?$id:'');
        $ref=$event['reference']??'';
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_.:-]{1,140}$/D',$id)
            || !is_string($currency) || !preg_match('/^[A-Z]{3}$/D',$currency)
            || !is_int($amount) || $amount<=0 || !in_array($kind,['payment','refund','failed'],true)
            || !is_string($ref) || !is_string($payment) || strlen($payment)>160
            || ($ref==='' && ($kind!=='refund' || $payment===''))) {
            throw new \DomainException('Invalid provider event.',422);
        }
        if (!in_array($mode,['live','sandbox'],true)) throw new \DomainException('Invalid mode.',422);
        $match=$ref!==''?'reference':'remote_payment';
        $order=db()->fetchOne("SELECT id,invoice_id FROM payment_orders WHERE gateway=? AND mode=? AND $match=?",
            [$gateway,$mode,$ref!==''?$ref:$payment]);
        if (!$order) throw new \DomainException('Order or payment not found.',409);
        db()->beginTransaction();
        try {
            $invoice=Orders::invoice((int)$order['invoice_id'],true,false);
            $row=db()->fetchOne('SELECT * FROM payment_orders WHERE id=? FOR UPDATE',[$order['id']]);
            $options=Settings::current(true);
            if (($options['channels'][$gateway]??'off')!==$mode) throw new \DomainException('Provider disabled.',403);
            $key=hash('sha256',"$gateway:$mode:$id");
            $digest=hash('sha256',serialize([$ref,$payment,$kind,$amount,$currency]));
            $prior=db()->fetchOne('SELECT * FROM payment_events WHERE event_key=? FOR UPDATE',[$key]);
            if ($prior) {
                if ($prior['order_id']!==$row['id'] || $prior['event_digest']!==$digest) throw new \DomainException('Conflicting event.',409);
                db()->commit();
                return $prior['result']==='review'?'review':'duplicate';
            }
            if ($kind==='refund' && $row['state']==='started') throw new \DomainException('Awaiting payment. Retry later.',409);
            $valid=$row['currency']===$currency && $invoice['currency']===$currency && !$invoice['cancelled'];
            if ($kind==='refund') {
                $valid=$valid && $row['state']==='paid' && ($payment==='' || $payment===$row['remote_payment'])
                    && $amount<=($row['amount_minor']-$row['refunded']);
            } else {
                $valid=$valid && $row['state']==='started' && $row['amount_minor']===$amount
                    && $amount===$invoice['balance'] && $invoice['last_entry']===$row['last_entry'] && $payment!=='';
                if ($kind==='failed') $valid=$row['state']==='started' && $currency===$row['currency'] && $amount===$row['amount_minor'];
            }
            if ($valid && $kind==='payment' && db()->fetchValue('SELECT id FROM payment_orders
                WHERE gateway=? AND mode=? AND remote_payment=? FOR UPDATE',[$gateway,$mode,$payment])) {
                $valid=false;
            }
            $entry=null;
            $result='review';
            if ($valid && $kind==='failed') {
                $result='failed';
                db()->query("UPDATE payment_orders SET state='failed' WHERE id=?",[$row['id']]);
            } elseif ($valid) {
                // Test payments and refunds never affect the real ledger.
                if ($mode==='live') {
                    $entry=Billing::provider($invoice['id'],$kind,$amount,$currency,"$gateway:$id",$row['payment_entry']);
                }
                $result=$mode==='sandbox'?'simulated':'posted';
                if ($kind==='payment') {
                    db()->query("UPDATE payment_orders SET state='paid',remote_payment=?,payment_entry=? WHERE id=?",
                        [$payment,$entry,$row['id']]);
                } else {
                    $refunded=$row['refunded']+$amount;
                    db()->query('UPDATE payment_orders SET state=?,refunded=? WHERE id=?',
                        [$refunded===$row['amount_minor']?'refunded':'paid',$refunded,$row['id']]);
                }
            }
            db()->insert('payment_events',['order_id'=>$row['id'],'event_key'=>$key,'event_id'=>$id,'event_digest'=>$digest,'kind'=>$kind,
                'amount_minor'=>$amount,'currency'=>$currency,'result'=>$result,'ledger_entry'=>$entry]);
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }
}
