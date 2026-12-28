<?php
declare(strict_types=1);
namespace App\Models;

final class ChatSession
{
    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) return;
        foreach (['chat_sessions'=>['owner_id'=>'INT NULL', 'rating'=>'TINYINT NULL', 'waiting_since'=>'DATETIME NULL'],
                  'chat_messages'=>['request_id'=>'VARCHAR(64) NULL']] as $table=>$fields) {
            try {
                db()->query('SELECT '.implode(',',array_keys($fields))." FROM $table LIMIT 0");
            } catch (\PDOException $e) {
                if ($e->getCode() !== '42S22') throw $e;
                foreach ($fields as $key=>$definition) {
                    try {
                        db()->query("ALTER TABLE $table ADD COLUMN $key $definition");
                    } catch (\PDOException $duplicate) {
                        if ($duplicate->getCode() !== '42S21') throw $duplicate;
                    }
                }
            }
        }
        $ready = true;
    }

    public static function findById(int $id): ?array
    {
        self::ensure();
        return db()->fetchOne("SELECT s.*,u.name AS owner FROM chat_sessions s
            LEFT JOIN users u ON s.owner_id=u.id WHERE s.id=?",[$id]);
    }

    public static function allActiveWithUnread(bool $closed = false): array
    {
        self::ensure();
        $condition = $closed ? "s.status='closed'" : "s.status<>'closed'";
        return db()->fetchAll("SELECT s.*,u.name AS owner,
            (SELECT COUNT(*) FROM chat_messages m WHERE m.session_id=s.id AND m.sender_type='visitor' AND m.is_read=0) unread_count,
            (SELECT message FROM chat_messages m WHERE m.session_id=s.id ORDER BY m.id DESC LIMIT 1) last_message
            FROM chat_sessions s LEFT JOIN users u ON u.id=s.owner_id WHERE $condition
            AND EXISTS(SELECT 1 FROM chat_messages m WHERE m.session_id=s.id)
            ORDER BY (s.status='handoff' AND s.owner_id IS NULL) DESC, s.waiting_since ASC, s.last_active_at DESC LIMIT 100");
    }

    public static function state(?array $row): array
    {
        return ['status'=>match (true) {
            ($row['status'] ?? '')==='closed'=>'closed',
            isset($row['owner_id'])=>'assigned',
            !empty($row['is_human_handoff'])=>'waiting',
            default=>'assistant',
        }, 'rated'=>isset($row['rating'])];
    }

    // Serialize both sides of the conversation. Never hold the lock while calling a provider.
    private static function locked(callable $change): mixed
    {
        self::ensure();
        db()->beginTransaction();
        try {
            $result = $change();
            db()->commit();
            return $result;
        } catch (\Throwable $error) {
            db()->rollback();
            throw $error;
        }
    }

    public static function receive(string $token, string $message, ?string $key, bool $human, string $answer): array
    {
        return self::locked(function () use ($token,$message,$key,$human,$answer) {
            db()->query("INSERT INTO chat_sessions(session_token,visitor_name,status) VALUES (?,'Guest Visitor','active')
                ON DUPLICATE KEY UPDATE id=id",[$token]);
            $row = db()->fetchOne('SELECT * FROM chat_sessions WHERE session_token=? FOR UPDATE',[$token]);
            $id = (int)$row['id'];
            if ($row['status']==='closed') throw new \DomainException('Conversation resolved.');
            if (ChatMessage::alreadySaved($id,'visitor',$key)) return [$id,false];
            ChatMessage::add($id,'visitor','Visitor',$message,$key);
            $notify = $human && !$row['is_human_handoff'];
            db()->query('UPDATE chat_sessions SET last_active_at=NOW() WHERE id=?',[$id]);
            if (!$row['is_human_handoff']) {
                if ($notify) {
                    db()->query("UPDATE chat_sessions SET status='handoff',is_human_handoff=1,waiting_since=NOW() WHERE id=?",[$id]);
                }
                ChatMessage::add($id,'bot','Fluffy',$answer);
            }
            return [$id,$notify];
        });
    }

    public static function operate(int $id, array $agent, string $action, string $text='', ?string $key=null): void
    {
        self::locked(function () use ($id,$agent,$action,$text,$key) {
            $row = db()->fetchOne('SELECT * FROM chat_sessions WHERE id=? FOR UPDATE',[$id]);
            if (!$row || $row['status']==='closed') throw new \DomainException('Conversation unavailable or resolved.');
            $mine = (int)$row['owner_id']===(int)$agent['id'];
            if ($row['owner_id'] && !$mine && !($action==='release' && $agent['role']==='super_admin')) {
                throw new \DomainException('Another teammate owns this conversation.');
            }
            switch ($action) {
                case 'claim':
                    db()->query("UPDATE chat_sessions SET owner_id=?,status='handoff',is_human_handoff=1,waiting_since=NULL WHERE id=?",[$agent['id'],$id]);
                    break;
                case 'release':
                    if (!$row['owner_id']) throw new \DomainException('Already unassigned.');
                    db()->query("UPDATE chat_sessions SET owner_id=NULL,waiting_since=NOW() WHERE id=?",[$id]);
                    break;
                case 'reply':
                    if (!$mine) throw new \DomainException('Take the conversation before replying.');
                    if (ChatMessage::alreadySaved($id,'admin',$key)) return;
                    ChatMessage::add($id,'admin',$agent['name'],$text,$key);
                    db()->query('UPDATE chat_sessions SET last_active_at=NOW() WHERE id=?',[$id]);
                    break;
                case 'close':
                    if (!$mine) throw new \DomainException('Take the conversation before resolving.');
                    db()->query("UPDATE chat_sessions SET status='closed',is_human_handoff=0 WHERE id=?",[$id]);
                    break;
                default: throw new \DomainException('Unknown action.');
            }
            if ($action!=='release') ChatMessage::markReadForSession($id);
        });
    }

    public static function rate(string $token, int $score): bool
    {
        self::ensure();
        return $score>=1 && $score<=5 && db()->query("UPDATE chat_sessions SET rating=?,last_active_at=last_active_at
            WHERE session_token=? AND status='closed' AND rating IS NULL",[$score,$token])->rowCount()===1;
    }
}
