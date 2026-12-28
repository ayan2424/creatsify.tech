<?php
declare(strict_types=1);
namespace App\Helpers;

final class MessageChannel
{
    public static function ready(string $channel): bool
    {
        if (!function_exists('curl_init')) return false;
        if ($channel==='whatsapp') {
            return ctype_digit(trim((string)setting('wa_phone_number_id'))) && trim((string)setting('wa_access_token'))!=='';
        }
        if (setting('sms_gateway','twilio')!=='twilio') {
            $url = (string)env('SMS_PK_ENDPOINT','');
            return str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL) && trim((string)setting('sms_pak_api_key'))!=='';
        }
        return preg_match('/^AC[a-f0-9]{32}$/iD',(string)setting('sms_twilio_sid'))
            && trim((string)setting('sms_twilio_token'))!==''
            && clean_phone_number(setting('sms_twilio_from',''),true)!=='';
    }

    public static function label(?string $state): string
    {
        return match ($state) {
            'credentials_missing'=>'Not sent · setup needed',
            'failed','undelivered'=>'Not delivered',
            null,'','unknown'=>'Delivery unconfirmed',
            'received'=>'Received',
            default=>ucfirst(str_replace('_',' ',$state)),
        };
    }
}
