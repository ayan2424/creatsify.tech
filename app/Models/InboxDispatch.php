<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\Identity;
use DomainException;

/** A durable reservation survives a lost provider response or interrupted HTTP request. */
final class InboxDispatch
{
    public const SUPPRESSION='address CHAR(64) PRIMARY KEY, reason VARCHAR(16),created_at DATETIME DEFAULT CURRENT_TIMESTAMP';
    public const CHANNELS=['email','sms','whatsapp'];

    public static function ensure(): void
    {
        try {db()->query('SELECT 1 FROM inbox_dispatch,inbox_channels,inbox_suppression LIMIT 0');}
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS inbox_channels (
                channel VARCHAR(16) PRIMARY KEY, mode VARCHAR(12) NOT NULL DEFAULT 'live', quota INT DEFAULT 0,
                checked DATETIME NULL, result VARCHAR(32) NULL
            ) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS inbox_dispatch (
                id BIGINT PRIMARY KEY AUTO_INCREMENT, channel VARCHAR(16), address CHAR(64), hint VARCHAR(16),
                operation CHAR(64) UNIQUE, actor INT, units INT, usd DECIMAL(14,6) NULL, state VARCHAR(16),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX(channel,address,state), INDEX(channel,created_at)
            ) ENGINE=InnoDB");
            db()->query('CREATE TABLE IF NOT EXISTS inbox_suppression ('.self::SUPPRESSION.') ENGINE=InnoDB');
        }
    }

    public static function address(string $to): string
    {
        return hash('sha256',strtolower(trim($to)));
    }

    public static function segments(string $message): int
    {
        $basic="@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
        $units=0;
        foreach (mb_str_split($message) as $char) {
            if (str_contains($basic,$char)) ++$units;
            elseif (str_contains("^{}\\[~]|€\f",$char)) $units+=2;
            else {
                $units=strlen(mb_convert_encoding($message,'UTF-16BE','UTF-8'))/2;
                return (int)ceil($units/($units>70?67:70));
            }
        }
        return (int)ceil($units/($units>160?153:160));
    }

    public static function run(string $channel,string $to,string $message,string $token,callable $send): string
    {
        if (!in_array($channel,self::CHANNELS,true) || !preg_match('/^[a-f0-9]{32}$/D',$token)) throw new DomainException('Refresh before sending.');
        self::ensure();
        $address=self::address($to);
        $operation=hash('sha256',auth_id().":$channel:$address:$token");
        $units=$channel==='sms'?self::segments($message):1;
        $price=env('INBOX_'.strtoupper($channel).'_UNIT_USD');
        $id=Identity::transaction(function() use($channel,$address,$operation,$units,$price,$to) {
            db()->query('INSERT IGNORE INTO inbox_channels(channel) VALUES(?)',[$channel]);
            $config=db()->fetchOne('SELECT * FROM inbox_channels WHERE channel=? FOR UPDATE',[$channel]);
            $previous=db()->fetchOne('SELECT id,state FROM inbox_dispatch WHERE operation=?',[$operation]);
            if (($previous['state']??'')==='submitted') return 0;
            if ($config['mode']!=='live') throw new DomainException('Outbound sends are '.$config['mode'].'. Check Integrations.',409);
            if (db()->fetchValue('SELECT 1 FROM inbox_suppression WHERE address=?',[$address])) throw new DomainException('Recipient suppressed.',409);
            if (db()->fetchValue("SELECT 1 FROM inbox_dispatch WHERE channel=? AND address=? AND state IN ('pending','uncertain')",[$channel,$address])) {
                throw new DomainException('Previous send unconfirmed. Ask a super admin to reconcile in Integrations.',409);
            }
            if ($config['quota']) {
                $used=db()->fetchValue("SELECT SUM(units) FROM inbox_dispatch WHERE channel=? AND created_at>=CURDATE() AND state<>'failed'",[$channel]);
                if ($used+$units>$config['quota']) throw new DomainException('Daily channel limit reached.',429);
            }
            if ($previous) {
                db()->query("UPDATE inbox_dispatch SET operation=NULL WHERE id=? AND state='failed'",[$previous['id']]);
            }
            return db()->insert('inbox_dispatch',[
                'channel'=>$channel,'address'=>$address,'operation'=>$operation,'actor'=>auth_id(),
                'hint'=>$channel==='email'?mb_substr(explode('@',$to)[0],0,2).'…':'…'.substr($to,-4),
                'state'=>'pending','units'=>$units,'usd'=>is_numeric($price)&&$price>=0?$units*$price:null,
            ]);
        });
        if (!$id) return 'submitted';
        $state='uncertain';
        try {
            $result=$send();
            if ($result['success']) $state='submitted';
            elseif (($result['http_code']??0)>=400 && $result['http_code']<500 && $result['http_code']!==408) $state='failed';
        } finally {
            db()->query("UPDATE inbox_dispatch SET state=? WHERE id=? AND state='pending'",[$state,$id]);
        }
        if ($state!=='submitted') throw new DomainException($state==='failed'?'Provider declined the message.':'Submission unconfirmed. Reconcile in Integrations before retrying.',502);
        return $state;
    }
}
