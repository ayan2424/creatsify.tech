<?php
declare(strict_types=1);
namespace App\Models;

use InvalidArgumentException;

/** Append-only editorial history. Private source references never enter public JSON. */
final class ProjectCase
{
    public const LIMITS = ['industry'=>60,'problem'=>600,'solution'=>900,'evidence'=>500,'outcome'=>500];

    public static function ensure(): void
    {
        db()->query("CREATE TABLE IF NOT EXISTS project_case_revisions (
            project_id INT NOT NULL, revision INT NOT NULL, action VARCHAR(12) NOT NULL,
            blocks TEXT NOT NULL, source_ref VARCHAR(160) NOT NULL, author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(project_id,revision)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function published(): array
    {
        try {
            $rows=db()->fetchAll("SELECT c.project_id,c.blocks FROM project_case_revisions c
                JOIN (SELECT project_id,MAX(revision) AS latest FROM project_case_revisions
                      WHERE action IN ('publish','withdraw') GROUP BY project_id) r
                ON r.project_id=c.project_id AND r.latest=c.revision WHERE c.action='publish'");
        } catch (\PDOException $e) {
            if ($e->getCode()==='42S02') return [];
            throw $e;
        }
        $cases=[];
        foreach ($rows as $row) {
            $cases[$row['project_id']]=array_intersect_key(json_decode($row['blocks'],true),self::LIMITS);
        }
        return $cases;
    }

    public static function history(int $id): array
    {
        self::ensure();
        $rows=db()->fetchAll('SELECT revision,action,blocks,source_ref,created_at FROM project_case_revisions
            WHERE project_id=? ORDER BY revision DESC LIMIT 20',[$id]);
        foreach ($rows as &$row) $row['blocks']=json_decode($row['blocks'],true);
        return $rows;
    }

    public static function save(int $id,int $version,string $action,array $fields,bool $approved,int $user): void
    {
        if (!in_array($action,['draft','publish','withdraw'],true)) throw new InvalidArgumentException('Choose a case action.');
        if ($action==='publish' && !$approved) throw new InvalidArgumentException('Confirm evidence and permission.');
        $data=[];
        foreach (self::LIMITS+['source_ref'=>160] as $key=>$limit) {
            $value=$action==='withdraw' ? '' : ($fields[$key]??'');
            if (!is_string($value) || mb_strlen($value)>$limit || ($action==='publish' && trim($value)==='')) {
                throw new InvalidArgumentException("Check $key before publishing.");
            }
            $data[$key]=trim($value);
        }
        $ref=$data['source_ref'];
        unset($data['source_ref']);
        self::ensure();
        db()->beginTransaction();
        try {
            if (!db()->fetchValue('SELECT id FROM projects WHERE id=? FOR UPDATE',[$id])) throw new InvalidArgumentException('Project not found.');
            $last=(int)db()->fetchValue('SELECT MAX(revision) FROM project_case_revisions WHERE project_id=?',[$id]);
            if ($version!==$last) throw new InvalidArgumentException('A newer revision exists. Reopen the project.');
            db()->query('INSERT INTO project_case_revisions (project_id,revision,action,blocks,source_ref,author_id)
                VALUES (?,?,?,?,?,?)',[$id,$last+1,$action,json_encode($data,JSON_THROW_ON_ERROR),$ref,$user]);
            db()->commit();
        } catch (\Throwable $error) {
            db()->rollback();
            throw $error;
        }
    }
}
