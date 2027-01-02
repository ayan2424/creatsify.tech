<?php
declare(strict_types=1);
namespace App\Payments;

use App\Models\Billing;

/** Staff review every renewal. Saving a schedule never authorizes automatic charges. */
final class Cycles
{
    public static function next(string $due,int $months,int $anchor): string
    {
        $month=(new \DateTimeImmutable($due))->modify('first day of this month')->modify("+$months months");
        return $month->format('Y-m-').sprintf('%02d',min($anchor,(int)$month->format('t')));
    }

    private static function eligible(array $row): void
    {
        if (IdentityPilot::isDeposit($row) || $row['cancelled'] || $row['milestone_id'] || $row['version_id'] ||
            db()->fetchValue('SELECT invoice_id FROM payment_renewals WHERE invoice_id=?',[$row['id']])) {
            throw new \DomainException('Use an original direct invoice for recurring billing.',409);
        }
    }

    public static function change(int $id,array $input): array
    {
        $row=Orders::invoice($id,false,true);
        Billing::client($row['client_id'],'create');
        $revision=(int)($input['revision']??-1);
        $action=$input['action']??'';
        if ($action==='renew') return self::renew($row,$revision);
        db()->beginTransaction();
        try {
            $row=Orders::invoice($id,true,true);
            $cycle=db()->fetchOne('SELECT * FROM payment_cycles WHERE invoice_id=? FOR UPDATE',[$id]);
            if (($cycle['revision']??0)!==$revision) throw new \DomainException('Reload the latest schedule.',409);
            if ($action==='schedule' && !$cycle) {
                self::eligible($row);
                $kind=$input['kind']??'';
                $months=$input['months']??0;
                if (!in_array($months,[1,3,12],true) || !in_array($kind,['subscription','maintenance'],true)) {
                    throw new \DomainException('Choose a valid billing schedule.');
                }
                $anchor=(int)substr($row['due_date'],-2);
                db()->insert('payment_cycles',['invoice_id'=>$id,'kind'=>$kind,'enabled'=>1,'anchor_day'=>$anchor,
                    'months'=>$months,'next_due'=>self::next($row['due_date'],$months,$anchor)]);
            } elseif ($action==='toggle' && $cycle) {
                if (!$cycle['enabled']) self::eligible($row);
                db()->query('UPDATE payment_cycles SET enabled=1-enabled,revision=revision+1 WHERE invoice_id=?',[$id]);
            } else throw new \DomainException('Unsupported schedule change.');
            db()->commit();
            return [];
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    private static function renew(array $row,int $revision): array
    {
        $id=$row['id'];
        $cycle=db()->fetchOne('SELECT * FROM payment_cycles WHERE invoice_id=? AND enabled=1',[$id]);
        if (!$cycle || $cycle['revision']!==$revision) throw new \DomainException('Schedule changed. Reload before renewing.',409);
        $doc=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
        $due=$cycle['next_due'];
        $next=self::next($due,$cycle['months'],$cycle['anchor_day']);
        $invoice=Billing::issue($row['client_id'],[
            'title'=>$row['title'],'project_id'=>$row['project_id']??0,'currency'=>$row['currency'],
            'amount'=>Billing::decimal($doc['subtotal']),'tax'=>Billing::decimal($doc['rate']),
            'due_date'=>$due,'nonce'=>substr(hash('sha256',"cycle:$id:$due"),0,32),
        ],static function(int $newId) use ($id,$next,$revision,$due) {
            self::eligible(Orders::invoice($id,true,true));
            db()->insert('payment_renewals',['invoice_id'=>$newId,'original_id'=>$id,'due_date'=>$due]);
            $result=db()->query('UPDATE payment_cycles SET last_invoice=?,next_due=?,revision=revision+1 WHERE invoice_id=? AND revision=? AND enabled=1',
                [$newId,$next,$id,$revision]);
            if (!$result->rowCount()) throw new \DomainException('Schedule changed. Try again.',409);
        });
        return ['renewed'=>$invoice];
    }
}
