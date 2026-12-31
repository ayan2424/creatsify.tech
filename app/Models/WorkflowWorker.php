<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\Mailer;
use App\Portal\Identity;

final class WorkflowWorker
{
    public static function tick(): void
    {
        db()->query("UPDATE studio_runs SET state='uncertain',updated=UTC_TIMESTAMP()
            WHERE state='sending' AND updated<UTC_TIMESTAMP()-INTERVAL 2 HOUR");
        foreach (db()->fetchAll('SELECT id,event FROM studio_flows WHERE enabled=1 AND archived=0 ORDER BY id') as $rule) {
            try {
                WorkflowCatalog::prepare($rule['event']);
                self::discover((int)$rule['id']);
            } catch (\Throwable) {
                db()->query("UPDATE studio_flows SET issue='Check source availability and worker permissions.' WHERE id=?",[$rule['id']]);
            }
        }
        $rows=db()->fetchAll("SELECT id,flow_id FROM studio_runs WHERE state IN ('queued','retry') AND due<=UTC_TIMESTAMP() ORDER BY due,id LIMIT 25");
        foreach ($rows as $job) self::process((int)$job['flow_id'],(int)$job['id']);
    }

    public static function discover(int $id): void
    {
        Identity::transaction(function() use($id){
            $rule=db()->fetchOne('SELECT * FROM studio_flows WHERE id=? AND enabled=1 FOR UPDATE',[$id]);
            if (!$rule) return;
            if (!WorkflowCatalog::approved($rule)) {
                db()->query("UPDATE studio_flows SET issue='Approval expired. Pause and reapprove.' WHERE id=?",[$id]);
                return;
            }
            [$table,$where]=WorkflowCatalog::source($rule);
            $binding="''";
            $params=[$id,$rule['minutes']];
            if ($rule['event']==='welcome') {
                $binding='x.nonce';
                $where.=' AND x.confirmed>?';
                $params[]=$rule['activated'];
            }
            $params[]=$id;
            db()->query("INSERT INTO studio_runs(flow_id,record_id,binding,due,updated)
                SELECT ?,x.id,$binding,DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? MINUTE),UTC_TIMESTAMP() FROM $table x
                WHERE $where AND NOT EXISTS(SELECT 1 FROM studio_runs j WHERE j.flow_id=? AND j.record_id=x.id)
                ORDER BY x.id LIMIT 50 ON DUPLICATE KEY UPDATE record_id=VALUES(record_id)",$params);
            db()->query("UPDATE studio_flows SET issue='' WHERE id=?",[$id]);
        });
    }

    private static function finish(int $id,string $state): void
    {
        db()->query('UPDATE studio_runs SET state=?,updated=UTC_TIMESTAMP() WHERE id=?',[$state,$id]);
    }

    public static function process(int $flow,int $id): void
    {
        try {
            $mail=Identity::transaction(function() use($flow,$id) {
                $rule=db()->fetchOne('SELECT * FROM studio_flows WHERE id=? FOR UPDATE',[$flow]);
                $job=db()->fetchOne("SELECT * FROM studio_runs WHERE flow_id=? AND id=? AND state IN ('queued','retry')
                    AND due<=UTC_TIMESTAMP() FOR UPDATE",[$flow,$id]);
                if (!$job) return null;
                if (!$rule || !$rule['enabled'] || !WorkflowCatalog::approved($rule)) {
                    self::finish($id,'cancelled');
                    return null;
                }
                [$table,$where]=WorkflowCatalog::source($rule);
                $record=(int)$job['record_id'];
                $fields=match($rule['action']){
                    'assign'=>'id,revision,owner_id',
                    'welcome'=>'id,email,nonce,confirmed',
                    default=>'id',
                };
                $row=db()->fetchOne("SELECT $fields FROM $table x WHERE x.id=? AND $where FOR UPDATE",[$record]);
                db()->query('UPDATE studio_runs SET attempts=attempts+1 WHERE id=?',[$id]);
                if (!$row) {
                    self::finish($id,'skipped');
                    return null;
                }
                if ($rule['action']==='welcome') {
                    if ($row['nonce']!==$job['binding'] || $row['confirmed']<=$rule['activated'] ||
                        db()->fetchValue('SELECT 1 FROM inbox_suppression WHERE address=?',[InboxDispatch::address($row['email'])])) {
                        self::finish($id,'skipped');
                        return null;
                    }
                    if (!StudioJobs::ready()) {
                        self::finish($id,'failed');
                        return null;
                    }
                    $link=rtrim((string)env('APP_URL'),'/').'/#newsletter-unsubscribe-'.StudioJobs::token($row,'unsubscribe',(string)env('NEWSLETTER_KEY'));
                    self::finish($id,'sending');
                    return [$row['email'],'Welcome to Creatsify',nl2br(htmlspecialchars($rule['body'],ENT_QUOTES,'UTF-8')).
                        '<p><a href="'.htmlspecialchars($link,ENT_QUOTES,'UTF-8').'">Unsubscribe</a></p>',$rule['body']."\n".$link];
                }
                if ($rule['action']==='assign') {
                    if (!in_array((int)$rule['owner'],array_map('intval',array_column(Inquiry::owners(),'id')),true)) {
                        self::finish($id,'failed');
                        return null;
                    }
                    Inquiry::saveChange($row,['owner_id'=>$rule['owner']],"Assigned by workflow #$flow",(int)$rule['approved_by']);
                } else WorkflowCatalog::notify($rule,$record);
                self::finish($id,'completed');
                return null;
            });
        } catch (\Throwable) {
            // Transaction rolled back. Only failures before an external call are retryable.
            db()->query("UPDATE studio_runs SET state=IF(attempts>=2,'failed','retry'),due=UTC_TIMESTAMP()+INTERVAL 5 MINUTE,
                attempts=attempts+1,updated=UTC_TIMESTAMP() WHERE id=? AND flow_id=? AND state IN ('queued','retry')",[$id,$flow]);
            return;
        }
        if ($mail) {
            try {$accepted=(new Mailer())->send(...$mail);}
            catch (\Throwable) {$accepted=false;}
            self::finish($id,$accepted?'submitted':'uncertain');
        }
    }
}
