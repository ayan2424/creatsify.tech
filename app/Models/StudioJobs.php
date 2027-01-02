<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\Mailer;

/** Marketing and housekeeping jobs are isolated from time-sensitive staff alerts. */
final class StudioJobs
{
    public const EVENTS = [
        'inquiry' => ['New inquiry','inquiries','archived_at IS NULL','inquiries'],
        'ticket' => ['Open ticket','crm_tickets',"status='open'",'crm/tickets'],
        'chat' => ['Waiting for a human','chat_sessions',"status='handoff' AND owner_id IS NULL",'chat'],
        'task' => ['Overdue task','agency_project_tasks',"due_date<CURRENT_DATE AND status<>'done'",'agency-projects'],
        'project' => ['Project delivered','agency_projects',"status='delivered'",'agency-projects'],
    ];

    public static function ensure(bool $temporary=false): void
    {
        $schemas = Newsletter::SCHEMA + Workflows::SCHEMA + [
            'inbox_suppression'=>InboxDispatch::SUPPRESSION,
            'studio_subscribers'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,email VARCHAR(254) UNIQUE NOT NULL,
                state VARCHAR(20) DEFAULT 'pending',segment VARCHAR(50) DEFAULT 'Studio updates',requested DATETIME,
                confirmed DATETIME,unsubscribed DATETIME,nonce CHAR(32),INDEX(state,id)",
            'studio_campaigns'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,subject VARCHAR(160),body TEXT,
                segment VARCHAR(50),scheduled DATETIME,state VARCHAR(20) DEFAULT 'draft',created_at DATETIME DEFAULT CURRENT_TIMESTAMP",
            'studio_rules'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,event VARCHAR(32),minutes INT,label VARCHAR(120),
                enabled TINYINT DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP",
            'studio_jobs'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,kind VARCHAR(24),dedupe VARCHAR(120) UNIQUE,
                source_id BIGINT DEFAULT 0,recipient BIGINT DEFAULT 0,state VARCHAR(24) DEFAULT 'queued',
                due DATETIME,updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX(state,due),INDEX(source_id,kind,state)",
            'studio_worker'=>"id INT PRIMARY KEY,heartbeat DATETIME,cadence VARCHAR(20) DEFAULT 'off',keep_count INT DEFAULT 7",
            'studio_limits'=>"bucket CHAR(64) PRIMARY KEY,hits INT DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP",
        ];
        $type = $temporary?'TEMPORARY ':'';
        foreach ($schemas as $name=>$sql) {
            db()->query("CREATE {$type}TABLE IF NOT EXISTS $name ($sql) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        db()->query('INSERT IGNORE INTO studio_worker(id) VALUES (1)');
    }

    public static function queue(string $kind,string $key,int $source=0,int $recipient=0): int
    {
        return db()->query("INSERT INTO studio_jobs(kind,dedupe,source_id,recipient,due)
            VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id",[$kind,$key,$source,$recipient])->rowCount();
    }

    public static function ready(): bool
    {
        $url = (string) env('APP_URL','');
        return env('NEWSLETTER_ENABLED',false)===true && str_starts_with($url,'https://')
            && filter_var($url,FILTER_VALIDATE_URL) && strlen((string) env('NEWSLETTER_KEY',''))>=32
            && !in_array(setting('smtp_host',''),['','localhost'],true)
            && in_array(setting('smtp_encryption'),['tls','ssl'],true);
    }

    public static function rate(string $identity,int $limit): bool
    {
        $bucket = hash('sha256',$identity.gmdate('YmdH'));
        db()->query('INSERT INTO studio_limits(bucket) VALUES(?) ON DUPLICATE KEY UPDATE hits=hits+1',[$bucket]);
        return db()->fetchValue('SELECT hits FROM studio_limits WHERE bucket=?',[$bucket]) <= $limit;
    }

    public static function request(string $email,string $segment,bool $checklist=false): void
    {
        if (db()->fetchValue('SELECT 1 FROM inbox_suppression WHERE address=?',[InboxDispatch::address($email)])) return;
        db()->beginTransaction();
        try {
            db()->query('INSERT INTO studio_subscribers(email) VALUES(?) ON DUPLICATE KEY UPDATE id=id',[$email]);
            $s = db()->fetchOne("SELECT * FROM studio_subscribers WHERE email=? FOR UPDATE",[$email]);
            if (!in_array($s['state'],['active','suppressed'],true)) {
                $nonce = bin2hex(random_bytes(16));
                db()->query("UPDATE studio_subscribers SET requested=UTC_TIMESTAMP(),nonce=?,segment=?,state='pending' WHERE id=?",
                    [$nonce,$segment,$s['id']]);
                db()->query("UPDATE studio_jobs SET state='skipped' WHERE kind='confirm' AND recipient=? AND state='queued'",[$s['id']]);
                Newsletter::consent((int)$s['id'],$checklist?'checklist_requested':'requested');
                self::queue('confirm','confirm:'.$nonce,0,(int)$s['id']);
            }
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function token(array $subscriber,string $action,string $key): string
    {
        if (strlen($key)<32) throw new \RuntimeException('Newsletter key unavailable');
        $message = implode('|',[$action,$subscriber['id'],$subscriber['email'],$subscriber['nonce']]);
        return $subscriber['id'].'.'.hash_hmac('sha256',$message,$key);
    }

    public static function redeem(string $token,string $action,string $key): bool
    {
        if (!preg_match('/^(\d{1,18})\.[a-f0-9]{64}$/D',$token,$match) || !in_array($action,['confirm','unsubscribe'],true)) return false;
        $row = db()->fetchOne('SELECT * FROM studio_subscribers WHERE id=?',[$match[1]]);
        if (!$row || !hash_equals(self::token($row,$action,$key),$token)) return false;
        $sql = $action==='confirm'
            ? "SET state='active',confirmed=UTC_TIMESTAMP() WHERE id=? AND nonce=? AND state='pending' AND requested>=UTC_TIMESTAMP()-INTERVAL 1 DAY"
            : "SET state='unsubscribed',unsubscribed=UTC_TIMESTAMP() WHERE id=? AND nonce=? AND state='active'";
        return \App\Portal\Identity::transaction(function() use($sql,$row,$action) {
            if (!db()->query('UPDATE studio_subscribers '.$sql,[$row['id'],$row['nonce']])->rowCount()) return false;
            if ($action==='confirm') {
                $request=db()->fetchOne('SELECT id,event FROM studio_consent WHERE subscriber=? ORDER BY id DESC LIMIT 1',[$row['id']]);
                if (($request['event']??'')==='checklist_requested') {
                    // One lifetime send per subscriber, bound to this confirmation.
                    self::queue('checklist','checklist:'.$row['id'],(int)$request['id'],(int)$row['id']);
                }
            }
            Newsletter::consent((int)$row['id'],$action==='confirm'?'confirmed':'unsubscribed');
            return true;
        });
    }

    public static function approve(int $id): int
    {
        db()->beginTransaction();
        try {
            $campaign = db()->fetchOne("SELECT * FROM studio_campaigns WHERE id=? AND state='draft' FOR UPDATE",[$id]);
            if (!$campaign) throw new \DomainException('Only a saved draft can be scheduled.');
            $count=db()->query("INSERT INTO studio_jobs(kind,dedupe,source_id,recipient,due)
                SELECT 'campaign',CONCAT('campaign:',?,':',s.id,':',s.nonce,':',
                    IF(v.alternate<>'' AND MOD(CRC32(CONCAT(s.id,':',v.campaign)),2)=1,'B','A')),
                    ?,s.id,COALESCE(?,UTC_TIMESTAMP())
                FROM studio_subscribers s LEFT JOIN studio_variants v ON v.campaign=?
                WHERE s.state='active' AND s.nonce IS NOT NULL AND (?='' OR s.segment=?)
                AND (COALESCE(v.tag,'')='' OR EXISTS(SELECT 1 FROM studio_tags t WHERE t.subscriber=s.id AND t.tag=v.tag))",
                [$id,$id,$campaign['scheduled'],$id,$campaign['segment'],$campaign['segment']])->rowCount();
            if (!$count) throw new \DomainException('There are no confirmed subscribers in this audience.');
            db()->query("UPDATE studio_campaigns SET state='approved' WHERE id=?",[$id]);
            db()->commit();
            return $count;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function notify(array $rule,bool $preview): int
    {
        [$title,$table,$condition,$link] = self::EVENTS[$rule['event']];
        $since = "created_at>=? AND created_at<=NOW()-INTERVAL ? MINUTE";
        $params = [$rule['created_at'],$rule['minutes']];
        if ($preview) return (int)db()->fetchValue("SELECT COUNT(*) FROM $table WHERE $condition AND $since",$params);
        // Claim each event once, even when workers overlap.
        $rows = db()->fetchAll("SELECT id FROM $table WHERE $condition AND $since AND NOT EXISTS
            (SELECT 1 FROM studio_jobs WHERE dedupe=CONCAT('rule:',?,':',$table.id)) ORDER BY id LIMIT 50",
            [...$params,$rule['id']]);
        db()->beginTransaction();
        try {
            foreach ($rows as $row) {
                $key = 'rule:'.$rule['id'].':'.$row['id'];
                if (!self::queue('reminder',$key,(int)$rule['id'])) continue;
                db()->insert('notifications',['type'=>'automation','title'=>$title,'message'=>$rule['label'],'link'=>'/admin/'.$link]);
                db()->query("UPDATE studio_jobs SET state='completed' WHERE dedupe=?",[$key]);
            }
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
        return count($rows);
    }

    public static function delivery(array $job,string $key,callable $send): string
    {
        $s = db()->fetchOne('SELECT * FROM studio_subscribers WHERE id=?',[$job['recipient']]);
        if (!$s || db()->fetchValue('SELECT 1 FROM inbox_suppression WHERE address=?',[InboxDispatch::address($s['email'])])) return 'skipped';
        $confirm = $job['kind']==='confirm';
        $action = $confirm?'confirm':'unsubscribe';
        $href = rtrim((string)env('APP_URL'),'/').'/#newsletter-'.$action.'-'.self::token($s,$action,$key);
        if ($confirm) {
            if ($s['state']!=='pending' || $job['dedupe']!=='confirm:'.$s['nonce'] || strtotime($s['requested'].' UTC') < time()-86400) return 'skipped';
            $subject = 'Confirm your Creatsify subscription';
            $body = 'Confirm your subscription within 24 hours. Ignore this email if you did not sign up.';
            $label = 'Confirm subscription';
        } elseif ($job['kind']==='checklist') {
            if ($s['state']!=='active' || !$s['confirmed']) return 'skipped';
            $history=db()->fetchAll('SELECT id,event FROM studio_consent WHERE subscriber=? ORDER BY id DESC LIMIT 2',[$s['id']]);
            if (($history[0]['event']??'')!=='confirmed' || ($history[1]['event']??'')!=='checklist_requested'
                || (int)$history[1]['id']!==(int)$job['source_id']) return 'skipped';
            if (db()->fetchValue("SELECT 1 FROM inquiries WHERE email=? AND status='converted' LIMIT 1",[$s['email']])
                || db()->fetchValue("SELECT 1 FROM crm_clients WHERE email=? LIMIT 1",[$s['email']])) return 'skipped';
            $subject = 'Your project planning checklist';
            $body = "Use these four prompts to prepare your brief.\n\n1. Who will use the product and what should they achieve?\n"
                ."2. Which features must be ready at launch?\n3. What budget range and deadline should we plan around?\n"
                ."4. Who signs off and how will you measure success?\n\nSend your brief at ".rtrim((string)env('APP_URL'),'/').'/contact';
            $label = 'Unsubscribe from Creatsify emails';
        } else {
            $c = db()->fetchOne("SELECT * FROM studio_campaigns WHERE id=? AND state='approved'",[$job['source_id']]);
            if (!$c || $s['state']!=='active' || ($c['segment'] && $c['segment']!==$s['segment'])) return 'skipped';
            $variant=db()->fetchOne('SELECT alternate,tag FROM studio_variants WHERE campaign=?',[$c['id']]);
            $tag=$variant['tag']??'';
            if ($tag!=='' && !db()->fetchValue('SELECT 1 FROM studio_tags WHERE subscriber=? AND tag=?',[$s['id'],$tag])) return 'skipped';
            $prefix='campaign:'.$c['id'].':'.$s['id'];
            $binding=$prefix.':'.$s['nonce'].':';
            // Legacy jobs cannot establish consent after a fresh confirmation.
            if ($job['dedupe']===$prefix) {
                if (!$s['confirmed'] || $s['unsubscribed']) return 'skipped';
            } elseif (!in_array($job['dedupe'],[$binding.'A',$binding.'B'],true)) return 'skipped';
            $subject = $job['dedupe']===$binding.'B'?$variant['alternate']:$c['subject'];
            $body = $c['body'];
            $label = 'Unsubscribe from studio updates';
        }
        $html = '<p>'.nl2br(htmlspecialchars($body,ENT_QUOTES,'UTF-8')).'</p><p><a href="'.htmlspecialchars($href,ENT_QUOTES,'UTF-8').'">'.$label.'</a></p>';
        return $send($s['email'],$subject,$html,$body."\n".$href)?'submitted':'uncertain';
    }

    public static function tick(): int
    {
        db()->query('UPDATE studio_worker SET heartbeat=UTC_TIMESTAMP() WHERE id=1');
        db()->query('DELETE FROM studio_limits WHERE created_at<NOW()-INTERVAL 2 DAY');
        db()->query("UPDATE studio_jobs SET state='uncertain' WHERE state='processing' AND updated<NOW()-INTERVAL 2 HOUR");
        foreach (db()->fetchAll('SELECT * FROM studio_rules WHERE enabled=1') as $rule) self::notify($rule,false);
        WorkflowWorker::tick();
        BackupVault::schedule();
        $send = self::ready();
        $discovery = Discovery::ready();
        $mail = $send || $discovery ? new Mailer() : null;
        $kinds=['backup'];
        if ($send) array_push($kinds,'campaign','confirm','checklist');
        if ($discovery) $kinds[]='discovery';
        $placeholders=implode(',',array_fill(0,count($kinds),'?'));
        $processed = 0;
        for ($i=0;$i<10;$i++) {
            $job = db()->fetchOne("SELECT * FROM studio_jobs WHERE state='queued' AND due<=UTC_TIMESTAMP()
                AND kind IN ($placeholders) ORDER BY (kind='discovery') DESC,due,id LIMIT 1",$kinds);
            if (!$job) break;
            if (!db()->query("UPDATE studio_jobs SET state='processing' WHERE id=? AND state='queued'",[$job['id']])->rowCount()) continue;
            try {
                if ($job['kind']==='backup') {
                    BackupVault::create();
                    $state = 'completed';
                } elseif ($job['kind']==='discovery') {
                    $state = Discovery::deliver($job,(string)env('DISCOVERY_KEY'),[$mail,'send']);
                } else {
                    $state = self::delivery($job,(string)env('NEWSLETTER_KEY'),[$mail,'send']);
                }
            } catch (\Throwable) {
                $state = $job['kind']==='backup'?'failed':'uncertain';
            }
            db()->query("UPDATE studio_jobs SET state=? WHERE id=?",[$state,$job['id']]);
            $processed++;
        }
        db()->query("UPDATE studio_campaigns c SET state='finished' WHERE state='approved' AND NOT EXISTS
            (SELECT 1 FROM studio_jobs j WHERE j.kind='campaign' AND j.source_id=c.id AND j.state IN ('processing','queued'))");
        return $processed;
    }
}
