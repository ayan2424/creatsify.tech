<?php
declare(strict_types=1);
namespace App\Payments;

use App\Models\Billing;
use App\Helpers\DeskAccess;

final class Orders
{
    private const GONE='This payment link is unavailable. Ask the studio for an updated link.';

    public static function ensure(): void
    {
        $tables=[
            'payment_options'=>"id TINYINT PRIMARY KEY, policy VARCHAR(12) NOT NULL, instructions TEXT NOT NULL,
                channels TEXT NOT NULL, revision INT NOT NULL DEFAULT 0",
            'payment_orders'=>"id INT AUTO_INCREMENT PRIMARY KEY, invoice_id INT NOT NULL, staff_id INT NOT NULL,
                reference VARCHAR(80) BINARY NOT NULL UNIQUE, token_digest CHAR(64) NOT NULL UNIQUE,
                gateway VARCHAR(30) NOT NULL, mode VARCHAR(10) NOT NULL, revision INT NOT NULL,
                amount_minor BIGINT NOT NULL,currency CHAR(3) NOT NULL, state VARCHAR(16) NOT NULL, last_entry INT NOT NULL DEFAULT 0,
                remote_payment VARCHAR(160) BINARY NULL, payment_entry INT NULL, refunded BIGINT NOT NULL DEFAULT 0,
                expires BIGINT NOT NULL, started BIGINT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY remote(gateway,mode,remote_payment), INDEX by_invoice(invoice_id,id),
                FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id) ON DELETE RESTRICT",
            'payment_events'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, event_key CHAR(64) NOT NULL UNIQUE,
                event_id VARCHAR(160) BINARY NOT NULL, event_digest CHAR(64) NOT NULL, kind VARCHAR(12) NOT NULL, amount_minor BIGINT NOT NULL,
                currency CHAR(3) NOT NULL, result VARCHAR(24) NOT NULL, ledger_entry INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX detail(order_id,id),
                FOREIGN KEY(order_id) REFERENCES payment_orders(id) ON DELETE RESTRICT",
            'payment_renewals'=>"invoice_id INT PRIMARY KEY, original_id INT NOT NULL, due_date DATE NOT NULL,
                UNIQUE KEY cycle_date(original_id,due_date), FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id) ON DELETE RESTRICT,
                FOREIGN KEY(original_id) REFERENCES billing_invoices(id) ON DELETE RESTRICT",
            'payment_cycles'=>"invoice_id INT PRIMARY KEY, kind VARCHAR(16) NOT NULL, next_due DATE NOT NULL,
                anchor_day INT NOT NULL, months INT NOT NULL, enabled TINYINT NOT NULL, last_invoice INT NULL,
                revision INT NOT NULL DEFAULT 1, FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id) ON DELETE RESTRICT"
        ];
        foreach ($tables as $name=>$columns) {
            try {
                db()->query("SELECT 1 FROM $name LIMIT 0");
            } catch (\PDOException $e) {
                if ($e->getCode()!=='42S02') throw $e;
                Billing::ensure();
                db()->query("CREATE TABLE IF NOT EXISTS $name ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
        }
        try {
            db()->query('SELECT last_entry FROM payment_orders LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S22') throw $e;
            db()->query('ALTER TABLE payment_orders ADD COLUMN last_entry INT NOT NULL DEFAULT 0');
        }
        if (!db()->fetchValue('SELECT id FROM payment_options WHERE id=1')) {
            db()->query("INSERT IGNORE INTO payment_options(id,policy,instructions,channels) VALUES(1,'manual','','{}')");
        }
    }

    /** Lock parent rows before the order in every path. */
    public static function invoice(int $id,bool $lock,bool $staff): array
    {
        $suffix=$lock?' FOR UPDATE':'';
        $client=db()->fetchValue('SELECT client_id FROM billing_invoices WHERE id=?',[$id]);
        if (!$client) throw new \DomainException('Invoice unavailable.',404);
        if ($staff) Billing::client((int)$client,'view',$lock);
        elseif ($lock) db()->fetchValue('SELECT id FROM crm_clients WHERE id=? FOR UPDATE',[$client]);
        $invoice=db()->fetchOne("SELECT * FROM billing_invoices WHERE id=? AND client_id=?$suffix",[$id,$client]);
        if (!$invoice) throw new \DomainException('Invoice unavailable.',404);
        $invoice['balance']=Billing::balance($invoice);
        // Even if a refund later restores the original balance, the old link stays invalid.
        $invoice['last_entry']=(int)db()->fetchValue("SELECT id FROM billing_entries WHERE invoice_id=?
            AND kind IN ('cancel','credit','payment','refund') ORDER BY id DESC LIMIT 1$suffix",[$id]);
        return $invoice;
    }

    public static function methods(array $settings,array $invoice): array
    {
        $methods=Settings::methods($settings,$invoice['currency'],$invoice['balance']);
        if (!IdentityPilot::isDeposit($invoice)) return $methods;
        // A disabled pilot must never fall back to bank transfer or a sandbox link.
        return !empty($settings['pilot']) && ($methods['stripe']['mode']??'')==='live'
            ? ['stripe'=>$methods['stripe']] : [];
    }

    public static function history(int $id): array
    {
        $invoice=self::invoice($id,false,true);
        $settings=Settings::current();
        $methods=$invoice['balance']>0 ? self::methods($settings,$invoice) : [];
        $links=db()->fetchAll("SELECT id,reference,gateway,mode,amount_minor,currency,
            CASE WHEN state IN ('issued','started') AND expires<=? THEN 'expired'
                 WHEN state='issued' AND (revision<>? OR amount_minor<>? OR last_entry<>?) THEN 'invalidated'
                 ELSE state END AS state,expires,created_at
            FROM payment_orders WHERE invoice_id=? ORDER BY id DESC LIMIT 20",[time(),$settings['revision'],$invoice['balance'],$invoice['last_entry'],$id]);
        $events=db()->fetchAll("SELECT o.reference,o.mode,e.kind,e.event_id,e.amount_minor,e.currency,e.result,e.created_at
            FROM payment_events e JOIN payment_orders o ON o.id=e.order_id WHERE o.invoice_id=?
            ORDER BY e.id DESC LIMIT 40",[$id]);
        $cycle=db()->fetchOne('SELECT * FROM payment_cycles WHERE invoice_id=?',[$id]);
        return compact('methods','links','events','cycle')+['policy'=>$settings['policy'],
            'can_schedule'=>!IdentityPilot::isDeposit($invoice) && !$invoice['cancelled'] && !$invoice['milestone_id'] && !$invoice['version_id']
                && !db()->fetchValue('SELECT invoice_id FROM payment_renewals WHERE invoice_id=?',[$id])];
    }

    public static function manage(int $id,array $input): array
    {
        if (!DeskAccess::can('billing.send')) throw new \DomainException('Invoice sending access required.',403);
        db()->beginTransaction();
        try {
            $invoice=self::invoice($id,true,true);
            $current=db()->fetchOne('SELECT * FROM payment_orders WHERE invoice_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$id]);
            if ((int)($current['id']??0)!==(int)($input['previous']??-1)) throw new \DomainException('Reload the current link first.',409);
            if ($current && $current['state']==='started' && $current['expires']>time()) {
                throw new \DomainException('Checkout has started. Wait until expiry before issuing another link.',409);
            }
            db()->query("UPDATE payment_orders SET state='revoked' WHERE invoice_id=? AND state='issued'",[$id]);
            $result=[];
            if (($input['action']??'')==='issue') {
                $settings=Settings::current(true);
                $name=$input['gateway']??'';
                $method=is_string($name)?self::methods($settings,$invoice)[$name]??null:null;
                if (!$method || $method['mode']!==($input['mode']??'') || $invoice['balance']<=0 ||
                    $invoice['balance']!==($input['amount']??null)) {
                    throw new \DomainException('The balance or payment option changed. Reload this invoice.',409);
                }
                $class=Settings::providers()[$name]??null;
                $reference=$class && is_callable([$class,'reference'])?$class::reference():'P'.strtoupper(bin2hex(random_bytes(9)));
                $token=bin2hex(random_bytes(32));
                db()->insert('payment_orders',['invoice_id'=>$id,'staff_id'=>auth_id(),'reference'=>$reference,
                    'token_digest'=>hash('sha256',$token),'gateway'=>$name,'mode'=>$method['mode'],'revision'=>$settings['revision'],
                    'last_entry'=>$invoice['last_entry'],'amount_minor'=>$invoice['balance'],'currency'=>$invoice['currency'],'state'=>'issued','expires'=>time()+86400]);
                $result=['token'=>$token];
            } elseif (($input['action']??'')!=='revoke' || ($current['state']??null)!=='issued') {
                throw new \DomainException('Select an active link.',409);
            }
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function checkout(string $token,bool $start): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new \DomainException(self::GONE,410);
        $digest=hash('sha256',$token);
        $id=db()->fetchValue('SELECT invoice_id FROM payment_orders WHERE token_digest=?',[$digest]);
        if (!$id) throw new \DomainException(self::GONE,410);
        db()->beginTransaction();
        try {
            $invoice=self::invoice((int)$id,true,false);
            $row=db()->fetchOne('SELECT * FROM payment_orders WHERE token_digest=? FOR UPDATE',[$digest]);
            $settings=Settings::current(true);
            if (!$row) throw new \DomainException(self::GONE,410);
            $name=$row['gateway'];
            $method=self::methods($settings,$invoice)[$name]??null;
            if (!$method || $row['state']!=='issued' || $row['expires']<=time() ||
                $row['revision']!==$settings['revision'] || $method['mode']!==$row['mode'] ||
                $invoice['currency']!==$row['currency'] || $invoice['balance']!==$row['amount_minor'] || $invoice['last_entry']!==$row['last_entry']) {
                throw new \DomainException(self::GONE,410);
            }
            $details=['amount'=>$row['amount_minor'],'currency'=>$row['currency'],'reference'=>$row['reference']]+$method;
            if (!$start || $name==='transfer') {
                db()->commit();
                if ($name==='transfer') $details['instructions']=$settings['instructions'];
                return $details;
            }
            [$class,$keys]=Settings::gateway($name,$row['mode']);
            $origin=Settings::origin();
            $expires=time()+2100;
            db()->query("UPDATE payment_orders SET state='started',started=?,expires=? WHERE id=?",[time(),$expires,$row['id']]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
        // A provider timeout may mean checkout was created. Keep the order reserved.
        $result=$class::checkout($details+['expires'=>$expires,'sandbox'=>$row['mode']==='sandbox',
            'callback'=>$origin.'/api/webhooks/payments/'.$name.'/'.$row['mode'],'return'=>$origin.'/pay?returned=1'],$keys);
        if (!str_starts_with($result['url']??'','https://')) throw new \DomainException('Checkout unavailable.',503);
        return $result;
    }
}
