<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\DeskAccess;
use App\Portal\Identity;
use DomainException;

final class InboxWork
{
    public static function ensure(): void
    {
        try {db()->query('SELECT 1 FROM inbox_work,inbox_history,inbox_presence LIMIT 0');}
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS inbox_work (
                channel VARCHAR(16) NOT NULL, thread VARCHAR(24) NOT NULL,owner INT NULL,
                priority VARCHAR(12) DEFAULT 'normal',tags VARCHAR(150) DEFAULT '',revision INT DEFAULT 0,
                archived DATETIME NULL,read_at DATETIME NULL,flag INT DEFAULT 0, PRIMARY KEY(channel,thread)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS inbox_history (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,channel VARCHAR(16),thread VARCHAR(24),actor INT,
                action VARCHAR(20),body TEXT,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,INDEX(channel,thread,id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS inbox_presence (
                actor INT PRIMARY KEY, state VARCHAR(12),updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public static function access(string $channel,string $id): void
    {
        $module=RecordInbox::MODULES[$channel]??$channel;
        if (!in_array($channel,['chat','email','sms','whatsapp','portal','tickets'],true) ||
            !DeskAccess::can("$module.view") || !preg_match('/^[1-9][0-9]{0,14}$/D',$id)) throw new DomainException('Conversation unavailable.',403);
        if (isset(RecordInbox::MODULES[$channel])) RecordInbox::record($channel,(int)$id);
        elseif ($channel==='chat') {
            $row=ChatSession::findById((int)$id);
            if (!$row || (DeskAccess::scope('chat')!=='all' && (int)$row['owner_id']!==auth_id())) throw new DomainException('Chat unavailable.',403);
        } elseif (strlen($id)<7) throw new DomainException('Invalid number.');
    }

    private static function agents(string $channel): array
    {
        $module=RecordInbox::MODULES[$channel]??$channel;
        $permission=$module.($channel==='portal'?'.edit':'.send');
        $result=[];
        foreach(db()->fetchAll("SELECT u.id,u.name,u.role,r.permissions,p.state FROM users u LEFT JOIN roles r ON r.slug=u.role
            LEFT JOIN inbox_presence p ON p.actor=u.id WHERE u.status='active' ORDER BY u.name") as $user) {
            $grants=DeskAccess::grants($user['role'],$user['permissions']);
            if (in_array($permission,$grants['permissions'],true) && ($channel==='chat'||$grants['scopes'][$module]==='all'||$user['id']==auth_id())) {
                $result[]=['id'=>(int)$user['id'],'name'=>$user['name'],'state'=>$user['state']??'unset'];
            }
        }
        return $result;
    }

    private static function times(string $channel,string $id): array
    {
        [$source,$out,$params]=match($channel){
            'chat'=>['chat_messages WHERE session_id=?',"sender_type='admin'",[$id]],
            'sms'=>['sms_messages WHERE phone_number IN (?,?)',"direction='outbound' AND status IN ('submitted','queued','accepted','sent','delivered','read')",[$id,'+'.$id]],
            'whatsapp'=>["whatsapp_messages WHERE IF(direction='inbound',from_number,to_number) IN (?,?)","direction='outbound' AND status IN ('submitted','queued','accepted','sent','delivered','read')",[$id,'+'.$id]],
            'tickets'=>["(SELECT created_at,0 sent FROM crm_tickets WHERE id=? UNION ALL SELECT created_at,author_type='staff' FROM crm_ticket_replies WHERE ticket_id=? AND is_internal_note=0) t",'sent',[$id,$id]],
            'email'=>["(SELECT created_at,0 sent FROM inquiries WHERE id=? UNION ALL SELECT created_at,sender='admin' AND status='submitted' FROM inbox_email WHERE inquiry_id=?) t",'sent',[$id,$id]],
            'portal'=>['portal_updates WHERE project_id=? AND client_id=(SELECT client_id FROM agency_projects WHERE id=?)','account_id IS NULL',[$id,$id]],
        };
        return db()->fetchOne("SELECT MIN(created_at) opened, MAX(created_at) latest, MIN(IF($out,created_at,NULL)) responded,NOW() clock FROM $source",$params);
    }

    public static function detail(string $channel,string $id,?array $change=null): array
    {
        self::access($channel,$id);
        self::ensure();
        $module=RecordInbox::MODULES[$channel]??$channel;
        $assign=DeskAccess::can("$module.assign");
        $edit=DeskAccess::can("$module.edit");
        $agents=$assign?self::agents($channel):[];
        $actor=auth_id();
        if ($change) {
            $action=$change['action']??'';
            $value=$change['value']??'';
            if (!is_string($value)||mb_strlen($value)>1500) throw new DomainException('Check your entry.');
            if ($action==='presence' && in_array($value,['available','away','busy'],true)) {
                db()->query('INSERT INTO inbox_presence(actor,state) VALUES(?,?) ON DUPLICATE KEY UPDATE state=VALUES(state)',[$actor,$value]);
            } else Identity::transaction(function() use($channel,$id,$actor,$change,$action,$value,$edit,$assign,$agents,$module) {
                db()->query('INSERT IGNORE INTO inbox_work(channel,thread) VALUES(?,?)',[$channel,$id]);
                $row=db()->fetchOne('SELECT * FROM inbox_work WHERE channel=? AND thread=? FOR UPDATE',[$channel,$id]);
                if ((int)$row['revision']!==(int)($change['revision']??-1)) throw new DomainException('Conversation changed. Refresh before editing.',409);
                $patch=[];
                $now=db()->fetchValue('SELECT NOW()');
                if ($assign && in_array($action,['claim','release','transfer'],true)) {
                    $chat=$channel==='chat'?db()->fetchOne('SELECT owner_id,status FROM chat_sessions WHERE id=? FOR UPDATE',[$id]):null;
                    $owner=(int)($chat?$chat['owner_id']:$row['owner']);
                    if (($chat && $chat['status']==='closed') || $owner!==(int)($change['previous']??-1) || ($owner && $action==='claim')) throw new DomainException('Ownership changed.',409);
                    if (($action==='transfer' && DeskAccess::scope($module)!=='all') || ($action==='release' && $owner!==$actor && auth()['role']!=='super_admin')) throw new DomainException('Transfer restricted.',403);
                    $next=match($action){'claim'=>$actor,'release'=>null,default=>(int)$value};
                    if ($action!=='release' && !in_array($next,array_column($agents,'id'),true)) throw new DomainException('Select an eligible agent.');
                    if ($chat) db()->query("UPDATE chat_sessions SET owner_id=?,status='handoff',is_human_handoff=1,waiting_since=IF(? IS NULL,NOW(),NULL) WHERE id=?",[$next,$next,$id]);
                    $patch['owner']=$next;
                } elseif ($action==='unread' || $action==='read') {
                    $patch=['flag'=>(int)($action==='unread'),'read_at'=>$now];
                } elseif ($edit && $action==='note' && trim($value)!=='') {
                    // Notes live only in the staff history.
                } elseif ($edit && $action==='organize' && in_array($value,['normal','high','urgent'],true) && is_string($change['tags']??null) && mb_strlen($change['tags'])<=150) {
                    $patch=['priority'=>$value,'tags'=>trim($change['tags'])];
                } elseif ($edit && in_array($action,['archive','restore'],true)) {
                    $patch['archived']=$action==='archive'?$now:null;
                } else throw new DomainException('Action unavailable.',403);
                db()->update('inbox_work',$patch+['revision'=>$row['revision']+1],'channel=:ch AND thread=:th',['ch'=>$channel,'th'=>$id]);
                db()->insert('inbox_history',['channel'=>$channel,'thread'=>$id,'actor'=>$actor,'action'=>$action,'body'=>$value]);
            });
        }
        $work=db()->fetchOne('SELECT * FROM inbox_work WHERE channel=? AND thread=?',[$channel,$id])??['revision'=>0,'priority'=>'normal','tags'=>''];
        if ($channel==='chat') $work['owner']=ChatSession::findById((int)$id)['owner_id'];
        $work['ownerName']=db()->fetchValue('SELECT name FROM users WHERE id=?',[$work['owner']??0])?:null;
        $work['presence']=db()->fetchValue('SELECT state FROM inbox_presence WHERE actor=?',[$actor])?:'';
        $work['history']=db()->fetchAll('SELECT h.action,h.body,h.created_at,u.name FROM inbox_history h LEFT JOIN users u ON u.id=h.actor WHERE h.channel=? AND h.thread=? ORDER BY h.id DESC LIMIT 40',[$channel,$id]);
        $times=self::times($channel,$id);
        if ($channel!=='chat') {
            $latest=$channel==='tickets'?db()->fetchValue('SELECT updated_at FROM crm_tickets WHERE id=?',[$id]):$times['latest'];
            if (($work['read_at']??'')<$latest) $work['flag']=1;
            if (($work['archived']??'')<$latest) $work['archived']=null;
        }
        [$first,$resolution]=match($work['priority']){'urgent'=>[15,240],'high'=>[60,720],default=>[240,1440]};
        $resolved=match($channel){
            'chat'=>db()->fetchValue("SELECT last_active_at FROM chat_sessions WHERE id=? AND status='closed'",[$id]),
            'tickets'=>db()->fetchValue("SELECT resolved_at FROM crm_tickets WHERE id=? AND status IN ('resolved','closed')",[$id]),
            default=>null,
        };
        foreach (['response'=>[$first,$times['responded']],'resolution'=>[$resolution,$resolved?:$work['archived']??null]] as $name=>[$minutes,$end]) {
            $elapsed=max(0,(int)((strtotime($end?:$times['clock'])-strtotime($times['opened']?:$times['clock']))/60));
            $work[$name]=['target'=>$minutes,'elapsed'=>$elapsed,'done'=>(bool)$end];
        }
        return $work+compact('assign','edit','agents');
    }
}
