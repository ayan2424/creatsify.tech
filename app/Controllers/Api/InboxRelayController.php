<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Models\{RecordInbox,SmsMessage,InboxDispatch,Newsletter,StudioJobs};
use Core\{Request,Response};

final class InboxRelayController
{
    public static function valid(string $key,string $stamp,string $raw,string $signature): bool
    {
        return strlen($key)>=32 && ctype_digit($stamp) && abs(time()-(int)$stamp)<=300 && strlen($raw)<=65536
            && hash_equals(hash_hmac('sha256',$stamp.'.'.$raw,$key),$signature);
    }

    public function receive(Request $request): Response
    {
        $raw=$request->getRawBody();
        if (!self::valid((string)env('INBOX_EVENT_KEY',''),(string)$request->getHeader('X-Event-Time'),$raw,
            (string)$request->getHeader('X-Event-Signature'))) return Response::json(['error'=>'Invalid signature.'],401);
        $event=json_decode($raw,true);
        if (!is_array($event) || !self::apply($event)) return Response::json(['error'=>'Unsupported event.'],422);
        return Response::json(['accepted'=>true]);
    }

    public static function apply(array $event): bool
    {
        $type=$event['type']??'';
        $id=$event['id']??null;
        $email=$event['email']??'';
        $body=$event['message']??'';
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_.:-]{1,180}$/D',$id) || !is_string($body)) return false;
        if ($type==='sms') {
            $phone=$event['phone']??'';
            if (!is_string($phone) || !preg_match('/^\+[1-9]\d{6,14}$/D',$phone) || !trim($body) || mb_strlen($body)>1600) return false;
            SmsMessage::inbound('PK'.substr(hash('sha256',$id),0,32),$phone,$body);
            return true;
        }
        if (!is_string($email) || !filter_var($email,FILTER_VALIDATE_EMAIL)) return false;
        if (in_array($type,['bounce','complaint'],true)) {
            InboxDispatch::ensure();
            db()->query('INSERT IGNORE INTO inbox_suppression(address,reason) VALUES(?,?)',[InboxDispatch::address($email),$type]);
        }
        if (in_array($type,['bounce','complaint','conversion','delivered'],true)) {
            StudioJobs::ensure();
            return Newsletter::feedback($email,$type,(int)($event['campaign']??0));
        }
        $thread=$event['inquiry']??0;
        if ($type!=='email' || !is_int($thread) || $thread<1 || !trim($body) || mb_strlen($body)>8000) return false;
        RecordInbox::ensure('email');
        db()->query("INSERT IGNORE INTO inbox_email(inquiry_id,sender,message,status,event_key)
            SELECT id,'visitor',?,'received',? FROM inquiries WHERE id=? AND email=? AND archived_at IS NULL",
            [$body,hash('sha256',$id),$thread,$email]);
        return true;
    }
}
