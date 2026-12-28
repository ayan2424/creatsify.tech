<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Helpers\ReplyDraft;
use App\Models\DeliveryQueue;
use Core\Request;
use Core\Response;

final class IntegrationsController
{
    public function index(Request $request): Response
    {
        $queue = DeliveryQueue::overview();
        $enabled = DeliveryQueue::enabled();
        $wa = \App\Helpers\MessageChannel::ready('whatsapp');
        $meta = $wa && env('WHATSAPP_APP_SECRET') && env('WHATSAPP_VERIFY_TOKEN',setting('wa_verify_token'));
        $twilio = setting('sms_gateway','twilio')==='twilio';
        $sms = \App\Helpers\MessageChannel::ready('sms');
        $callback = preg_match('~^https://[^?#]+/api/webhooks/twilio/sms$~D',(string)env('TWILIO_SMS_CALLBACK',''));
        $channels = [
            'email'=>['Email',setting('smtp_host') && setting('smtp_host')!=='localhost'?'SMTP configured':'Native mail selected','mail'],
            'whatsapp'=>['WhatsApp',$meta?'Callbacks configured':($wa?'Check verification keys':'Check credentials and cURL'),'whatsapp'],
            'sms'=>[$twilio?'Twilio SMS':'Regional SMS',!$sms?'Check credentials and cURL':($twilio && $callback?'Callbacks configured':'Outbound only'),'sms'],
            'ai'=>['Staff suggestions',ReplyDraft::enabled()?'AI rewrite available':'Local guide only',null],
        ];
        $activity = [];
        foreach (['sms'=>'sms_messages','whatsapp'=>'whatsapp_messages'] as $channel=>$table) {
            $activity[$channel] = db()->fetchOne("SELECT created_at,status FROM $table ORDER BY id DESC LIMIT 1");
        }
        return view('admin/integrations/index',$queue+compact('enabled','channels','activity')+['meta_title'=>'Integrations']);
    }

    public function resume(Request $request,string $id): Response
    {
        if (DeliveryQueue::enabled() && DeliveryQueue::resume((int)$id)) {
            audit_log('resume_delivery','delivery_job',(int)$id,'Staff alert requeued');
            flash('success','Alert queued for the next worker run.');
        } else {
            flash('error','This alert is no longer eligible to resume.');
        }
        return Response::redirect('/admin/integrations');
    }
}
