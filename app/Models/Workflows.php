<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\Identity;
use DomainException;

final class Workflows
{
    public const SCHEMA=[
        'studio_flows'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,event VARCHAR(32),filter_name VARCHAR(50),minutes INT,
            action VARCHAR(16),owner INT NULL,body TEXT,enabled TINYINT DEFAULT 0,approved_by INT NULL,
            activated DATETIME NULL,archived TINYINT DEFAULT 0,issue VARCHAR(100) DEFAULT ''",
        'studio_runs'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,flow_id BIGINT,record_id BIGINT,binding CHAR(32) DEFAULT '',
            due DATETIME,updated DATETIME,state VARCHAR(24) DEFAULT 'queued',attempts INT DEFAULT 0,
            UNIQUE KEY one_run(flow_id,record_id),INDEX(state,due)",
    ];

    public static function overview(): array
    {
        $catalog=WorkflowCatalog::options();
        $agents=in_array('assign',$catalog['assignment']['actions']??[],true)?Inquiry::owners():[];
        $rules=[];$history=[];$allowed=[];
        foreach(db()->fetchAll("SELECT f.*,
            (SELECT COUNT(*) FROM studio_runs WHERE flow_id=f.id AND state IN ('queued','retry','sending')) pending,
            (SELECT COUNT(*) FROM studio_runs WHERE flow_id=f.id AND state IN ('completed','submitted')) completed
            FROM studio_flows f ORDER BY id DESC") as $row) {
            if (!WorkflowCatalog::permitted($row)) continue;
            $allowed[]=(int)$row['id'];
            if (!$row['archived']) $rules[]=$row;
        }
        if ($allowed) {
            $ids=implode(',',array_fill(0,count($allowed),'?'));
            $history=db()->fetchAll("SELECT id,flow_id,record_id,state,due,updated,attempts FROM studio_runs
                WHERE flow_id IN ($ids) ORDER BY updated DESC,id DESC LIMIT 50",$allowed);
        }
        return compact('catalog','agents','rules','history');
    }

    private static function input(array $data): array
    {
        $rule=['event'=>(string)($data['event']??''),'filter_name'=>(string)($data['filter_name']??''),
            'action'=>(string)($data['effect']??''),'minutes'=>$data['minutes']??null,'body'=>trim((string)($data['body']??'')),'owner'=>null];
        if (!WorkflowCatalog::permitted($rule)) throw new DomainException('Choose an authorized trigger, condition and action.');
        if (!is_numeric($rule['minutes']) || !ctype_digit((string)$rule['minutes']) || $rule['minutes']>43200) throw new DomainException('Choose a delay of 0–43200 minutes.');
        if ($rule['action']==='assign') {
            $owner=(int)($data['owner']??0);
            if (!in_array($owner,array_map('intval',array_column(Inquiry::owners(),'id')),true)) throw new DomainException('Select an active inquiry owner.');
            $rule['owner']=$owner;$rule['body']='Assign unowned inquiry';
        }
        if (!$rule['body'] || mb_strlen($rule['body'])>($rule['action']==='welcome'?1500:120)) throw new DomainException('Check the action message.');
        return $rule;
    }

    public static function change(string $command,int $id,array $data): string
    {
        if ($command==='createFlow'||($command==='simulate'&&!$id)) {
            $flow=self::input($data);
            if ($command==='createFlow') {
                if (db()->fetchValue('SELECT COUNT(*) FROM studio_flows WHERE archived=0')>=50) throw new DomainException('Archive an existing workflow first.');
                db()->insert('studio_flows',$flow);
                return 'Paused workflow saved.';
            }
        } elseif ($command==='simulate') {
            $flow=db()->fetchOne('SELECT * FROM studio_flows WHERE id=? AND archived=0',[$id]);
            if (!$flow || !WorkflowCatalog::permitted($flow)) throw new DomainException('Workflow unavailable.');
        }
        if ($command==='simulate') {
            WorkflowCatalog::prepare($flow['event']);
            [$table,$where]=WorkflowCatalog::source($flow);
            $count=db()->fetchValue("SELECT COUNT(*) FROM $table x WHERE $where");
            $note=$flow['event']==='welcome'?' Only future confirmations will run.':' Already processed records will be excluded.';
            $summary=(int)$count===1?'1 record matches':"$count records match";
            return "$summary the condition now.$note No actions taken.";
        }
        $run=0;
        if ($command==='retryFlow') {
            $run=$id;
            $id=(int)db()->fetchValue('SELECT flow_id FROM studio_runs WHERE id=?',[$run]);
        }
        return Identity::transaction(function() use($command,$id,$run){
            $flow=db()->fetchOne('SELECT * FROM studio_flows WHERE id=? AND archived=0 FOR UPDATE',[$id]);
            if (!$flow || !WorkflowCatalog::permitted($flow)) throw new DomainException('Workflow unavailable.');
            if ($command==='enable' && !$flow['enabled']) {
                if ($flow['action']==='welcome' && !StudioJobs::ready()) throw new DomainException('Enable secure newsletter delivery first.');
                db()->query("UPDATE studio_flows SET approved_by=?,activated=UTC_TIMESTAMP(),enabled=1,issue='' WHERE id=?",[auth_id(),$id]);
                return 'Workflow activated.';
            }
            if ($command==='disable' && $flow['enabled']) {
                db()->query('UPDATE studio_flows SET enabled=0 WHERE id=?',[$id]);
                db()->query("UPDATE studio_runs SET state='cancelled',updated=UTC_TIMESTAMP() WHERE flow_id=? AND state IN ('queued','retry','failed')",[$id]);
                return 'Workflow paused. Waiting runs cancelled.';
            }
            if ($command==='archive' && !$flow['enabled']) {
                db()->query('UPDATE studio_flows SET archived=1 WHERE id=?',[$id]);
                return 'Workflow archived.';
            }
            if ($command==='retryFlow' && $flow['enabled'] && db()->query("UPDATE studio_runs SET state='retry',due=UTC_TIMESTAMP(),
                updated=UTC_TIMESTAMP() WHERE id=? AND flow_id=? AND state='failed'",[$run,$id])->rowCount()) return 'Retry scheduled.';
            throw new DomainException('Workflow state changed. Refresh and try again.');
        });
    }
}
