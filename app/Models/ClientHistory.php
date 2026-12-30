<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};
use App\Controllers\GumroadWebhookController as Sales;

/** Connect records by their internal IDs. Never infer account ownership from a shared email. */
final class ClientHistory
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM client_purchases LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS client_purchases (
                id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL, sale_id VARBINARY(128) NOT NULL UNIQUE,
                staff_id INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX by_client(client_id,id), FOREIGN KEY(client_id) REFERENCES crm_clients(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public static function link(int $client,string $saleId,callable $lookup): int
    {
        Billing::ensure();
        Billing::client($client,'edit');
        if (!DeskAccess::can('clients.edit')) throw new \DomainException('Client editing required.',403);
        if (!preg_match('~^[a-zA-Z0-9_=+-]{1,128}$~D',$saleId)) throw new \DomainException('Enter a Gumroad sale ID.');
        self::ensure();
        $sale=$lookup($saleId);
        $mail=$sale['email']??null;
        if (!is_string($mail) || !filter_var($mail,FILTER_VALIDATE_EMAIL) || ($sale['id']??'')!==$saleId) {
            throw new \DomainException('No matching verified sale.',409);
        }
        db()->beginTransaction();
        try {
            $account=Billing::client($client,'edit',true);
            $source=db()->fetchOne('SELECT * FROM gumroad_sales WHERE sale_id=? FOR UPDATE',[$saleId]);
            if (!$source || $source['revoked'] || strcasecmp($account['email']??'',$mail)!==0 ||
                $source['product_id']!==$sale['product_id'] || $source['currency']!==strtoupper($sale['currency']) ||
                (int)$source['amount_minor']!==$sale['price'] || !in_array($source['currency'],Proposal::CURRENCIES,true) ||
                db()->fetchValue('SELECT id FROM client_purchases WHERE sale_id=? FOR UPDATE',[$saleId])) {
                throw new \DomainException('Sale unavailable, already linked or not matched to this account.',409);
            }
            $id=db()->insert('client_purchases',['client_id'=>$client,'sale_id'=>$saleId,'staff_id'=>auth_id()]);
            db()->commit();
            return (int)$id;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function extend(array &$sources,array $account): ?array
    {
        $id=(int)$account['id'];
        $visible=static fn($name)=>DeskAccess::can($name.'.view') && (DeskAccess::scope($name)==='all'
            || (int)$account['assigned_to']===auth_id());
        foreach (['proposal'=>Proposal::class,'contract'=>Contract::class] as $entity=>$model) {
            if (!$visible($entity.'s')) continue;
            $model::ensure();
            $sources[$entity.'s']=["SELECT v.id,v.id AS target,CONCAT(v.title,' · r',v.revision) AS title,
                COALESCE((SELECT IF(state='pending' AND expires<=UNIX_TIMESTAMP(),'expired',state) FROM {$entity}_reviews
                WHERE version_id=v.id ORDER BY id DESC LIMIT 1),'draft') AS state,v.created_at AS stamp
                FROM {$entity}_versions v WHERE v.client_id=?",$id];
        }
        if (DeskAccess::can('agency-projects.view')) {
            Delivery::ensure();
            $sources['files']=["SELECT id,project_id AS target,CONCAT(name,' · v',revision) AS title,decision AS state,
                created_at AS stamp FROM delivery_files WHERE project_id IN (SELECT id FROM agency_projects
                WHERE client_id=? AND ".DeskRows::where('agency-projects').')',$id];
        }
        if (!$visible('billing')) return null;
        Billing::ensure();
        self::ensure();
        Sales::ensure();
        $sources['invoices']=["SELECT id,id AS target,title,CASE WHEN cancelled THEN 'cancelled'
            WHEN paid_minor+credit_minor=total_minor THEN 'settled' WHEN due_date<CURRENT_DATE THEN 'overdue'
            ELSE 'outstanding' END AS state,created_at AS stamp FROM billing_invoices WHERE client_id=?",$id];
        $sources['payments']=["SELECT e.id,i.id AS target,CONCAT(i.title,' · ',i.currency,' ',CAST(e.amount_minor/100 AS DECIMAL(20,2))) AS title,
            e.kind AS state,e.created_at AS stamp FROM billing_entries e JOIN billing_invoices i ON e.invoice_id=i.id
            WHERE i.client_id=? AND e.kind IN ('payment','refund','credit')",$id];
        $sales='FROM client_purchases p JOIN gumroad_sales g ON g.sale_id=p.sale_id WHERE p.client_id=?';
        $sources['purchases']=["SELECT p.id,p.id AS target,CONCAT('Gumroad #',p.id,' · ',g.currency,' ',CAST(g.amount_minor/100 AS DECIMAL(20,2))) AS title,
            IF(g.revoked,'revoked','verified') AS state,p.created_at AS stamp $sales",$id];
        $values=db()->fetchAll("SELECT currency,CAST(SUM(value_minor)/100 AS DECIMAL(30,2)) AS amount FROM (
            SELECT CONVERT(currency USING utf8mb4) COLLATE utf8mb4_unicode_ci AS currency,paid_minor AS value_minor FROM billing_invoices WHERE client_id=? AND cancelled=0 AND paid_minor>0
            UNION ALL SELECT CONVERT(g.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci,g.amount_minor $sales AND g.revoked=0
        ) ledger GROUP BY currency ORDER BY currency",[$id,$id]);
        return ['values'=>$values,'canLink'=>DeskAccess::can('clients.edit') && DeskAccess::can('billing.edit')];
    }
}
