<?php
declare(strict_types=1);
namespace App\Models;

/** Internal alerts only. Provider acceptance and final delivery are separate states. */
final class DeliveryQueue
{
    public static function enabled(): bool
    {
        return filter_var(env('ALERT_WORKER_ENABLED',false),FILTER_VALIDATE_BOOL);
    }

    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) return;
        try {
            db()->query('SELECT 1 FROM delivery_jobs,delivery_worker LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS delivery_jobs (
                id BIGINT AUTO_INCREMENT PRIMARY KEY, delivery_key CHAR(64) NOT NULL UNIQUE,
                channel VARCHAR(16) NOT NULL, event_name VARCHAR(32) NOT NULL, record_id BIGINT NOT NULL,
                destination CHAR(64) NOT NULL, state VARCHAR(20) NOT NULL DEFAULT 'queued',
                attempts INT NOT NULL DEFAULT 0, next_at DATETIME NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX due(state,next_at)
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS delivery_worker (id INT PRIMARY KEY, heartbeat DATETIME NOT NULL) ENGINE=InnoDB");
        }
        $ready = true;
    }

    public static function queue(string $event,int $id,string $channel,string $recipient): void
    {
        self::ensure();
        $destination = hash('sha256',trim($recipient));
        $key = hash('sha256',"$event|$id|$channel|$destination");
        db()->query("INSERT INTO delivery_jobs(delivery_key,channel,event_name,record_id,destination,next_at)
            VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE id=id",[$key,$channel,$event,$id,$destination]);
    }

    public static function resume(int $id): bool
    {
        self::ensure();
        return db()->query("UPDATE delivery_jobs SET state='queued',next_at=NOW()
            WHERE id=? AND state='paused' AND created_at>=NOW()-INTERVAL 1 DAY",[$id])->rowCount()===1;
    }

    public static function tick(callable $dispatch,int $limit=10): int
    {
        self::ensure();
        db()->query("INSERT INTO delivery_worker(id,heartbeat) VALUES (1,NOW()) ON DUPLICATE KEY UPDATE heartbeat=NOW()");
        // A stopped process may have handed the request to the provider. Do not resend on a lease timeout.
        db()->query("UPDATE delivery_jobs SET state='uncertain' WHERE state='processing' AND updated_at<NOW()-INTERVAL 10 MINUTE");
        db()->query("UPDATE delivery_jobs SET state='expired',next_at=NULL WHERE state IN ('queued','retry','paused') AND created_at<NOW()-INTERVAL 1 DAY");
        $count = 0;
        while ($count<$limit) {
            db()->beginTransaction();
            try {
                $job = db()->fetchOne("SELECT * FROM delivery_jobs WHERE state IN ('queued','retry') AND next_at<=NOW()
                    ORDER BY next_at,id LIMIT 1 FOR UPDATE");
                if (!$job) {
                    db()->commit();
                    break;
                }
                db()->query("UPDATE delivery_jobs SET state='processing',attempts=attempts+1,next_at=NULL WHERE id=?",[$job['id']]);
                db()->commit();
            } catch (\Throwable $e) {
                db()->rollback();
                throw $e;
            }
            try {
                $state = $dispatch($job);
            } catch (\Throwable) {
                $state = 'uncertain';
            }
            if (!in_array($state,['submitted','paused','rejected','uncertain','retry','skipped'],true)) $state='uncertain';
            $delay = [60,300,900][(int)$job['attempts']] ?? 0;
            if ($state==='retry' && !$delay) $state='rejected';
            $next = $state==='retry' ? "NOW()+INTERVAL $delay SECOND" : 'NULL';
            db()->query("UPDATE delivery_jobs SET state=?,next_at=$next WHERE id=? AND state='processing'",[$state,$job['id']]);
            $count++;
        }
        return $count;
    }

    public static function overview(): array
    {
        self::ensure();
        $worker = db()->fetchOne("SELECT heartbeat,TIMESTAMPDIFF(SECOND,heartbeat,NOW()) age FROM delivery_worker WHERE id=1");
        $pending = db()->fetchOne("SELECT COUNT(*) jobs,MIN(created_at) oldest FROM delivery_jobs WHERE state IN ('queued','processing','retry','paused')");
        $jobs = db()->fetchAll("SELECT id,channel,event_name,record_id,state,attempts,next_at,updated_at FROM delivery_jobs
            ORDER BY (state IN ('uncertain','paused','rejected')) DESC,id DESC LIMIT 50");
        $accepted = db()->fetchAll("SELECT channel,MAX(updated_at) stamp FROM delivery_jobs WHERE state='submitted' GROUP BY channel");
        return compact('worker','pending','jobs')+['accepted'=>array_column($accepted,'stamp','channel')];
    }
}
