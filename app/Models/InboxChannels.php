<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\MessageChannel;
use DomainException;

final class InboxChannels
{
    public static function health(): array
    {
        InboxDispatch::ensure();
        RecordInbox::ensure('email');
        SmsMessage::ensure();
        $result=[];
        foreach (InboxDispatch::CHANNELS as $channel) {
            $config=db()->fetchOne('SELECT mode,quota,result,checked FROM inbox_channels WHERE channel=?',[$channel]);
            $result[$channel]=($config??['mode'=>'live','quota'=>0,'result'=>null,'checked'=>null])
                +db()->fetchOne("SELECT COALESCE(SUM(IF(state='failed',0,units)),0) used,
                    COUNT(IF(state='submitted',1,NULL)) submitted,COUNT(IF(state='failed',1,NULL)) failed,
                    IF(COUNT(IF(state='submitted',1,NULL))=COUNT(IF(state='submitted',usd,NULL)),SUM(IF(state='submitted',usd,NULL)),NULL) estimated
                    FROM inbox_dispatch WHERE channel=? AND created_at>=CURDATE()",[$channel])
                +[
                    'last'=>db()->fetchValue("SELECT MAX(updated_at) FROM inbox_dispatch WHERE channel=? AND state='submitted'",[$channel]),
                    'webhook'=>db()->fetchValue(match($channel){
                        'sms'=>"SELECT GREATEST(COALESCE((SELECT MAX(updated_at) FROM sms_receipts),''),COALESCE(MAX(created_at),'')) FROM sms_messages WHERE direction='inbound'",
                        'email'=>"SELECT MAX(created_at) FROM inbox_email WHERE sender='visitor'",
                        'whatsapp'=>"SELECT MAX(created_at) FROM whatsapp_messages WHERE direction='inbound'",
                    }),
                    'holds'=>db()->fetchAll("SELECT id,hint,units,created_at FROM inbox_dispatch WHERE channel=?
                        AND (state='uncertain' OR (state='pending' AND created_at<NOW()-INTERVAL 10 MINUTE)) ORDER BY id LIMIT 20",[$channel]),
                ];
        }
        return $result;
    }

    public static function change(string $channel,array $data): string
    {
        if (!in_array($channel,InboxDispatch::CHANNELS,true)) throw new DomainException('Unknown channel.');
        InboxDispatch::ensure();
        $action=$data['action']??'';
        if ($action==='save') {
            $mode=$data['mode']??'';
            $quota=$data['quota']??'';
            if (!in_array($mode,['live','sandbox','paused','disabled'],true) || !is_scalar($quota) || !preg_match('/^\d{1,7}$/D',(string)$quota)) {
                throw new DomainException('Choose a mode and enter a whole number from 0 to 9999999.');
            }
            db()->query('INSERT INTO inbox_channels(channel,mode,quota) VALUES(?,?,?)
                ON DUPLICATE KEY UPDATE mode=VALUES(mode),quota=VALUES(quota),result=NULL,checked=NULL',[$channel,$mode,$quota]);
            audit_log('inbox_policy',$channel,null,compact('mode','quota'));
            return 'Inbox policy updated.';
        }
        if ($action==='test') {
            $mode=db()->fetchValue('SELECT mode FROM inbox_channels WHERE channel=?',[$channel])?:'live';
            if ($mode==='disabled') throw new DomainException('Enable the channel first.');
            if ($mode==='sandbox') {
                $sample=match($channel){
                    'sms'=>InboxDispatch::segments(str_repeat('A',161))===2,
                    'email'=>filter_var('preview@example.invalid',FILTER_VALIDATE_EMAIL),
                    'whatsapp'=>json_encode(['messaging_product'=>'whatsapp','type'=>'text','text'=>['body'=>'Test']]),
                };
                $result=$sample?'Simulation passed':'Simulation failed';
            } else {
                if (DeskSession::limited('probe:'.$channel.':'.auth_id(),5)) throw new DomainException('Try again later.',429);
                $ready=$channel==='email'?RecordInbox::ready('email'):MessageChannel::ready($channel);
                $result=!$ready?'Setup incomplete':(self::probe($channel)?'TLS verified':'TLS unavailable');
            }
            db()->query('INSERT INTO inbox_channels(channel,result,checked) VALUES(?,?,NOW())
                ON DUPLICATE KEY UPDATE result=VALUES(result),checked=NOW()',[$channel,$result]);
            audit_log('inbox_test',$channel,null,$result);
            return $result;
        }
        $id=(int)($data['id']??0);
        if (!in_array($action,['submitted','failed'],true) || !$id) throw new DomainException('Invalid action.');
        $updated=db()->query("UPDATE inbox_dispatch SET state=? WHERE channel=? AND id=?
            AND (state='uncertain' OR (state='pending' AND created_at<NOW()-INTERVAL 10 MINUTE))",[$action,$channel,$id])->rowCount();
        if (!$updated) throw new DomainException('Dispatch no longer on hold.',409);
        audit_log('inbox_reconcile',$channel,$id,$action);
        return 'Provider result recorded. No message sent.';
    }

    /** Pin one public IP and verify its certificate against the original hostname. Never authenticate. */
    private static function probe(string $channel): bool
    {
        $host=match($channel){
            'email'=>(string)setting('smtp_host'),
            'sms'=>setting('sms_gateway','twilio')==='twilio'?'api.twilio.com':(string)parse_url((string)env('SMS_PK_ENDPOINT'),PHP_URL_HOST),
            'whatsapp'=>'graph.facebook.com',
        };
        $port=$channel==='email'?(int)setting('smtp_port'):443;
        if (!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) || !in_array($port,$channel==='email'?[465,587,2525]:[443],true)) return false;
        $ip=gethostbyname($host);
        if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE)) return false;
        $ctx=stream_context_create(['ssl'=>['peer_name'=>$host,'verify_peer'=>true,'verify_peer_name'=>true]]);
        $socket=@stream_socket_client("tcp://$ip:$port",$code,$message,4,STREAM_CLIENT_CONNECT,$ctx);
        if (!$socket) return false;
        try {
            stream_set_timeout($socket,3);
            if ($channel==='email' && setting('smtp_encryption')==='tls') {
                if (!str_starts_with((string)fgets($socket,512),'220 ')) return false;
                fwrite($socket,"EHLO creatsify.tech\r\n");
                $deadline=microtime(true)+4;
                do {
                    if (microtime(true)>$deadline) return false;
                    $line=(string)fgets($socket,512);
                } while (str_starts_with($line,'250-'));
                if (!str_starts_with($line,'250 ')) return false;
                fwrite($socket,"STARTTLS\r\n");
                if (!str_starts_with((string)fgets($socket,512),'220 ')) return false;
            }
            return @stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)===true;
        } finally {fclose($socket);}
    }
}
