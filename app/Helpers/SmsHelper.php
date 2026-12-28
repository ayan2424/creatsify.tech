<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\SmsMessage;

final class SmsHelper
{
    public function sendSms(string $recipientPhone,string $message): array
    {
        $phone = clean_phone_number($recipientPhone,true);
        $text = trim($message);
        if (!preg_match('/^\+[1-9]\d{6,14}$/D',$phone) || $text==='' || mb_strlen($text)>1600) {
            return ['success'=>false,'error'=>'Use a phone number with country code and up to 1,600 characters.'];
        }
        if (SmsMessage::blocked($phone)) return ['success'=>false,'error'=>'Recipient opted out.'];
        if (!function_exists('curl_init')) return ['success'=>false,'error'=>'Enable PHP cURL for SMS.'];
        $twilio = setting('sms_gateway','twilio')==='twilio';
        $options = [];
        if (!$twilio) {
            $url = (string)env('SMS_PK_ENDPOINT','');
            $key = (string)setting('sms_pak_api_key','');
            if (!filter_var($url,FILTER_VALIDATE_URL) || !str_starts_with($url,'https://') || !$key) {
                return ['success'=>false,'error'=>'Configure the regional HTTPS endpoint and key.'];
            }
            $data = ['key'=>$key,'receiver'=>substr($phone,1),'sender'=>setting('sms_pak_sender','Creatsify'),'msg'=>$text];
        } else {
            $sid = (string)setting('sms_twilio_sid','');
            $token = (string)setting('sms_twilio_token','');
            $from = clean_phone_number(setting('sms_twilio_from',''),true);
            if (!preg_match('/^AC[a-f0-9]{32}$/iD',$sid) || !$token || !$from) {
                return ['success'=>false,'error'=>'Configure the Twilio account, token and sender.'];
            }
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
            $data = ['From'=>$from,'To'=>$phone,'Body'=>$text];
            $callback = trim((string)env('TWILIO_SMS_CALLBACK',''));
            if (str_starts_with($callback,'https://')) $data['StatusCallback'] = $callback;
            $options[CURLOPT_USERPWD] = $sid.':'.$token;
        }
        $handle = curl_init($url);
        curl_setopt_array($handle,$options+[
            CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($data), CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>15, CURLOPT_SSL_VERIFYPEER=>true,
        ]);
        $body = curl_exec($handle);
        $code = curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
        $json = json_decode((string)$body,true);
        $id = $twilio && preg_match('/^(SM|MM)[a-f0-9]{32}$/iD',$json['sid'] ?? '') ? $json['sid'] : null;
        $state = match (true) {
            !$code || $code>=500 => 'unknown',
            $code<200 || $code>=300 => 'failed',
            !$twilio => 'submitted',
            !$id => 'unknown',
            in_array($json['status'] ?? '',SmsMessage::STATES,true) => $json['status'],
            default => 'accepted',
        };
        SmsMessage::outbound($phone,$text,$state,$id);
        $ok = !in_array($state,['failed','undelivered','canceled','unknown'],true);
        return ['success'=>$ok,'http_code'=>$code,'sid'=>$id,'status'=>$state,'error'=>$state==='unknown'
            ? 'Delivery uncertain. Check your provider before retrying.' : 'Gateway declined the message.'];
    }
}
