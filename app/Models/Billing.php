<?php
declare(strict_types=1);
namespace App\Models;

use App\Payments\IdentityPilot;
use App\Helpers\{DeskAccess,DeskRows};

/** Invoice terms are fixed at issue. Each balance change and its evidence commit together. */
final class Billing
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM billing_invoices i JOIN billing_entries e ON i.id=e.invoice_id LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS billing_invoices (
                id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL, project_id INT NULL,
                version_id INT NULL UNIQUE, milestone_id INT NULL UNIQUE, nonce CHAR(32) NOT NULL UNIQUE,
                title VARCHAR(200) NOT NULL, currency CHAR(3) NOT NULL, total_minor BIGINT NOT NULL,
                paid_minor BIGINT NOT NULL DEFAULT 0, credit_minor BIGINT NOT NULL DEFAULT 0,
                cancelled TINYINT NOT NULL DEFAULT 0, due_date DATE NOT NULL, snapshot MEDIUMTEXT NOT NULL,
                created_by INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX by_client(client_id,id), INDEX by_project(project_id,currency),
                FOREIGN KEY(client_id) REFERENCES crm_clients(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            db()->query("CREATE TABLE IF NOT EXISTS billing_entries (
                id INT AUTO_INCREMENT PRIMARY KEY, invoice_id INT NOT NULL,
                kind VARCHAR(24) NOT NULL, amount_minor BIGINT NOT NULL, payment_id INT NULL,
                reference VARCHAR(180) NOT NULL, provider TINYINT NOT NULL,
                dedupe CHAR(64) NOT NULL UNIQUE, created_by INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX by_invoice(invoice_id,id), INDEX by_payment(payment_id),
                FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public static function client(int $client,string $action='view',bool $lock=false): array
    {
        if (!DeskAccess::can('billing.view') || !DeskAccess::can("billing.$action") || !DeskAccess::can('clients.view')) {
            throw new \DomainException('Billing permission required.',403);
        }
        $row=db()->fetchOne('SELECT name,company,email,assigned_to FROM crm_clients WHERE id=? AND '
            .DeskRows::where('clients').($lock?' FOR UPDATE':''),[$client]);
        if (!$row || (DeskAccess::scope('billing')==='assigned' && (int)$row['assigned_to']!==auth_id())) {
            throw new \DomainException('Billing unavailable.',404);
        }
        unset($row['assigned_to']);
        return $row;
    }

    public static function number(int $id): string
    {
        return sprintf('INV-%06d',$id);
    }

    public static function decimal(int $minor): string
    {
        return sprintf('%d.%02d',intdiv($minor,100),$minor%100);
    }

    private static function nonce(array $data): string
    {
        $key=$data['nonce']??null;
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D',$key)) throw new \DomainException('Invalid request identifier.');
        return $key;
    }

    private static function transaction(callable $work): int
    {
        db()->beginTransaction();
        try {
            $result=$work();
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            if ($e instanceof \PDOException && ($e->errorInfo[1]??null)===1062) {
                throw new \DomainException('Already recorded. Refresh the ledger.',409);
            }
            throw $e;
        }
    }

    public static function issue(int $client,array $data,?callable $onIssued=null): int
    {
        $due=$data['due_date']??null;
        if (!is_string($due) || !preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D',$due,$m)
            || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) throw new \DomainException('Enter a valid due date.');
        $nonce=self::nonce($data);
        foreach (['version_id','project_id','milestone_id'] as $key) {
            $id=filter_var($data[$key]??0,FILTER_VALIDATE_INT);
            if ($id===false || $id<0) throw new \DomainException('Select a valid invoice source.');
            $ids[$key]=$id?:null;
        }
        $version=$ids['version_id'];
        $milestone=$ids['milestone_id'];
        if ($version && ($milestone || $ids['project_id'])) throw new \DomainException('Select one invoice source.');
        if ($version) {
            Proposal::ensure();
            ProposalProject::ensure();
        }
        if ($milestone || $ids['project_id']) AgencyProject::ensureSchema();
        return self::transaction(static function() use ($client,$data,$due,$nonce,$ids,$version,$milestone,$onIssued) {
            $account=self::client($client,'create',true);
            $project=$ids['project_id'];
            if (isset($data['pilot'])) {
                if ($version || $project || $milestone) throw new \DomainException('Select one invoice source.');
                $data=IdentityPilot::approve($data);
            }
            if ($version) {
                if (!DeskAccess::can('proposals.view')) throw new \DomainException('Proposal access required.',403);
                Proposal::client($client,'edit',true);
                [$doc,$revision]=ProposalReview::accepted($client,$version,$account['email']??'');
                $doc['source']="Proposal #$version · Revision $revision";
                $project=db()->fetchValue('SELECT project_id FROM proposal_projects WHERE version_id=?',[$version])?:null;
            } else {
                $title=$data['title']??'';
                $amount=$data['amount']??'';
                $currency=$data['currency']??'';
                if ($project) {
                    $p=db()->fetchOne('SELECT id,currency FROM agency_projects WHERE id=? AND client_id=? AND '
                        .DeskRows::where('agency-projects').' FOR UPDATE',[$project,$client]);
                    if (!$p) throw new \DomainException('Project unavailable.',404);
                    if ($currency!==$p['currency']) throw new \DomainException('Use the project currency.');
                }
                if ($milestone) {
                    if (!$project) throw new \DomainException('Select the milestone project.');
                    $m=db()->fetchOne('SELECT title,amount FROM agency_project_milestones WHERE id=? AND agency_project_id=? FOR UPDATE',[$milestone,$project]);
                    if (!$m || !$m['amount'] || $m['amount']!==$amount || $m['title']!==$title) {
                        throw new \DomainException('Milestone changed. Check its price and title.',409);
                    }
                }
                $doc=Proposal::calculate(['title'=>mb_substr(is_string($title)?$title:'',0,140),'scope'=>$title,
                    'currency'=>$currency,'tax'=>$data['tax']??'0',
                    'lines'=>[['description'=>is_string($title)?mb_substr($title,0,180):'','price'=>$amount,'qty'=>1]]]);
                if (mb_strlen($title)>200) throw new \DomainException('Title is too long.');
                $doc['title']=trim($title);
                $doc['client']=$account;
                if (isset($data['pilot'])) $doc['pilot']=$data['pilot'];
                $doc['source']=$milestone?"Milestone #$milestone":'Direct invoice';
            }
            if ($doc['total']<=0) throw new \DomainException('Invoice total must be positive.');
            $id=(int)db()->insert('billing_invoices',[
                'client_id'=>$client,'version_id'=>$version,'project_id'=>$project,'milestone_id'=>$milestone,
                'nonce'=>$nonce,'title'=>$doc['title'],'currency'=>$doc['currency'],'total_minor'=>$doc['total'],
                'due_date'=>$due,'snapshot'=>json_encode($doc,JSON_THROW_ON_ERROR),'created_by'=>auth_id(),
            ]);
            if ($onIssued) $onIssued($id);
            return $id;
        });
    }

    public static function post(int $client,int $invoice,array $data,?callable $send=null): int
    {
        $kind=$data['kind']??'';
        if (!in_array($kind,['payment','refund','credit','expense','cancel','reminder'],true)) throw new \DomainException('Choose an entry type.');
        $reference=$data['reference']??'';
        $currency=$data['currency']??'';
        if (!is_string($reference) || !is_string($currency)) throw new \DomainException('Check the invoice details.');
        $minor=0;
        if ($kind==='reminder') $reference='Sending';
        elseif ($kind!=='cancel') {
            $amount=$data['amount']??'';
            if (!is_string($amount) || !preg_match('/^(\d{1,11})(?:\.(\d{1,2}))?$/D',$amount,$match)) {
                throw new \DomainException('Enter a positive amount with up to two decimal places.');
            }
            $minor=(int)$match[1]*100+(int)str_pad($match[2]??'',2,'0');
        }
        $key=hash('sha256','staff:'.self::nonce($data));
        $payment=filter_var($data['payment_id']??null,FILTER_VALIDATE_INT)?:null;
        $mail=null;
        $entry=self::transaction(static function() use ($client,$invoice,$kind,$minor,$currency,$reference,$key,$payment,&$mail) {
            $account=self::client($client,$kind==='reminder'?'send':'edit',true);
            $row=self::locked($invoice,$client);
            if ($kind==='reminder') {
                $email=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR)['client']['email']??'';
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || $email!==$account['email']) throw new \DomainException('Confirm the billing email with the client before sending.',409);
                if (db()->fetchValue("SELECT id FROM billing_entries WHERE invoice_id=? AND kind='reminder' AND created_at>NOW()-INTERVAL 1 DAY AND reference<>'Failed' LIMIT 1",[$invoice])) {
                    throw new \DomainException('A reminder was already requested in the last 24 hours.',429);
                }
                $mail=[$email,self::number($invoice),$row['due_date'],$currency.' '.self::decimal(self::balance($row))];
            }
            return self::append($row,$kind,$minor,$currency,trim($reference),$key,$payment,false);
        });
        // Never hold a database lock over SMTP. A timed-out attempt must not auto-retry.
        if ($mail) {
            try { $ok=$send && $send(...$mail); } catch (\Throwable) { $ok=false; }
            db()->query('UPDATE billing_entries SET reference=? WHERE id=?',[$ok?'Submitted':'Failed',$entry]);
            if (!$ok) throw new \DomainException('Mail submission failed. Check the mail service before retrying.',503);
        }
        return $entry;
    }

    /** Only for authenticated provider events. Caller owns the transaction and verifies the provider, signature and amount. */
    public static function provider(int $invoice,string $kind,int $amount,string $currency,string $reference,?int $paymentId=null): int
    {
        if (!db()->inTransaction() || !in_array($kind,['payment','refund'],true)) throw new \LogicException('A payment transaction is required.');
        return self::append(self::locked($invoice),$kind,$amount,$currency,$reference,hash('sha256','provider:'.$reference),$paymentId,true);
    }

    private static function locked(int $invoice,?int $client=null): array
    {
        $row=db()->fetchOne('SELECT * FROM billing_invoices WHERE id=? FOR UPDATE',[$invoice]);
        if (!$row || ($client!==null && $client!==(int)$row['client_id'])) throw new \DomainException('Invoice unavailable.',404);
        return $row;
    }

    public static function balance(array $row): int
    {
        return $row['cancelled'] ? 0 : $row['total_minor']-$row['paid_minor']-$row['credit_minor'];
    }

    private static function append(array $row,string $kind,int $minor,string $currency,string $reference,string $key,?int $payment,bool $provider): int
    {
        $id=$row['id'];
        $balance=self::balance($row);
        if ($currency!==$row['currency'] || $row['cancelled']) throw new \DomainException('Check currency and invoice status.',409);
        if ($reference==='' || mb_strlen($reference)>180) throw new \DomainException('Enter a reference or reason of up to 180 characters.');
        if ($minor<0 || $minor>1999999999998 || (!$minor && !in_array($kind,['cancel','reminder'],true))) throw new \DomainException('Check the entry amount.');
        if (($kind==='payment' || $kind==='credit') && $minor>$balance || ($kind==='reminder' && !$balance)) {
            throw new \DomainException('Check the current outstanding balance.',409);
        }
        if ($kind==='cancel' && ($row['paid_minor'] || $row['credit_minor'])) throw new \DomainException('Cannot cancel with a payment or credit balance.',409);
        if ($kind==='refund') {
            $source=db()->fetchOne("SELECT amount_minor,provider FROM billing_entries WHERE invoice_id=? AND id=? AND kind='payment'",[$id,$payment]);
            $refunded=(int)db()->fetchValue("SELECT COALESCE(SUM(amount_minor),0) FROM billing_entries WHERE payment_id=? AND kind='refund'",[$payment]);
            if (!$source || (bool)$source['provider']!==$provider || $minor>$source['amount_minor']-$refunded || $minor>$row['paid_minor']) {
                throw new \DomainException('Check the payment source and refundable amount.',409);
            }
        } else $payment=null;
        if (db()->fetchValue('SELECT id FROM billing_entries WHERE dedupe=?',[$key])) throw new \DomainException('Entry already recorded.',409);
        if (!$provider && $kind==='payment' && db()->fetchValue("SELECT id FROM billing_entries WHERE invoice_id=? AND kind='payment' AND reference=?",[$id,$reference])) {
            throw new \DomainException('Payment reference already recorded.',409);
        }
        $entry=db()->insert('billing_entries',['invoice_id'=>$id,'kind'=>$kind,'amount_minor'=>$minor,'payment_id'=>$payment,
            'reference'=>$reference,'provider'=>(int)$provider,'dedupe'=>$key,'created_by'=>$provider?null:auth_id()]);
        $paid=match($kind){'payment'=>$minor,'refund'=>-$minor,default=>0};
        db()->query('UPDATE billing_invoices SET paid_minor=paid_minor+?,credit_minor=credit_minor+?,cancelled=? WHERE id=?',
            [$paid,$kind==='credit'?$minor:0,(int)($kind==='cancel'),$id]);
        return (int)$entry;
    }
}
