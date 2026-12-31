<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\{Support,Identity};
use App\Helpers\{DeskRows,Mailer};
use App\Portal\Projects;

/** Record channels inherit the same row predicates as their CRM screens. */
final class RecordInbox
{
    public const MODULES=['email'=>'inquiries','portal'=>'agency-projects','tickets'=>'tickets'];

    public static function ensure(string $channel): void
    {
        if ($channel==='portal') Projects::ensure();
        if ($channel!=='email') return;
        try { db()->query('SELECT 1 FROM inbox_email LIMIT 0'); }
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS inbox_email (
                id BIGINT AUTO_INCREMENT PRIMARY KEY, inquiry_id INT NOT NULL, sender VARCHAR(16) NOT NULL,
                message TEXT NOT NULL,status VARCHAR(20) NOT NULL, event_key CHAR(64) UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(inquiry_id,id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public static function ready(string $channel): bool
    {
        return $channel!=='email' || (trim((string)setting('smtp_host'))!=='' && setting('smtp_host')!=='localhost'
            && in_array(setting('smtp_encryption'),['tls','ssl'],true));
    }

    public static function query(string $channel): string
    {
        self::ensure($channel);
        $scope=DeskRows::where(self::MODULES[$channel]);
        return match($channel) {
            'email'=>"SELECT CAST(i.id AS CHAR) thread,i.name title,COALESCE((SELECT LEFT(m.message,120) FROM inbox_email m WHERE m.inquiry_id=i.id ORDER BY m.id DESC LIMIT 1),LEFT(i.message,120)) preview,
                COALESCE((SELECT MAX(created_at) FROM inbox_email WHERE inquiry_id=i.id),i.created_at) stamp,i.status,0 unread
                FROM inquiries i WHERE $scope AND i.archived_at IS NULL",
            'tickets'=>"SELECT CAST(t.id AS CHAR) thread,t.subject title,COALESCE((SELECT LEFT(message,120) FROM crm_ticket_replies
                WHERE ticket_id=t.id AND is_internal_note=0 ORDER BY id DESC LIMIT 1),LEFT(t.description,120)) preview,t.updated_at stamp,t.status,0 unread
                FROM crm_tickets t WHERE $scope",
            'portal'=>"SELECT CAST(p.id AS CHAR) thread,p.title,LEFT(u.body,120) preview,u.created_at stamp,u.kind status,0 unread
                FROM agency_projects p JOIN portal_updates u ON u.id=(SELECT MAX(id) FROM portal_updates x WHERE x.project_id=p.id AND x.client_id=p.client_id)
                WHERE p.status<>'archived' AND p.id IN (SELECT id FROM agency_projects WHERE $scope)",
        };
    }

    public static function record(string $channel,int $id): array
    {
        self::ensure($channel);
        $scope=DeskRows::where(self::MODULES[$channel]);
        $sql=match($channel) {
            'email'=>'SELECT name title,email contact,message,created_at,status FROM inquiries WHERE archived_at IS NULL',
            'tickets'=>'SELECT client_id,subject title,client_name contact,description message,created_at,status FROM crm_tickets WHERE 1=1',
            'portal'=>"SELECT title,project_code contact,status FROM agency_projects WHERE client_id IS NOT NULL AND status<>'archived'",
        };
        return db()->fetchOne("$sql AND id=? AND $scope",[$id])??throw new \DomainException('Record unavailable.',403);
    }

    public static function feed(string $channel,int $id,int $before): array
    {
        $row=self::record($channel,$id);
        $src=match($channel) {
            'email'=>'SELECT id,sender,status label,message,created_at,status FROM inbox_email WHERE inquiry_id=?',
            'tickets'=>"SELECT id,IF(author_type='staff','admin','visitor') sender,author_name label,message,created_at,NULL status
                FROM crm_ticket_replies WHERE ticket_id=? AND is_internal_note=0",
            'portal'=>"SELECT id,IF(account_id IS NULL,'admin','visitor') sender,author label,CONCAT(kind,' · ',body) message,created_at,NULL status
                FROM portal_updates WHERE project_id=? AND client_id=(SELECT p.client_id FROM agency_projects p WHERE p.id=portal_updates.project_id)",
        };
        $args=[$id];
        if ($before>0) { $src.=' AND id<?'; $args[]=$before; }
        $messages=db()->fetchAll($src.' ORDER BY id DESC LIMIT 51',$args);
        $more=count($messages)>50;
        if ($more) array_pop($messages);
        elseif ($channel!=='portal') $messages[]=['id'=>0,'sender'=>'visitor','label'=>$row['contact'],'message'=>$row['message']??'','created_at'=>$row['created_at']];
        if ($channel==='tickets' && $row['client_id']) {
            Support::ensure();
            $row['files']=Support::files($id);
            $row['upload']=true;
        }
        unset($row['client_id'],$row['message'],$row['created_at']);
        $row['blocked']=$channel==='tickets' && in_array($row['status'],['resolved','closed'],true);
        return ['messages'=>array_reverse($messages),'meta'=>$row,'more'=>$more];
    }

    public static function send(string $channel,int $id,string $message,?array $upload=null,?string $expected=null): void
    {
        $row=self::record($channel,$id);
        if (!$message || mb_strlen($message)>3000) throw new \DomainException('Enter up to 3,000 characters.');
        if ($channel==='portal') {
            Projects::staff($id,['kind'=>'update','body'=>$message]);
        } elseif ($channel==='tickets') {
            if ($upload) Support::ensure();
            $file=$upload?DeliveryFiles::upload($upload):null;
            Identity::transaction(function() use($id,$message,$file) {
                $scope=DeskRows::where('tickets');
                $ticket=db()->fetchOne("SELECT client_id,status FROM crm_tickets WHERE id=? AND $scope FOR UPDATE",[$id]);
                if (!$ticket || in_array($ticket['status'],['resolved','closed'],true)) throw new \DomainException('Reopen the ticket first.',409);
                if ($file) {
                    if (!$ticket['client_id']) throw new \DomainException('Link a client before attaching files.');
                    db()->insert('portal_attachments',$file+['ticket_id'=>$id,'client_id'=>$ticket['client_id']]);
                }
                CrmTicket::addReply(['ticket_id'=>$id,'user_id'=>auth_id(),'author_type'=>'staff','author_name'=>mb_substr(auth()['name'],0,100),'message'=>$message,'is_internal_note'=>0]);
            });
        } else {
            if ($expected!==$row['contact'] || !self::ready('email') || !filter_var($row['contact'],FILTER_VALIDATE_EMAIL)) throw new \DomainException('Verify SMTP and recipient settings first.',409);
            $key=db()->insert('inbox_email',['inquiry_id'=>$id,'sender'=>'admin','message'=>$message,'status'=>'uncertain']);
            $ok=(new Mailer())->send($row['contact'],"Creatsify inquiry #$id",nl2br(htmlspecialchars($message,ENT_QUOTES,'UTF-8')),$message);
            if (!$ok) throw new \DomainException('Email submission uncertain. Check your provider before retrying.',502);
            db()->query("UPDATE inbox_email SET status='submitted' WHERE id=?",[$key]);
        }
        audit_log('inbox_reply',$channel,$id,'Staff reply');
    }
}
