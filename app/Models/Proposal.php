<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskRows,DeskAccess};

/** Internal drafts only. A revision is a snapshot, never a mutable client record. */
final class Proposal
{
    public const CURRENCIES=['USD','PKR','EUR','GBP','CAD','AUD','AED','SAR','INR','SGD'];

    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM proposal_versions LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS proposal_versions (
                id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL,
                series CHAR(32) NOT NULL, revision INT NOT NULL,
                author_id INT NOT NULL, title VARCHAR(140) NOT NULL,
                total_minor BIGINT NOT NULL, currency CHAR(3) NOT NULL,
                snapshot MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY version (series,revision), INDEX by_client(client_id,id),
                FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        ProposalReview::ensure();
    }

    public static function client(int $id,string $action,bool $lock=false): array
    {
        if (!DeskAccess::can("proposals.$action") || !DeskAccess::can('clients.view')) {
            throw new \DomainException('Proposal access required.',403);
        }
        $row=db()->fetchOne('SELECT name,company,email,assigned_to FROM crm_clients WHERE id=? AND '.DeskRows::where('clients')
            .($lock?' FOR UPDATE':''),[$id]);
        if (!$row || (DeskAccess::scope('proposals')==='assigned' && (int)$row['assigned_to']!==auth_id())) {
            throw new \DomainException('Client unavailable.',404);
        }
        unset($row['assigned_to']);
        return $row;
    }

    private static function text(mixed $value,int $max,bool $required=false): string
    {
        if (!is_string($value) || mb_strlen($value)>$max || ($required && trim($value)==='')) {
            throw new \DomainException("Check required entries and text length (up to $max characters).");
        }
        return trim($value);
    }

    private static function minor(mixed $amount): int
    {
        if (!is_string($amount) || !preg_match('/^([0-9]{1,10})(?:[.]([0-9]{1,2}))?$/D',$amount,$match)) {
            throw new \DomainException('Use non-negative numbers with up to two decimal places.');
        }
        return (int)$match[1]*100+(int)str_pad($match[2]??'',2,'0');
    }

    public static function calculate(array $input): array
    {
        $currency=$input['currency']??null;
        if (!in_array($currency,self::CURRENCIES,true)) throw new \DomainException('Choose an available currency.');
        $items=$input['lines']??null;
        if (!is_array($items) || !$items || count($items)>30) throw new \DomainException('Include 1–30 items.');
        $lines=[];
        $subtotal=0;
        foreach ($items as $item) {
            $description=self::text($item['description']??'',180,true);
            $qty=filter_var($item['qty']??null,FILTER_VALIDATE_INT);
            if (!$qty || $qty<1 || $qty>10000) throw new \DomainException('Use whole quantities from 1 to 10,000.');
            $price=self::minor($item['price']??null);
            $amount=$qty*$price;
            $subtotal+=$amount;
            if ($subtotal>999999999999) throw new \DomainException('Subtotal exceeds the draft limit.');
            $line=compact('description','qty','price','amount');
            if (isset($item['catalogue'])) $line['catalogue']=$item['catalogue'];
            $lines[]=$line;
        }
        if (array_column($lines,'catalogue')) ProposalCatalogue::validate($lines,$currency);
        $discount=self::minor($input['discount']??'0');
        $rate=self::minor($input['tax']??'0');
        if ($rate>10000 || $discount>$subtotal) throw new \DomainException('Check the discount and tax rate (0–100%).');
        // Apply one fixed discount, then round tax once, half up, to the nearest minor unit.
        $tax=intdiv(($subtotal-$discount)*$rate+5000,10000);
        $total=$subtotal-$discount+$tax;
        $result=compact('currency','lines','subtotal','discount','rate','tax','total');
        $result['title']=self::text($input['title']??'',140,true);
        foreach (['scope','exclusions','revisions','milestones','timeline'] as $key) {
            $result[$key]=self::text($input[$key]??'',3000,$key==='scope');
        }
        return $result;
    }

