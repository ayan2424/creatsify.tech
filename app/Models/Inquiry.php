<?php
declare(strict_types=1);
namespace App\Models;

final class Inquiry
{
    public const STATES = ['new'=>'New','in_discussion'=>'In discussion','converted'=>'Converted','closed'=>'Closed'];
    public const NEXT = ['new'=>['in_discussion','closed'],'in_discussion'=>['closed'],'closed'=>['in_discussion'],'converted'=>[]];

    public static function ensureColumnsExist(): void
    {
        static $ready = false;
        if ($ready) return;
        $fields = ['company'=>'VARCHAR(150)','budget'=>'VARCHAR(50)','timeline'=>'VARCHAR(80)','inquiry_kind'=>'VARCHAR(60)',
            'estimate_json'=>'MEDIUMTEXT','owner_id'=>'INT','archived_at'=>'DATETIME','revision'=>'INT NOT NULL DEFAULT 0'];
        try {
            db()->query('SELECT '.implode(',',array_keys($fields)).' FROM inquiries LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S22') throw $e;
            foreach ($fields as $name=>$type) {
                try {
                    db()->query("ALTER TABLE inquiries ADD COLUMN $name $type");
                } catch (\PDOException $race) {
                    if ($race->getCode()!=='42S21') throw $race;
                }
            }
        }
        try {
            db()->query('SELECT id FROM inquiry_history LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS inquiry_history (
                id BIGINT AUTO_INCREMENT PRIMARY KEY, inquiry_id INT NOT NULL, actor_id INT NOT NULL,
                revision INT NOT NULL, description VARCHAR(200) NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY inquiry_version(inquiry_id,revision)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $ready = true;
    }

    public static function owners(): array
    {
        $users=db()->fetchAll("SELECT u.id,u.name,u.role,r.permissions FROM users u LEFT JOIN roles r ON r.slug=u.role
            WHERE u.status='active' ORDER BY u.name");
        $owners=[];
        foreach ($users as $user) {
            $grants=\App\Helpers\DeskAccess::grants($user['role'],$user['permissions']);
            if(in_array('inquiries.view',$grants['permissions'],true)) $owners[]=['id'=>$user['id'],'name'=>$user['name']];
        }
        return $owners;
    }

    private static function filter(array $filters): array
    {
        self::ensureColumnsExist();
        $params = [];
        $where = [!empty($filters['archive'])?'archived_at IS NOT NULL':'archived_at IS NULL'];
        if (!empty($filters['status'])) {
            $where[] = 'status=:status';
            $params['status'] = $filters['status'];
        }
        if (($filters['owner'] ?? '')==='unassigned') $where[] = 'owner_id IS NULL';
        elseif (!empty($filters['owner'])) {
            $where[] = 'owner_id=:owner';
            $params['owner'] = (int)$filters['owner'];
        }
        if (($filters['search'] ?? '')!=='') {
            $where[] = DeskPage::matchColumns(['name','email','company','project_type'],$filters['search'],$params);
        }
        return ['FROM inquiries WHERE '.implode(' AND ',$where),$params];
    }

    public static function page(array $filters,DeskPage $pager): array
    {
        [$from,$params] = self::filter($filters);
        $limit = $pager->limit($from,$params);
        return db()->fetchAll("SELECT * $from ORDER BY id DESC $limit",$params);
    }

    public static function export(array $filters): \Generator
    {
        [$from,$params] = self::filter($filters);
        $before = PHP_INT_MAX;
        do {
            $rows = db()->fetchAll("SELECT id,name,email,company,project_type,status,owner_id,created_at $from
                AND id<:before ORDER BY id DESC LIMIT 100",$params+['before'=>$before]);
            foreach ($rows as $row) {
                $before = (int)$row['id'];
                yield $row;
            }
        } while (count($rows)===100);
    }

    public static function findById(int $id): ?array
    {
        self::ensureColumnsExist();
        return db()->fetchOne('SELECT * FROM inquiries WHERE id=? AND archived_at IS NULL',[$id]);
    }

    public static function create(array $data): int
    {
        self::ensureColumnsExist();
        $data['created_at'] = date('Y-m-d H:i:s');
        return (int)db()->insert('inquiries',$data);
    }

    public static function countByStatus(string $status='new'): int
    {
        self::ensureColumnsExist();
        return (int)db()->fetchValue('SELECT COUNT(*) FROM inquiries WHERE status=? AND archived_at IS NULL',[$status]);
    }

    /** Called inside a transaction with the inquiry locked. */
    public static function saveChange(array $row,array $values,string $description,int $actor): void
    {
        $version = (int)$row['revision']+1;
        db()->update('inquiries',$values+['revision'=>$version],'id=:id',['id'=>$row['id']]);
        db()->insert('inquiry_history',['inquiry_id'=>$row['id'],'revision'=>$version,'actor_id'=>$actor,'description'=>$description]);
    }

    public static function change(int $id,int $revision,string $action,string $value,int $actor): string
    {
        self::ensureColumnsExist();
        db()->beginTransaction();
        try {
            // Re-check assignment under the row lock, including each item in a bulk update.
            $scope = \App\Helpers\DeskRows::where('inquiries');
            $row = db()->fetchOne("SELECT * FROM inquiries WHERE id=? AND $scope FOR UPDATE",[$id]);
            $reason = 'changed';
            if (!$row || (int)$row['revision']!==$revision || (bool)$row['archived_at']!==($action==='restore')) {
                $reason = 'stale';
            } elseif ($action==='assign') {
                $owners = array_column(self::owners(),'name','id');
                if (!in_array($row['status'],['new','in_discussion'],true)) $reason='finished';
                elseif ($value!=='0' && !isset($owners[$value])) $reason='invalid';
                elseif ((int)$row['owner_id']===(int)$value) $reason='unchanged';
                else self::saveChange($row,['owner_id'=>$value==='0'?null:(int)$value],
                    $value==='0'?'Unassigned':'Assigned to '.mb_substr($owners[$value],0,140),$actor);
            } elseif ($action==='status' && in_array($value,self::NEXT[$row['status']] ?? [],true)) {
                self::saveChange($row,['status'=>$value],self::STATES[$row['status']].' → '.self::STATES[$value],$actor);
            } elseif ($action==='restore' || $action==='archive') {
                self::saveChange($row,['archived_at'=>$action==='archive'?date('Y-m-d H:i:s'):null],
                    $action==='archive'?'Archived':'Restored',$actor);
            } else $reason = 'invalid';
            db()->commit();
            return $reason;
        } catch (\Throwable $error) {
            db()->rollback();
            throw $error;
        }
    }
}
