<?php
declare(strict_types=1);
namespace App\Portal;

use App\Models\{Billing,Contract,Proposal};
use App\Payments\{Orders,Settings};

final class Accounts
{
    public static function ensure(): void
    {
        Billing::ensure();
        Orders::ensure();
        Contract::ensure();
        Proposal::ensure();
    }

    public static function documents(int $client): array
    {
        $docs=[];
        foreach (['proposal','contract'] as $type) {
            $rows=db()->fetchAll("SELECT v.title,v.revision,v.snapshot,r.closed,r.signer,r.snapshot_digest FROM {$type}_versions v
                JOIN {$type}_reviews r ON r.version_id=v.id AND r.state='accepted' AND r.verified IS NOT NULL
                WHERE v.client_id=? ORDER BY r.closed DESC",[$client]);
            foreach ($rows as $row) {
                if (!hash_equals($row['snapshot_digest'],hash('sha256',$row['snapshot']))) continue;
                $snapshot=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
                $fields=$type==='contract'?['terms','kind','renewal']:['lines','scope','exclusions','revisions','milestones','timeline','currency','subtotal','total','rate','tax','discount'];
                unset($row['snapshot_digest'],$row['snapshot']);
                $docs[]=$row+['type'=>$type]+array_intersect_key($snapshot,array_flip($fields));
            }
        }
        return $docs;
    }

    private const FIELDS='id,title,currency,total_minor,paid_minor,credit_minor,cancelled,due_date,created_at';

    public static function read(int $client,int $page=1): array
    {
        $pages=max(1,(int)ceil(db()->fetchValue('SELECT COUNT(*) FROM billing_invoices WHERE client_id=?',[$client])/10));
        $page=min($pages,max(1,$page));
        $offset=($page-1)*10;
        $items=db()->fetchAll('SELECT '.self::FIELDS.",snapshot FROM billing_invoices WHERE client_id=? ORDER BY id DESC LIMIT 10 OFFSET $offset",[$client]);
        $settings=Settings::current();
        foreach ($items as &$item) {
            $id=(int)$item['id'];
            $item['number']=Billing::number($id);
            $item['balance_minor']=$balance=Billing::balance($item);
            $item['entries']=self::entries($id);
            $methods=$balance>0?Orders::methods($settings,$item+['balance'=>$balance]):[];
            unset($item['snapshot']);
            $item['methods']=array_column(array_filter($methods,fn($method)=>$method['mode']!=='sandbox'),'label');
        }
        $cycles=db()->fetchAll('SELECT i.title,c.kind,c.months,c.next_due,c.enabled FROM payment_cycles c JOIN billing_invoices i ON c.invoice_id=i.id WHERE i.client_id=? ORDER BY c.next_due',[$client]);
        return compact('items','cycles','page','pages')+['documents'=>self::documents($client)];
    }

    private static function entries(int $id): array
    {
        return db()->fetchAll("SELECT id,kind,amount_minor,created_at FROM billing_entries WHERE invoice_id=? AND kind IN ('payment','refund','credit') ORDER BY id DESC",[$id]);
    }

    public static function invoice(int $client,int $id): array
    {
        $row=db()->fetchOne('SELECT '.self::FIELDS.',snapshot FROM billing_invoices WHERE client_id=? AND id=?',[$client,$id]);
        if (!$row) throw new \DomainException('Invoice unavailable.',404);
        $balance=Billing::balance($row);
        $doc=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
        unset($row['snapshot']);
        return $row+['entries'=>self::entries($id),'document'=>$doc,'number'=>Billing::number($id),
            'balance_minor'=>$balance,'status'=>$row['cancelled']?'Cancelled':($balance?'Outstanding':'Settled')];
    }
}
