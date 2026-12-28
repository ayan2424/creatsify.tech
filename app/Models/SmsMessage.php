<?php
declare(strict_types=1);
namespace App\Models;

final class SmsMessage
{
    public const STATES = ['accepted','queued','sending','sent','canceled','failed','undelivered','delivered'];

    public static function ensure(): void
    {
        static $ready = false;
        if ($ready) return;
        try {
            db()->query('SELECT provider_id FROM sms_messages LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S22') throw $e;
            try {
                db()->query('ALTER TABLE sms_messages ADD provider_id VARCHAR(40) NULL UNIQUE');
            } catch (\PDOException $race) {
                if ($race->getCode()!=='42S21') throw $race;
            }
        }
        try {
            db()->query('SELECT 1 FROM sms_receipts,sms_preferences LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS sms_receipts (
                provider_id VARCHAR(40) PRIMARY KEY, phone VARCHAR(18) NOT NULL, stage TINYINT NOT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS sms_preferences (
                phone VARCHAR(18) PRIMARY KEY, blocked TINYINT NOT NULL, last_id BIGINT NOT NULL
            ) ENGINE=InnoDB");
        }
        $ready = true;
    }

    public static function blocked(string $phone): bool
    {
        self::ensure();
        return (bool)db()->fetchValue('SELECT blocked FROM sms_preferences WHERE phone=?',[$phone]);
    }

    public static function inbound(string $sid, string $phone, string $text, string $optOutType=''): void
    {
        self::ensure();
        db()->beginTransaction();
        try {
            db()->query("INSERT INTO sms_messages(provider_id,direction,phone_number,message,status)
                VALUES (?,'inbound',?,?,'received') ON DUPLICATE KEY UPDATE id=id",[$sid,$phone,$text]);
            $id = (int)db()->fetchValue('SELECT id FROM sms_messages WHERE provider_id=?',[$sid]);
            $blocked = match (strtoupper(trim($optOutType ?: $text))) {
                'STOP','STOPALL','CANCEL','END','QUIT','UNSUBSCRIBE','REVOKE','OPTOUT'=>1,
                'START','UNSTOP'=>0,
                default=>null,
            };
            if ($blocked!==null) {
                db()->query("INSERT INTO sms_preferences (phone,blocked,last_id) VALUES (?,?,?)
                    ON DUPLICATE KEY UPDATE blocked=IF(last_id<?,?,blocked),last_id=GREATEST(last_id,?)",
                    [$phone,$blocked,$id,$id,$blocked,$id]);
            }
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function receipt(string $sid,string $phone,string $status): void
    {
        self::ensure();
        $stage = array_search($status,self::STATES,true);
        if ($stage===false) return;
        db()->query("INSERT INTO sms_receipts(provider_id,phone,stage) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE stage=IF(phone=?,GREATEST(stage,?),stage)",[$sid,$phone,$stage,$phone,$stage]);
        self::reconcile($sid);
    }

    private static function reconcile(string $sid): void
    {
        $states = "'".implode("','",self::STATES)."'";
        db()->query("UPDATE sms_messages m JOIN sms_receipts r ON m.provider_id=BINARY r.provider_id AND m.phone_number=BINARY r.phone
            SET m.status=ELT(r.stage+1,$states)
            WHERE m.direction='outbound' AND m.provider_id=? AND FIELD(m.status,$states)<=r.stage",[$sid]);
    }

    public static function outbound(string $phone,string $text,string $status,?string $sid=null): void
    {
        self::ensure();
        db()->query("INSERT INTO sms_messages(provider_id,direction,phone_number,message,status)
            VALUES (?,'outbound',?,?,?) ON DUPLICATE KEY UPDATE id=id",[$sid,$phone,$text,$status]);
        if ($sid) self::reconcile($sid);
    }

    public static function recentConversations(): array
    {
        return db()->fetchAll("SELECT phone_number,message,direction,status,created_at FROM sms_messages
            WHERE id IN (SELECT MAX(id) FROM sms_messages GROUP BY TRIM(LEADING '+' FROM phone_number)) ORDER BY id DESC LIMIT 100");
    }

    public static function forContact(string $phone): array
    {
        $clean = clean_phone_number($phone,false);
        if (!preg_match('/^[1-9]\d{6,14}$/D',$clean)) return [];
        return array_reverse(db()->fetchAll("SELECT * FROM sms_messages WHERE phone_number IN (?,?) ORDER BY id DESC LIMIT 150",
            [$clean,'+'.$clean]));
    }
}
