<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class ClientWorkspace
{
    public static function ensure(): void
    {
        try {
            db()->query('SELECT 1 FROM crm_contacts LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS crm_contacts (
                id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL,
                name VARCHAR(150) NOT NULL, position VARCHAR(80) NOT NULL,
                email VARCHAR(150) NOT NULL, phone VARCHAR(50) NOT NULL,
                revision INT NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY contact_address (client_id,email),
                FOREIGN KEY (client_id) REFERENCES crm_clients(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private static function client(int $id, bool $lock=false): array
    {
        $row=db()->fetchOne('SELECT * FROM crm_clients WHERE id=? AND '.DeskRows::where('clients')
            .($lock?' FOR UPDATE':''),[$id]);
        if (!$row) throw new \DomainException('Client unavailable.',404);
        return $row;
    }

    public static function notesAllowed(array $client,string $action='view'): bool
    {
        return DeskAccess::can('notes.'.$action) && (DeskAccess::scope('notes')==='all'
            || (int)$client['assigned_to']===auth_id());
    }

    public static function contact(int $clientId,array $input,bool $remove=false): void
    {
        if (!DeskAccess::can($remove?'clients.delete':'clients.edit')) {
            throw new \DomainException('Contact changes are restricted.',403);
        }
        $id=(int)($input['contact']??0);
        $version=(int)($input['revision']??-1);
        db()->beginTransaction();
        try {
            $client=self::client($clientId,true);
            if ($remove) {
                $changed=db()->query('DELETE FROM crm_contacts WHERE client_id=? AND id=? AND revision=?',[$clientId,$id,$version]);
            } else {
                $fields=[];
                foreach (['name'=>150,'position'=>80,'email'=>150,'phone'=>50] as $field=>$length) {
                    $value=$input[$field]??'';
                    if (!is_string($value) || mb_strlen($value)>$length) throw new \DomainException("Check the $field field.");
                    $fields[$field]=trim($value);
                }
                if ($fields['name']==='' || !filter_var($fields['email'],FILTER_VALIDATE_EMAIL)) {
                    throw new \DomainException('Enter a name and a valid email address.');
                }
                if (strcasecmp((string)$client['email'],$fields['email'])===0 ||
                    db()->fetchValue('SELECT id FROM crm_contacts WHERE client_id=? AND email=? AND id<>?',[$clientId,$fields['email'],$id])) {
                    throw new \DomainException('This email already belongs to a contact on this account.',409);
                }
                if ($id) {
                    $changed=db()->query('UPDATE crm_contacts SET name=?,position=?,email=?,phone=?,revision=revision+1 WHERE client_id=? AND id=? AND revision=?',
                        [...array_values($fields),$clientId,$id,$version]);
                } else {
                    if ((int)db()->fetchValue('SELECT COUNT(*) FROM crm_contacts WHERE client_id=?',[$clientId])>=30) {
                        throw new \DomainException('This client already has 30 additional contacts.');
                    }
                    db()->insert('crm_contacts',['client_id'=>$clientId]+$fields);
                }
            }
            if (isset($changed) && !$changed->rowCount()) throw new \DomainException('Contact changed or unavailable. Reload this client.',409);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    /** Each source uses its own permission and assignment predicate before counting or paging. */
    public static function activity(int $id,string $filter='',int $page=1): array
    {
        $client=self::client($id);
        $contacts=db()->fetchAll('SELECT id,name,position,email,phone,revision FROM crm_contacts WHERE client_id=? ORDER BY name,id',[$id]);
        $sources=[];
        $notes=self::notesAllowed($client);
        if ($notes) {
            $base="SELECT id,id AS target,title,type AS state,created_at AS stamp FROM crm_notes WHERE client_id=? AND ".DeskRows::where('notes');
            $sources['meetings']=[$base." AND type='meeting'",$id];
            $sources['notes']=[$base." AND type<>'meeting'",$id];
        }
        if (DeskAccess::can('tickets.view')) {
            $sources['tickets']=['SELECT id,id AS target,subject AS title,status AS state,created_at AS stamp FROM crm_tickets WHERE client_id=? AND '.DeskRows::where('tickets'),$id];
        }
        if (DeskAccess::can('agency-projects.view')) {
            $projects='FROM agency_projects WHERE client_id=? AND '.DeskRows::where('agency-projects');
            $sources['projects']=["SELECT id,id AS target,title,status AS state,created_at AS stamp $projects",$id];
            $sources['tasks']=["SELECT id,agency_project_id AS target,title,status AS state,created_at AS stamp
                FROM agency_project_tasks WHERE agency_project_id IN (SELECT id $projects)",$id];
        }
        // A matching email is not evidence that an inquiry belongs to this account.
        if (DeskAccess::can('inquiries.view') && !empty($client['inquiry_id'])) {
            $sources['inquiries']=["SELECT id,id AS target,COALESCE(NULLIF(project_type,''),name) AS title,status AS state,created_at AS stamp
                FROM inquiries WHERE id=? AND ".DeskRows::where('inquiries'),(int)$client['inquiry_id']];
        }
        $lifetime=ClientHistory::extend($sources,$client);
        $counts=$parts=$params=[];
        foreach ($sources as $kind=>[$sql,$param]) {
            $counts[$kind]=(int)db()->fetchValue("SELECT COUNT(*) FROM ($sql) records",[$param]);
            if ($filter!=='' && $kind!==$filter) continue;
            $parts[]="SELECT '$kind' AS kind,id,target,CONVERT(title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                CONVERT(state USING utf8mb4) COLLATE utf8mb4_unicode_ci AS state,stamp FROM ($sql) records";
            $params[]=$param;
        }
        $total=$filter===''?array_sum($counts):($counts[$filter]??0);
        $pages=max(1,(int)ceil($total/10));
        $page=max(1,min($pages,$page));
        $offset=($page-1)*10;
        $events=$total ? db()->fetchAll(implode(' UNION ALL ',$parts)." ORDER BY stamp DESC,kind,id DESC LIMIT 10 OFFSET $offset",$params) : [];
        $canLog=$notes && self::notesAllowed($client,'create');
        return compact('lifetime','contacts','counts','events','total','page','pages','canLog');
    }
}
