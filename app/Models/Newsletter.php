<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\Identity;
use DomainException;

final class Newsletter
{
    public const SCHEMA=[
        'studio_tags'=>'subscriber BIGINT,tag VARCHAR(40),PRIMARY KEY(subscriber,tag),INDEX(tag,subscriber)',
        'studio_variants'=>"campaign BIGINT PRIMARY KEY,alternate VARCHAR(160),tag VARCHAR(40)",
        'studio_consent'=>'id BIGINT AUTO_INCREMENT PRIMARY KEY,subscriber BIGINT,event VARCHAR(24),segment VARCHAR(50),
            occurred DATETIME, INDEX(subscriber,id)',
        'studio_feedback'=>'campaign BIGINT, subscriber BIGINT,event VARCHAR(16),occurred DATETIME,
            PRIMARY KEY(campaign,subscriber,event)',
    ];

    public static function consent(int $id,string $event): void
    {
        db()->query('INSERT INTO studio_consent(subscriber,event,segment,occurred)
            SELECT id,?,segment,UTC_TIMESTAMP() FROM studio_subscribers WHERE id=?',[$event,$id]);
    }

    public static function profile(int $id): array
    {
        return [
            'tags'=>array_column(db()->fetchAll('SELECT tag FROM studio_tags WHERE subscriber=? ORDER BY tag',[$id]),'tag'),
            'history'=>db()->fetchAll('SELECT event,segment,occurred FROM studio_consent WHERE subscriber=? ORDER BY id DESC LIMIT 30',[$id]),
        ];
    }

    public static function tag(string $tag): string
    {
        $tag=mb_strtolower(trim($tag));
        if ($tag!=='' && !preg_match('/^[\pL\pN][\pL\pN _-]{0,39}$/uD',$tag)) throw new DomainException('Use up to 40 letters, digits, spaces, - or _ per tag.');
        return $tag;
    }

    public static function setTags(int $id,string $text): void
    {
        $tags=array_unique(array_filter(array_map(self::tag(...),explode(',',$text)),fn($value)=>$value!==''));
        if (count($tags)>12) throw new DomainException('Use up to 12 tags.');
        Identity::transaction(function() use($id,$tags) {
            if (!db()->fetchValue('SELECT id FROM studio_subscribers WHERE id=? FOR UPDATE',[$id])) throw new DomainException('Subscriber unavailable.');
            db()->query('DELETE FROM studio_tags WHERE subscriber=?',[$id]);
            foreach($tags as $tag) db()->insert('studio_tags',['subscriber'=>$id,'tag'=>$tag]);
        });
    }

    public static function suppress(int $id,string $reason): void
    {
        Identity::transaction(function() use($id,$reason) {
            if (db()->query("UPDATE studio_subscribers SET state='suppressed',unsubscribed=UTC_TIMESTAMP() WHERE id=? AND state<>'suppressed'",[$id])->rowCount()) {
                self::consent($id,$reason);
                db()->query("UPDATE studio_jobs SET state='skipped' WHERE recipient=? AND state='queued' AND kind IN ('confirm','campaign')",[$id]);
            }
        });
    }

    public static function feedback(string $email,string $event,int $campaign): bool
    {
        $id=(int)db()->fetchValue('SELECT id FROM studio_subscribers WHERE email=?',[$email]);
        if (!$id) return true;
        if (in_array($event,['bounce','complaint'],true)) self::suppress($id,$event);
        if ($campaign>0 && in_array($event,['bounce','complaint','conversion','delivered'],true)) {
            db()->query("INSERT IGNORE INTO studio_feedback(campaign,subscriber,event,occurred)
                SELECT source_id,recipient,?,UTC_TIMESTAMP() FROM studio_jobs WHERE kind='campaign' AND source_id=? AND recipient=?
                AND state IN ('processing','submitted','uncertain')",[$event,$campaign,$id]);
        }
        return true;
    }

    public static function draft(array $data,string $alternate,string $tag): void
    {
        $alternate=trim($alternate);
        $tag=self::tag($tag);
        if (preg_match('/[<>\x00-\x1F]/',$alternate) || mb_strlen($alternate)>160 || ($alternate!=='' && $alternate===$data['subject'])) {
            throw new DomainException('Use a distinct second subject of up to 160 characters.');
        }
        Identity::transaction(function() use($data,$alternate,$tag) {
            $campaign=db()->insert('studio_campaigns',$data);
            db()->insert('studio_variants',compact('campaign','alternate','tag'));
        });
    }

    public static function report(int $id): ?array
    {
        $row=db()->fetchOne("SELECT c.*,COALESCE(v.alternate,'') alternate,COALESCE(v.tag,'') tag
            FROM studio_campaigns c LEFT JOIN studio_variants v ON v.campaign=c.id WHERE c.id=?",[$id]);
        if (!$row) return null;
        $row['results']=db()->fetchAll("SELECT IF(RIGHT(j.dedupe,2)=':B','B','A') variant,COUNT(*) recipients,
            SUM(j.state='submitted') submitted,SUM(j.state='skipped') skipped,SUM(j.state IN ('failed','uncertain')) issues,
            SUM(f.delivered IS NOT NULL) delivered,SUM(f.converted IS NOT NULL) conversions,
            SUM(f.bounced IS NOT NULL) bounces,SUM(f.complaint IS NOT NULL) complaints
            FROM studio_jobs j LEFT JOIN (
              SELECT subscriber,MAX(IF(event='delivered',1,NULL)) delivered,MAX(IF(event='conversion',1,NULL)) converted,
                MAX(IF(event='bounce',1,NULL)) bounced,MAX(IF(event='complaint',1,NULL)) complaint
              FROM studio_feedback WHERE campaign=? GROUP BY subscriber
            ) f ON f.subscriber=j.recipient
            WHERE j.kind='campaign' AND j.source_id=? GROUP BY variant ORDER BY variant",[$id,$id]);
        $row['recipients']=array_sum(array_column($row['results'],'recipients'));
        $row['sent']=array_sum(array_column($row['results'],'submitted'));
        $row['issues']=db()->fetchAll("SELECT j.id,j.state,j.updated,j.recipient FROM studio_jobs j WHERE j.kind='campaign'
            AND j.source_id=? AND j.state IN ('failed','uncertain') ORDER BY j.id LIMIT 25",[$id]);
        return $row;
    }

    public static function reconcile(int $id,string $decision): string
    {
        if (!in_array($decision,['submitted','failed','retry'],true)) throw new DomainException('Invalid decision.');
        return Identity::transaction(function() use($id,$decision) {
            $job=db()->fetchOne("SELECT * FROM studio_jobs WHERE id=? AND kind='campaign' FOR UPDATE",[$id]);
            if (!$job || $job['state']!==($decision==='retry'?'failed':'uncertain')) throw new DomainException('Refresh to check the latest job state.');
            if ($decision==='retry') {
                $campaign=db()->fetchOne('SELECT state FROM studio_campaigns WHERE id=? FOR UPDATE',[$job['source_id']]);
                if (!in_array($campaign['state']??'',['approved','finished'],true)) throw new DomainException('Campaign stopped.');
                if (db()->fetchValue('SELECT 1 FROM studio_feedback WHERE campaign=? AND subscriber=?',[$job['source_id'],$job['recipient']])) throw new DomainException('Provider activity recorded. Retry blocked.');
                db()->query("UPDATE studio_campaigns SET state='approved' WHERE id=?",[$job['source_id']]);
                db()->query("UPDATE studio_jobs SET state='queued',due=UTC_TIMESTAMP() WHERE id=?",[$id]);
                return 'Retry queued. Consent will be checked again.';
            }
            db()->query('UPDATE studio_jobs SET state=? WHERE id=?',[$decision,$id]);
            return 'Provider result recorded.';
        });
    }
}
