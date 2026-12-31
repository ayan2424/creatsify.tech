<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\DeliveryQueue;
use App\Models\SmsMessage;

final class StaffAlerts
{
    private const CHANNELS = ['inquiry'=>['whatsapp','sms','email'], 'ticket'=>['whatsapp'], 'handoff'=>['whatsapp']];
    private const SETTINGS = ['whatsapp'=>'wa_admin_notification_phone','sms'=>'sms_admin_phone','email'=>'site_email'];

    public static function schedule(string $event,int $id): bool
    {
        if (!DeliveryQueue::enabled() || $id<1) return false;
        foreach (self::CHANNELS[$event] as $channel) {
            $to = trim((string)setting(self::SETTINGS[$channel],''));
            if ($to!=='') DeliveryQueue::queue($event,$id,$channel,$to);
        }
        return true;
    }

    public static function classify(array $result): string
    {
        if (!empty($result['success'])) return 'submitted';
        $code = (int)($result['http_code'] ?? 0);
        return match (true) {
            $code===429=>'retry',
            in_array($code,[401,403],true)=>'paused',
            $code===0 || $code===408 || $code>=500=>'uncertain',
            default=>'rejected',
        };
    }

    public static function send(array $job): string
    {
        $channel = $job['channel'];
        $id = (int)$job['record_id'];
        $event = $job['event_name'];
        if (!in_array($channel,self::CHANNELS[$event] ?? [],true)) return 'skipped';
        $to = trim((string)setting(self::SETTINGS[$channel],''));
        if (!$to || hash('sha256',$to)!==$job['destination']) return 'skipped';
        [$title,$path,$query] = match ($event) {
            'inquiry'=>['New project inquiry','/admin/inquiries','SELECT 1 FROM inquiries WHERE id=? AND archived_at IS NULL'],
            'ticket'=>['New support ticket',"/admin/crm/tickets/$id",'SELECT 1 FROM crm_tickets WHERE id=?'],
            'handoff'=>['Visitor waiting for support',"/admin/chat?session_id=$id",
                "SELECT 1 FROM chat_sessions WHERE id=? AND status='handoff' AND owner_id IS NULL"],
        };
        if (!db()->fetchValue($query,[$id])) return 'skipped';
        $origin = rtrim((string)env('APP_URL',''),'/');
        if (!filter_var($origin,FILTER_VALIDATE_URL) || !str_starts_with($origin,'https://')) return 'paused';
        $link = $origin.$path;
        $text = "Creatsify · $title #$id. $link";
        if ($channel==='email') {
            if (!filter_var($to,FILTER_VALIDATE_EMAIL)) return 'paused';
            return (new Mailer())->send($to,"$title #$id",'<p>'.e($title).' <a href="'.e($link).'">Open desk</a></p>') ? 'submitted' : 'uncertain';
        }
        if (!function_exists('curl_init')) return 'paused';
        if ($channel==='whatsapp') {
            if (!setting('wa_phone_number_id') || !setting('wa_access_token')) return 'paused';
            $policy=\App\Models\WhatsAppEvents::policy(clean_phone_number($to,false));
            if ($policy['blocked']) return 'skipped';
            $template=$policy['windowOpen']?'':(string)env('WA_STAFF_TEMPLATE','');
            if (!$policy['windowOpen'] && !$template) return 'paused';
            return self::classify((new WhatsAppHelper())->sendMessage($to,$text,$template));
        }
        if (SmsMessage::blocked(clean_phone_number($to,true))) return 'skipped';
        $result = (new SmsHelper())->sendSms($to,$text);
        return isset($result['http_code']) ? self::classify($result) : 'paused';
    }
}
