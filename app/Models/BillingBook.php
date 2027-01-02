<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class BillingBook
{
    private const FIELDS='id,client_id,title,currency,total_minor,paid_minor,credit_minor,cancelled,due_date,created_at';

    private static function describe(array $row): array
    {
        $balance=Billing::balance($row);
        $status=match(true) {
            (bool)$row['cancelled']=>'Cancelled',
            !$balance=>$row['credit_minor']?'Settled with credit':'Paid',
            $row['due_date']<date('Y-m-d')=>'Overdue',
            (bool)$row['paid_minor']=>'Partially paid',
            default=>'Pending',
        };
        return $row+['number'=>Billing::number($row['id']),'balance_minor'=>$balance,'status'=>$status];
    }

    public static function browse(int $client,int $page=1,bool $statement=false): array
    {
        $account=Billing::client($client,$statement?'export':'view');
        $count=(int)db()->fetchValue('SELECT COUNT(*) FROM billing_invoices WHERE client_id=?',[$client]);
        $pages=max(1,(int)ceil($count/6));
        $page=max(1,min($page,$pages));
        $limit=$statement?'':' LIMIT 6 OFFSET '.(($page-1)*6);
        $rows=array_map(self::describe(...),db()->fetchAll('SELECT '.self::FIELDS." FROM billing_invoices WHERE client_id=? ORDER BY id DESC$limit",[$client]));
        $totals=db()->fetchAll('SELECT currency,SUM(total_minor-credit_minor-paid_minor) AS due,SUM(paid_minor) AS received
            FROM billing_invoices WHERE client_id=? AND cancelled=0 GROUP BY currency ORDER BY currency',[$client]);
        foreach ($totals as &$t) {
            $t['due']=Billing::decimal((int)$t['due']);
            $t['received']=Billing::decimal((int)$t['received']);
        }
        return compact('rows','totals','account','page','pages');
    }

    public static function invoice(int $client,int $id,bool $export=false): array
    {
        Billing::client($client,$export?'export':'view');
        $row=db()->fetchOne('SELECT '.self::FIELDS.',snapshot FROM billing_invoices WHERE client_id=? AND id=?',[$client,$id]);
        if (!$row) throw new \DomainException('Invoice unavailable.',404);
        $doc=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
        unset($row['snapshot']);
        $entries=db()->fetchAll('SELECT id,kind,reference,amount_minor,payment_id,provider,created_at FROM billing_entries WHERE invoice_id=? ORDER BY id DESC',[$id]);
        return self::describe($row)+['entries'=>$entries,'document'=>array_intersect_key($doc,array_flip(
            ['source','client','title','lines','subtotal','discount','tax','total','rate','currency','pilot']))];
    }

    public static function sources(int $client): array
    {
        Billing::client($client,'create');
        $versions=$projects=$milestones=[];
        if (DeskAccess::can('proposals.view') && DeskAccess::can('proposals.edit')) {
            Proposal::ensure();
            try {
                Proposal::client($client,'edit');
                $versions=db()->fetchAll("SELECT v.id,v.title,v.currency,v.total_minor,v.revision FROM proposal_versions v
                    JOIN proposal_reviews r ON r.version_id=v.id AND r.state='accepted'
                    LEFT JOIN billing_invoices i ON i.version_id=v.id WHERE v.client_id=? AND i.id IS NULL ORDER BY v.id DESC",[$client]);
            } catch (\DomainException) { /* Billing and proposal assignments can differ. */ }
        }
        if (DeskAccess::can('agency-projects.view')) {
            AgencyProject::ensureSchema();
            $visible='SELECT id,title,currency FROM agency_projects WHERE client_id=? AND '.DeskRows::where('agency-projects');
            $projects=db()->fetchAll($visible.' ORDER BY id DESC',[$client]);
            $milestones=db()->fetchAll("SELECT m.id,m.title,m.amount,m.agency_project_id AS project_id FROM agency_project_milestones m
                JOIN ($visible) p ON p.id=m.agency_project_id LEFT JOIN billing_invoices i ON i.milestone_id=m.id
                WHERE i.id IS NULL AND m.amount>0 ORDER BY m.id DESC",[$client]);
        }
        return compact('versions','projects','milestones')+['currencies'=>Proposal::CURRENCIES,
            'pilot'=>\App\Payments\IdentityPilot::current()];
    }
}
