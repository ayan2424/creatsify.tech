<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class Contract
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM contract_versions LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS contract_versions (
                id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL,
                series CHAR(32) NOT NULL, revision INT NOT NULL, author_id INT NOT NULL,
                title VARCHAR(140) NOT NULL, kind VARCHAR(20) NOT NULL, renewal DATE NULL,
                snapshot MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY series_revision(series,revision), INDEX by_client(client_id,id), INDEX renewals(renewal),
                FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        ContractReview::ensure();
    }

    public static function client(int $id,string $action,bool $lock=false): array
    {
        if (!DeskAccess::can('contracts.view') || !DeskAccess::can("contracts.$action") || !DeskAccess::can('clients.view')) {
            throw new \DomainException('Contract access required.',403);
        }
        $client=db()->fetchOne('SELECT name,company,email,assigned_to FROM crm_clients WHERE id=? AND '.DeskRows::where('clients')
            .($lock?' FOR UPDATE':''),[$id]);
        if (!$client || (DeskAccess::scope('contracts')==='assigned' && (int)$client['assigned_to']!==auth_id())) {
            throw new \DomainException('Client unavailable.',404);
        }
        unset($client['assigned_to']);
        return $client;
    }

    public static function save(int $id,array $input): int
    {
        $base=filter_var($input['base']??0,FILTER_VALIDATE_INT);
        $kind=$input['kind']??null;
        $title=trim(is_string($input['title']??null)?$input['title']:'');
        $terms=trim(is_string($input['terms']??null)?$input['terms']:'');
        $renewal=$input['renewal']??'';
        $signature=($input['signature']??false)===true;
        if ($base===false || $base<0 || !in_array($kind,['Scope','NDA','Maintenance'],true) ||
            $title==='' || mb_strlen($title)>140 || $terms==='' || mb_strlen($terms)>30000) {
            throw new \DomainException('Check the agreement type, title and terms.');
        }
        if ($renewal!=='' && (!is_string($renewal) || !preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D',$renewal,$d)
            || !checkdate((int)$d[2],(int)$d[3],(int)$d[1]))) throw new \DomainException('Enter a valid renewal date.');
        db()->beginTransaction();
        try {
            $client=self::client($id,$base?'edit':'create',true);
            $series=bin2hex(random_bytes(16));
            $revision=1;
            if ($base) {
                $old=db()->fetchOne('SELECT * FROM contract_versions WHERE id=? AND client_id=? FOR UPDATE',[$base,$id]);
                if (!$old || db()->fetchValue('SELECT id FROM contract_versions WHERE series=? AND revision>?',[$old['series'],$old['revision']])) {
                    throw new \DomainException('Open the latest contract revision first.',409);
                }
                $series=$old['series'];
                $revision=1+(int)$old['revision'];
                db()->query("UPDATE contract_reviews SET state='superseded',closed=?,proof_digest=NULL,code_digest=NULL
                    WHERE version_id=? AND state='pending'",[time(),$base]);
            }
            $snapshot=compact('kind','title','terms','renewal','signature','client');
            $version=db()->insert('contract_versions',compact('series','revision','kind','title')+[
                'client_id'=>$id,'author_id'=>auth_id(),'renewal'=>$renewal?:null,'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR)]);
            db()->commit();
            return (int)$version;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function read(int $client,int $version,int $page=1): array
    {
        self::client($client,'view');
        $latest='NOT EXISTS(SELECT 1 FROM contract_versions n WHERE n.series=v.series AND n.revision>v.revision)';
        if ($version) {
            $row=db()->fetchOne("SELECT v.id,v.revision,v.snapshot,$latest AS latest FROM contract_versions v WHERE v.client_id=? AND v.id=?",[$client,$version]);
            if (!$row) throw new \DomainException('Agreement unavailable.',404);
            $snapshot=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
            $digest=hash('sha256',$row['snapshot']);
            unset($row['snapshot']);
            return $row+$snapshot+['digest'=>$digest,'review'=>ContractReview::status($version)];
        }
        $pages=max(1,(int)ceil(db()->fetchValue('SELECT COUNT(*) FROM contract_versions WHERE client_id=?',[$client])/6));
        $page=max(1,min($page,$pages));
        $offset=($page-1)*6;
        $rows=db()->fetchAll("SELECT v.id,v.title,v.kind,v.revision,v.renewal,$latest AS latest,
            (SELECT IF(state='pending' AND expires<=UNIX_TIMESTAMP(),'expired',state) FROM contract_reviews
            WHERE version_id=v.id ORDER BY id DESC LIMIT 1) AS state
            FROM contract_versions v WHERE v.client_id=? ORDER BY v.id DESC LIMIT 6 OFFSET $offset",[$client]);
        // A pending amendment must not suppress a reminder on the last accepted agreement.
        $due=db()->fetchAll("SELECT v.id,v.title,v.renewal FROM contract_versions v JOIN contract_reviews r ON r.version_id=v.id
            WHERE v.client_id=? AND r.state='accepted' AND v.renewal<=CURRENT_DATE + INTERVAL 30 DAY
            AND NOT EXISTS(SELECT 1 FROM contract_versions n JOIN contract_reviews a ON a.version_id=n.id
            WHERE n.series=v.series AND n.revision>v.revision AND a.state='accepted')
            ORDER BY v.renewal LIMIT 6",[$client]);
        return compact('rows','page','pages','due');
    }
}
