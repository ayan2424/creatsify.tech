<?php
declare(strict_types=1);
namespace App\Portal;

use App\Models\{CrmTicket,DeliveryFiles};
use App\Helpers\DeskRows;
use DomainException;

final class Support
{
    public static function ensure(): void
    {
        try { db()->query('SELECT 1 FROM portal_attachments,portal_feedback,portal_slots,portal_alerts,portal_seen LIMIT 0'); }
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            Identity::ensure();
            $tables=[
                'portal_attachments'=>'id INT AUTO_INCREMENT PRIMARY KEY, ticket_id INT NOT NULL,client_id INT NOT NULL,
                    name VARCHAR(180) NOT NULL,bytes INT NOT NULL,content MEDIUMBLOB NOT NULL,digest CHAR(64) NOT NULL,
                    FOREIGN KEY(ticket_id) REFERENCES crm_tickets(id) ON DELETE CASCADE',
                'portal_feedback'=>'ticket_id INT PRIMARY KEY, rating INT NOT NULL,feedback TEXT NOT NULL,
                    FOREIGN KEY(ticket_id) REFERENCES crm_tickets(id) ON DELETE CASCADE',
                'portal_slots'=>'starts BIGINT PRIMARY KEY, client_id INT NULL, discovery_id INT NULL, topic VARCHAR(160) NULL, revision INT NOT NULL DEFAULT 0,
                    FOREIGN KEY(client_id) REFERENCES crm_clients(id) ON DELETE CASCADE',
                'portal_alerts'=>'id INT AUTO_INCREMENT PRIMARY KEY,client_id INT NOT NULL,body VARCHAR(200) NOT NULL, starts BIGINT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(client_id) REFERENCES crm_clients(id) ON DELETE CASCADE',
                'portal_seen'=>'user_id INT PRIMARY KEY, reply_id BIGINT NOT NULL,alert_id INT NOT NULL,
                    FOREIGN KEY(user_id) REFERENCES portal_users(id) ON DELETE CASCADE',
            ];
            foreach ($tables as $table=>$schema) db()->query("CREATE TABLE IF NOT EXISTS $table ($schema) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        try { db()->query('SELECT discovery_id FROM portal_slots LIMIT 0'); }
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S22') throw $e;
            try { db()->query('ALTER TABLE portal_slots ADD COLUMN discovery_id INT NULL'); }
            catch (\PDOException $race) { if ($race->getCode()!=='42S21') throw $race; }
        }
    }

