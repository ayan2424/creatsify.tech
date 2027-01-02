<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\{Identity,Support};
use DomainException;

final class Discovery
{
    private const EXPIRED = 'This link or session has expired. Request a new email to continue.';

    public static function ensure(): void
    {
        try { db()->query('SELECT 1 FROM discovery_calls,project_capacity LIMIT 0'); return; }
        catch (\PDOException $e) { if ($e->getCode()!=='42S02') throw $e; }
        db()->query("CREATE TABLE IF NOT EXISTS discovery_calls (
            address CHAR(64) PRIMARY KEY, inquiry_id INT NOT NULL, proof CHAR(64) UNIQUE, expires BIGINT,
            access_hash CHAR(64) UNIQUE, access_until BIGINT, uid CHAR(32), starts BIGINT,
            revision INT NOT NULL DEFAULT 0, changed BIGINT, cancelled TINYINT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB");
        db()->query("CREATE TABLE IF NOT EXISTS project_capacity (
            id INT PRIMARY KEY, openings INT NOT NULL, start_day DATE NOT NULL, expires BIGINT NOT NULL
        ) ENGINE=InnoDB");
    }

    public static function capacity(?array $input=null): ?array
    {
        self::ensure();
        if ($input!==null) {
            if ($input['kind']==='hide_capacity') {
                db()->query('UPDATE project_capacity SET expires=0 WHERE id=1');
            } else {
                $day=$input['start_day']??'';
                $expires=(int)($input['expires']??0);
                $count=filter_var($input['openings']??0,FILTER_VALIDATE_INT);
                if (!is_string($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)
                    || gmdate('Y-m-d',(int)strtotime("$day UTC"))!==$day || $day>gmdate('Y-m-d',time()+31536000)
                    || $count<1 || $count>99 || $expires<=time() || $expires>strtotime("$day UTC")+86400) {
                    throw new DomainException('Choose 1–99 openings, a start date within a year and a future expiry by that date (UTC).');
                }
                db()->query('INSERT INTO project_capacity(id,openings,start_day,expires) VALUES(1,?,?,?)
                    ON DUPLICATE KEY UPDATE openings=VALUES(openings),start_day=VALUES(start_day),expires=VALUES(expires)',[$count,$day,$expires]);
            }
        }
        return db()->fetchOne('SELECT openings,start_day,expires FROM project_capacity WHERE id=1 AND expires>?',[time()]);
    }

    public static function ready(): bool
    {
        $url=(string)env('APP_URL','');
        if (env('DEMO_MODE',false) || env('DISCOVERY_ENABLED',false)!==true || strlen((string)env('DISCOVERY_KEY',''))<32) return false;
        try {
            $worker=db()->fetchValue('SELECT TIMESTAMPDIFF(SECOND,heartbeat,UTC_TIMESTAMP()) BETWEEN 0 AND 300 FROM studio_worker WHERE id=1');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            return false;
        }
        return $worker && str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL)
            && !in_array(setting('smtp_host',''),['','localhost'],true)
            && in_array(setting('smtp_encryption'),['ssl','tls'],true)
            && filter_var(setting('smtp_from_email',setting('site_email','')),FILTER_VALIDATE_EMAIL);
    }

    public static function request(string $email): void
    {
        $address=InboxDispatch::address($email);
        if (!StudioJobs::rate('discovery:'.$address,3)) return;
        // Prefer the inquiry tied to an existing call even after a later brief.
        $id=db()->fetchValue("SELECT i.id FROM inquiries i LEFT JOIN discovery_calls d
            ON d.address=? AND d.inquiry_id=i.id AND d.starts>? AND d.cancelled=0
            WHERE BINARY LOWER(TRIM(i.email))=? AND (d.address IS NOT NULL OR
                (i.archived_at IS NULL AND i.status IN ('new','in_discussion')))
            ORDER BY (d.address IS NOT NULL) DESC,i.id DESC LIMIT 1",[$address,time(),$email]);
        if ($id) StudioJobs::queue('discovery','discovery:'.$address.':'.bin2hex(random_bytes(12)),(int)$id);
    }

    /** Generate the secret only when delivering. Neither the queue nor the database stores it. */
    public static function deliver(array $job,string $key,callable $send): string
    {
        $id=(int)$job['source_id'];
        $email=(string)db()->fetchValue('SELECT email FROM inquiries WHERE id=?',[$id]);
        $address=InboxDispatch::address($email);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !str_starts_with($job['dedupe'],'discovery:'.$address.':')
            || strtotime($job['due'].' UTC')<time()-900
            || db()->fetchValue('SELECT 1 FROM inbox_suppression WHERE address=?',[$address])) return 'skipped';
        if (strlen($key)<32) return 'skipped';
        $nonce=bin2hex(random_bytes(16));
        $token=$nonce.'.'.hash_hmac('sha256',$nonce,$key);
        db()->query('INSERT INTO discovery_calls(address,inquiry_id,proof,expires) VALUES(?,?,?,?)
            ON DUPLICATE KEY UPDATE proof=VALUES(proof),expires=VALUES(expires),
            inquiry_id=IF(cancelled=0 AND starts>?,inquiry_id,VALUES(inquiry_id))',
            [$address,$id,hash('sha256',$token),time()+900,time()]);
        $link=rtrim((string)env('APP_URL'),'/').'/discovery#confirm='.$token;
        $body='Use this private link within 15 minutes to schedule or manage your discovery call. If you did not request it, ignore this email.';
        $html='<p>'.$body.'</p><p><a href="'.htmlspecialchars($link,ENT_QUOTES,'UTF-8').'">Manage discovery call</a></p>';
        return $send($email,'Your Creatsify discovery call',$html,$body."\n".$link)?'submitted':'uncertain';
    }

    public static function confirm(string $token,string $key): string
    {
        if (strlen($key)<32 || !preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/D',$token,$parts)
            || !hash_equals(hash_hmac('sha256',$parts[1],$key),$parts[2])) throw new DomainException(self::EXPIRED,403);
        $access=bin2hex(random_bytes(32));
        $result=db()->query('UPDATE discovery_calls SET proof=NULL,expires=NULL,access_hash=?,access_until=?
            WHERE proof=? AND expires>?',[hash('sha256',$access),time()+1800,hash('sha256',$token),time()]);
        if (!$result->rowCount()) throw new DomainException(self::EXPIRED,403);
        return $access;
    }

    public static function calendar(string $access,string $action,array $input=[]): array
    {
        return Identity::transaction(function() use($access,$action,$input) {
            $row=db()->fetchOne('SELECT d.*,i.email,i.status,i.archived_at FROM discovery_calls d
                JOIN inquiries i ON i.id=d.inquiry_id WHERE d.access_hash=? AND d.access_until>? FOR UPDATE',
                [hash('sha256',$access),time()]);
            if (!$row || $row['access_until']<=time() || $row['address']!==InboxDispatch::address($row['email'])) throw new DomainException(self::EXPIRED,403);
            $eligible=!$row['archived_at'] && in_array($row['status'],['new','in_discussion'],true);
            $active=$row['starts']>time() && !$row['cancelled'];
            if ($action!=='view') {
                $cancel=$action==='cancel';
                $start=$cancel?0:($input['starts']??0);
                $validAction=$active?in_array($action,['cancel','move'],true):$action==='book';
                if (!$validAction || ($input['revision']??null)!==$row['revision']) {
                    throw new DomainException('The booking changed. Refresh the calendar.',409);
                }
                if (!$cancel && (!$eligible || !is_int($start) || $start<=time() || ($start===$row['starts'] && $active))) {
                    throw new DomainException('Select an available future time for an open inquiry.',409);
                }
                // Claim first, then release the original. Both writes share the portal slot lock.
                if (!$cancel) {
                    $claim=db()->query("UPDATE portal_slots SET discovery_id=?,topic='Discovery call',revision=revision+1
                        WHERE starts=? AND starts>? AND client_id IS NULL AND discovery_id IS NULL",[$row['inquiry_id'],$start,time()]);
                    if (!$claim->rowCount()) throw new DomainException('This time was just taken. Refresh the calendar.',409);
                }
                if ($active) {
                    $free=db()->query('UPDATE portal_slots SET discovery_id=NULL,topic=NULL,revision=revision+1
                        WHERE starts=? AND starts>? AND discovery_id=? AND client_id IS NULL',[$row['starts'],time(),$row['inquiry_id']]);
                    if (!$free->rowCount()) throw new DomainException('The original time changed. Refresh the calendar.',409);
                }
                if (!$active) $row['uid']=bin2hex(random_bytes(16));
                $row['changed']=time();
                $row['starts']=$start?:$row['starts'];
                $row['cancelled']=(int)$cancel;
                ++$row['revision'];
                db()->query('UPDATE discovery_calls SET uid=?,starts=?,cancelled=?,revision=?,changed=? WHERE address=?',
                    [$row['uid'],$row['starts'],$row['cancelled'],$row['revision'],$row['changed'],$row['address']]);
            }
            $event=$row['starts']>time()?['starts'=>$row['starts'],'cancelled'=>(bool)$row['cancelled'],'ics'=>self::ics($row)]:null;
            return ['revision'=>$row['revision'],'event'=>$event,'slots'=>$eligible?Support::openings():[]];
        });
    }

    private static function ics(array $row): string
    {
        $date=static fn(int $time)=>gmdate('Ymd\THis\Z',$time);
        return implode("\r\n",[
            'BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Creatsify//Discovery//EN','BEGIN:VEVENT',
            'UID:'.$row['uid'].'@creatsify.tech','SEQUENCE:'.$row['revision'],'DTSTAMP:'.$date($row['changed']),
            'DTSTART:'.$date($row['starts']),'DTEND:'.$date($row['starts']+1800),'SUMMARY:Creatsify discovery call',
            'STATUS:'.($row['cancelled']?'CANCELLED':'CONFIRMED'),'END:VEVENT','END:VCALENDAR','',
        ]);
    }
}