    public static function save(int $clientId,array $input): int
    {
        $base=filter_var($input['base']??0,FILTER_VALIDATE_INT);
        if ($base===false || $base<0) throw new \DomainException('Select a valid revision.');
        $template=filter_var($input['template']??0,FILTER_VALIDATE_INT);
        if ($template===false || $template<0 || ($template && $base)) throw new \DomainException('Invalid template selection.');
        if ($template) ProposalTemplate::ensure();
        db()->beginTransaction();
        try {
            $client=self::client($clientId,$base?'edit':'create',true);
            $series=bin2hex(random_bytes(16));
            $revision=1;
            if ($base) {
                $old=db()->fetchOne('SELECT series,revision,snapshot FROM proposal_versions WHERE client_id=? AND id=?',[$clientId,$base]);
                if (!$old) throw new \DomainException('Draft unavailable.',404);
                ProposalReview::invalidate($base);
                $series=$old['series'];
                $revision=(int)$old['revision']+1;
                if (db()->fetchValue('SELECT id FROM proposal_versions WHERE series=? AND revision>=?',[$series,$revision])) {
                    throw new \DomainException('A newer revision exists. Open it before editing.',409);
                }
            }
            $snapshot=self::calculate($input)+['client'=>$client];
            $source=$base ? (json_decode($old['snapshot'],true,512,JSON_THROW_ON_ERROR)['template']??null)
                : ($template ? ProposalTemplate::source($template) : null);
            if ($source) $snapshot['template']=$source;
            $id=db()->insert('proposal_versions',['client_id'=>$clientId,'series'=>$series,'revision'=>$revision,
                'author_id'=>auth_id(),'title'=>$snapshot['title'],'total_minor'=>$snapshot['total'],'currency'=>$snapshot['currency'],
                'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR)]);
            db()->commit();
            return (int)$id;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    /** Only within the locked parent deletion. Never delete a version created after confirmation. */
    public static function removeClientDrafts(int $clientId,int $confirmed): void
    {
        $latest=(int)db()->fetchValue('SELECT MAX(id) FROM proposal_versions WHERE client_id=?',[$clientId]);
        if (!$latest) return;
        self::client($clientId,'delete',true);
        if ($latest!==$confirmed) throw new \DomainException('Linked drafts changed. Reload before deleting.',409);
        if (db()->fetchValue('SELECT r.id FROM proposal_reviews r JOIN proposal_versions v ON v.id=r.version_id WHERE v.client_id=? LIMIT 1',[$clientId])) {
            throw new \DomainException('This client has issued proposals. Their review history must be retained.',409);
        }
        db()->query('DELETE FROM proposal_versions WHERE client_id=?',[$clientId]);
    }

    public static function history(int $clientId,int $page): array
    {
        self::client($clientId,'view');
        $pages=max(1,(int)ceil(db()->fetchValue('SELECT COUNT(*) FROM proposal_versions WHERE client_id=?',[$clientId])/6));
        $page=min($pages,max(1,$page));
        $offset=($page-1)*6;
        $rows=db()->fetchAll("SELECT v.id,v.title,v.revision,v.currency,v.total_minor,v.created_at,
            (SELECT IF(r.state='pending' AND r.expires<=UNIX_TIMESTAMP(),'expired',r.state)
              FROM proposal_reviews r WHERE r.version_id=v.id ORDER BY r.id DESC LIMIT 1) AS review_state,
            NOT EXISTS(SELECT 1 FROM proposal_versions n WHERE n.series=v.series AND n.revision>v.revision) AS latest
            FROM proposal_versions v WHERE v.client_id=? ORDER BY v.id DESC LIMIT 6 OFFSET $offset",[$clientId]);
        return compact('rows','page','pages')+['currencies'=>self::CURRENCIES];
    }

    public static function read(int $clientId,int $id,bool $pdf=false): array
    {
        self::client($clientId,$pdf?'export':'view');
        $row=db()->fetchOne('SELECT revision,snapshot,created_at FROM proposal_versions WHERE client_id=? AND id=?',[$clientId,$id]);
        if (!$row) throw new \DomainException('Draft unavailable.',404);
        return json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR)+['revision'=>$row['revision'],'created'=>$row['created_at']];
    }
}