    public static function openings(): array
    {
        return db()->fetchAll('SELECT starts FROM portal_slots WHERE client_id IS NULL AND discovery_id IS NULL
            AND starts>? ORDER BY starts LIMIT 120',[time()]);
    }

    public static function inbox(array $user,int $page): array
    {
        $client=(int)$user['client_id'];
        $pages=max(1,(int)ceil(db()->fetchValue('SELECT COUNT(*) FROM crm_tickets WHERE client_id=?',[$client])/10));
        $page=max(1,min($page,$pages));
        $offset=($page-1)*10;
        $tickets=db()->fetchAll("SELECT id,ticket_number,subject,priority,status,updated_at FROM crm_tickets
            WHERE client_id=? ORDER BY updated_at DESC,id DESC LIMIT 10 OFFSET $offset",[$client]);
        $slots=self::openings();
        $meetings=self::meetings($client);
        $seen=db()->fetchOne('SELECT reply_id,alert_id FROM portal_seen WHERE user_id=?',[$user['id']]);
        $alerts=db()->fetchAll('SELECT id,body,starts FROM portal_alerts WHERE client_id=? AND id>? ORDER BY id DESC LIMIT 20',[$client,$seen['alert_id']??0]);
        $replies=db()->fetchAll("SELECT r.id,t.id AS ticket,t.subject FROM crm_ticket_replies r JOIN crm_tickets t ON t.id=r.ticket_id
            WHERE t.client_id=? AND r.is_internal_note=0 AND r.author_type='staff' AND r.id>? ORDER BY r.id DESC LIMIT 20",[$client,$seen['reply_id']??0]);
        return compact('tickets','page','pages','slots','meetings','alerts','replies');
    }

    public static function meetings(int $client): array
    {
        return db()->fetchAll('SELECT starts,topic,revision FROM portal_slots WHERE client_id=? AND starts>? ORDER BY starts',[$client,time()]);
    }

    public static function files(int $ticket): array
    {
        return db()->fetchAll('SELECT a.id,a.name FROM portal_attachments a JOIN crm_tickets t ON t.id=a.ticket_id AND t.client_id=a.client_id WHERE t.id=?',[$ticket]);
    }

    public static function attachment(int $id,?int $client): array
    {
        $scope=$client===null?DeskRows::where('tickets'):'client_id=?';
        $row=db()->fetchOne("SELECT name,digest,content FROM portal_attachments a WHERE id=? AND ticket_id IN
            (SELECT id FROM crm_tickets WHERE client_id=a.client_id AND $scope)",$client===null?[$id]:[$id,$client]);
        if (!$row || !hash_equals($row['digest'],hash('sha256',$row['content']))) throw new DomainException('Attachment unavailable.',404);
        return $row;
    }

    public static function ticket(int $client,int $id): array
    {
        $row=db()->fetchOne('SELECT id,subject,ticket_number,description,status,priority FROM crm_tickets WHERE id=? AND client_id=?',[$id,$client]);
        if (!$row) throw new DomainException('Ticket unavailable.',404);
        $row['messages']=db()->fetchAll('SELECT author_name,author_type,message,created_at FROM crm_ticket_replies WHERE ticket_id=? AND is_internal_note=0 ORDER BY id',[$id]);
        $row['files']=self::files($id);
        $row['rating']=db()->fetchValue('SELECT rating FROM portal_feedback WHERE ticket_id=?',[$id])?:null;
        return $row;
    }

    public static function write(array $user,array $data,?array $upload): int
    {
        $file=isset($upload['tmp_name']) && $upload['error']!==UPLOAD_ERR_NO_FILE?DeliveryFiles::upload($upload):null;
        return Identity::transaction(function() use($user,$data,$file) {
            $client=(int)$user['client_id'];
            $id=(int)($data['ticket']??0);
            $body=trim($data['body']??'');
            $kind=$data['kind']??'';
            if (mb_strlen($body)>5000 || (!$body && $kind!=='feedback')) throw new DomainException('Enter a message of up to 5,000 characters.');
            if ($kind==='new') {
                $title=trim($data['subject']??'');
                $priority=$data['priority']??'';
                if (!$title || mb_strlen($title)>150 || !in_array($priority,['low','medium','high','urgent'],true)) throw new DomainException('Choose a priority and subject.');
                $id=(int)db()->insert('crm_tickets',['ticket_number'=>'CS-'.strtoupper(bin2hex(random_bytes(6))),
                    'client_id'=>$client,'client_name'=>$user['name'],'client_email'=>$user['email'],'subject'=>$title,
                    'priority'=>$priority,'description'=>$body,'category'=>'support']);
            } else {
                $row=db()->fetchOne('SELECT status FROM crm_tickets WHERE client_id=? AND id=? FOR UPDATE',[$client,$id]);
                if (!$row) throw new DomainException('Ticket unavailable.',404);
                $closed=in_array($row['status'],['resolved','closed'],true);
                if ($kind==='feedback' && $closed) {
                    $rating=(int)($data['rating']??0);
                    if ($rating<1 || $rating>5 || db()->fetchValue('SELECT rating FROM portal_feedback WHERE ticket_id=?',[$id])) throw new DomainException('Rating unavailable.',409);
                    db()->insert('portal_feedback',['ticket_id'=>$id,'rating'=>$rating,'feedback'=>$body]);
                } elseif ($kind==='reply' && !$closed) {
                    CrmTicket::addReply(['ticket_id'=>$id,'author_name'=>mb_substr($user['name'],0,100),'author_type'=>'client','message'=>$body,'is_internal_note'=>0]);
                    db()->query("UPDATE crm_tickets SET status='open' WHERE id=? AND status='waiting_client'",[$id]);
                } else throw new DomainException('Ticket status changed. Refresh and retry.',409);
            }
            if ($file && $kind!=='feedback') db()->insert('portal_attachments',$file+['ticket_id'=>$id,'client_id'=>$client]);
            return $id;
        });
    }

    public static function slots(?array $input): array
    {
        if ($input) {
            $start=(int)($input['starts']??0);
            if ($start<=time() || $start>time()+31536000 || $start%1800) throw new DomainException('Choose a future half hour within one year.');
            if (($input['kind']??'')==='publish') {
                $change=db()->query('INSERT IGNORE INTO portal_slots(starts) VALUES(?)',[$start]);
            } elseif (($input['kind']??'')==='withdraw') {
                $change=db()->query('DELETE FROM portal_slots WHERE starts=? AND client_id IS NULL AND discovery_id IS NULL',[$start]);
            } else throw new DomainException('Invalid action.');
            if (!$change->rowCount()) throw new DomainException('Slot unavailable.',409);
        }
        return db()->fetchAll('SELECT s.starts,s.topic,s.discovery_id,COALESCE(c.name,i.name) name,COALESCE(c.company,i.company) company,i.email
            FROM portal_slots s LEFT JOIN crm_clients c ON c.id=s.client_id LEFT JOIN inquiries i ON i.id=s.discovery_id
            WHERE s.starts>? ORDER BY s.starts',[time()]);
    }

    public static function book(int $client,array $data): void
    {
        Identity::transaction(function() use($client,$data) {
            $start=(int)($data['starts']??0);
            $old=(int)($data['previous']??0);
            $topic=trim($data['topic']??'');
            if (!$start && !$old) throw new DomainException('Select a time.');
            db()->fetchValue('SELECT id FROM crm_clients WHERE id=? FOR UPDATE',[$client]);
            if ($old) {
                $slot=db()->fetchOne('SELECT topic FROM portal_slots WHERE starts=? AND starts>? AND client_id=? AND revision=? FOR UPDATE',[$old,time(),$client,(int)($data['revision']??-1)]);
                if (!$slot || $old===$start) throw new DomainException('Select a different available time.',409);
                $topic=$slot['topic'];
                db()->query('UPDATE portal_slots SET topic=NULL,client_id=NULL,revision=revision+1 WHERE starts=?',[$old]);
                db()->insert('portal_alerts',['client_id'=>$client,'body'=>'Meeting cancelled','starts'=>$old]);
            }
            if ($start) {
                if (!$topic || mb_strlen($topic)>160) throw new DomainException('Enter a meeting topic.');
                if (count(self::meetings($client))>=3) throw new DomainException('Up to three upcoming meetings per client.');
                $change=db()->query('UPDATE portal_slots SET client_id=?,topic=?,revision=revision+1 WHERE starts=? AND starts>? AND client_id IS NULL AND discovery_id IS NULL',[$client,$topic,$start,time()]);
                if (!$change->rowCount()) throw new DomainException('Slot no longer available. Refresh the calendar.',409);
                db()->insert('portal_alerts',['client_id'=>$client,'body'=>$old?'Meeting rescheduled':'Meeting confirmed','starts'=>$start]);
            }
        });
    }
}
