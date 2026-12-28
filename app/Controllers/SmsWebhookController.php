<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\SmsMessage;
use Core\Request;
use Core\Response;

final class SmsWebhookController
{
    public static function valid(string $url,array $fields,string $signature,string $token): bool
    {
        if ($token==='' || $signature==='' || !str_starts_with($url,'https://')) return false;
        ksort($fields,SORT_STRING);
        foreach ($fields as $key=>$value) {
            if (!is_string($value)) return false;
            $url .= $key.$value;
        }
        return hash_equals(base64_encode(hash_hmac('sha1',$url,$token,true)),$signature);
    }

    public function handle(Request $request): Response
    {
        $url = trim((string)env('TWILIO_SMS_CALLBACK',''));
        $sid = (string)setting('sms_twilio_sid','');
        $sender = clean_phone_number(setting('sms_twilio_from',''),true);
        $fields = $request->all();
        if (!str_starts_with((string)$request->getHeader('Content-Type'),'application/x-www-form-urlencoded')
            || str_contains($request->getUri(),'?') || !$sid || !$sender || ($fields['AccountSid']??'')!==$sid
            || !self::valid($url,$fields,(string)$request->getHeader('X-Twilio-Signature'),(string)setting('sms_twilio_token',''))) {
            return Response::make('',403);
        }
        $id = $fields['MessageSid'] ?? '';
        $from = $fields['From'] ?? '';
        $to = $fields['To'] ?? '';
        if (!preg_match('/^(SM|MM)[a-f0-9]{32}$/iD',$id)) return Response::make('',422);
        if ($to===$sender && isset($fields['Body']) && preg_match('/^\+[1-9]\d{6,14}$/D',$from)) {
            SmsMessage::inbound($id,$from,$fields['Body'],$fields['OptOutType'] ?? '');
        } elseif ($from===$sender && isset($fields['MessageStatus']) && preg_match('/^\+[1-9]\d{6,14}$/D',$to)) {
            SmsMessage::receipt($id,$to,$fields['MessageStatus']);
        } else {
            return Response::make('',422);
        }
        return Response::make('<Response/>',200,['Content-Type'=>'text/xml']);
    }
}
