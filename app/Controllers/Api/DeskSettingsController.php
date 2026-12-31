<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\Mailer;
use App\Helpers\MessageChannel;
use App\Helpers\ReplyDraft;
use App\Models\DeliveryQueue;
use App\Models\InboxChannels;
use App\Models\AiPolicy;
use App\Models\DeskSession;
use App\Models\Setting;
use Core\Request;
use Core\Response;

final class DeskSettingsController
{
    private const FIELDS = [
        'general'=>'site_name site_title site_tagline site_email site_phone whatsapp_number whatsapp_visibility site_location business_hours studio_linkedin studio_instagram meta_description',
        'appearance'=>'primary_accent dark_mode_default site_icon site_logo site_logo_light header_menu footer_credit',
        'founder'=>'founder_name founder_title founder_bio founder_github founder_linkedin',
        'mail'=>'smtp_host smtp_port smtp_user smtp_pass smtp_encryption smtp_from_email smtp_from_name',
        'whatsapp'=>'wa_phone_number_id wa_admin_notification_phone wa_access_token wa_verify_token wa_auto_reply_enabled',
        'sms'=>'sms_gateway sms_admin_phone sms_twilio_sid sms_twilio_token sms_twilio_from sms_pak_sender sms_pak_api_key',
        'custom_code'=>'custom_css custom_header_code custom_footer_code',
    ];
    private const PRIVATE_FIELDS = ['smtp_pass','wa_access_token','wa_verify_token','sms_twilio_sid','sms_twilio_token','sms_pak_api_key'];
    private const ENUMS = [
        'whatsapp_visibility'=>['hidden','confirmed'],
        'smtp_encryption'=>['tls','ssl'],'sms_gateway'=>['twilio','pakistan'],
        'dark_mode_default'=>['1','0'],'wa_auto_reply_enabled'=>['1','0'],
    ];

    private function reply(array $data,int $status=200): Response
    {
        return Response::json($data,$status,['Cache-Control'=>'private, no-store']);
    }

    private function forbidden(): Response
    {
        return $this->reply(['error'=>'Owner access required.'],403);
    }

    public static function form(): array
    {
        $values = $secrets = [];
        foreach (self::FIELDS as $group=>$list) {
            foreach (explode(' ',$list) as $key) {
                $value = (string)setting($key,self::ENUMS[$key][0] ?? '');
                if (in_array($key,self::PRIVATE_FIELDS,true)) {
                    $secrets[$key] = trim($value)!=='';
                    $value = '';
                }
                $values[$group][$key] = $value;
            }
        }
        return compact('values','secrets')+['options'=>self::ENUMS];
    }

    public function settings(Request $request): Response
    {
        if (!has_role('super_admin')) return $this->forbidden();
        return $this->reply(self::form());
    }

    public static function validate(string $group,array $values): array
    {
        if (!isset(self::FIELDS[$group]) || !$values || array_diff(array_keys($values),explode(' ',self::FIELDS[$group]))) {
            throw new \DomainException('Choose a valid settings group and fields.');
        }
        $clean = [];
        foreach ($values as $key=>$raw) {
            if (!is_string($raw) || strlen($raw)>60000) throw new \DomainException('Invalid setting value.');
            $value = trim($raw);
            if (in_array($key,self::PRIVATE_FIELDS,true) && $value==='') continue;
            if (isset(self::ENUMS[$key]) && !in_array($value,self::ENUMS[$key],true)) throw new \DomainException('Select a supported option.');
            if ($group!=='custom_code' && !in_array($key,['founder_bio','meta_description'],true) && preg_match('/[\x00-\x1f]/',$value)) {
                throw new \DomainException('Use a single line for this setting.');
            }
            if ($value!=='' && !match ($key) {
                'site_email','smtp_from_email'=>(bool)filter_var($value,FILTER_VALIDATE_EMAIL),
                'founder_github','founder_linkedin'=>str_starts_with($value,'https://') && filter_var($value,FILTER_VALIDATE_URL),
                'smtp_port'=>in_array($value,['25','465','587','2525'],true),
                'smtp_host'=>filter_var($value,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) && !filter_var($value,FILTER_VALIDATE_IP),
                'footer_credit'=>mb_strlen($value)<=80,
                'header_menu'=>!array_diff(array_map('trim',explode(',',$value)),['home','services','portfolio','packages','software','reviews','about']),
                'primary_accent'=>preg_match('/^#[a-f0-9]{6}$/iD',$value),
                'sms_twilio_sid'=>preg_match('/^AC[a-f0-9]{32}$/iD',$value),
                'wa_phone_number_id'=>ctype_digit($value),
                'whatsapp_number'=>\App\Helpers\PublicContact::phone($value)!=='',
                'studio_instagram','studio_linkedin'=>\App\Helpers\PublicContact::social($value)!=='',
                'site_location','business_hours'=>mb_strlen($value)<=100,
                'sms_twilio_from','sms_admin_phone','wa_admin_notification_phone'=>preg_match('/^\+?[1-9][0-9]{6,14}$/D',$value),
                'site_logo','site_logo_light','site_icon'=>preg_match('~^/(assets|uploads)/[\w./-]+$~D',$value) && !str_contains($value,'..'),
                default=>true,
            }) throw new \DomainException('Check the value for '.str_replace('_',' ',$key).'.');
            $clean[$key] = in_array($key,self::PRIVATE_FIELDS,true)?$raw:$value;
        }
        if ($group === 'general' && ($clean['whatsapp_visibility'] ?? '') === 'confirmed'
            && !\App\Helpers\PublicContact::phone($clean['whatsapp_number'] ?? '')) {
            throw new \DomainException('Confirm a valid public number or hide WhatsApp.');
        }
        return $clean;
    }

    public function save(Request $request): Response
    {
        if (!has_role('super_admin') || env('DEMO_MODE',false)) return $this->forbidden();
        $group = (string)$request->input('group');
        try {
            $data = self::validate($group,(array)$request->input('values',[]));
            if (!$data) throw new \DomainException('Enter a new value to change the saved secret.');
            // Replacing an SMTP host must never forward a saved password to the new host.
            if (isset($data['smtp_host']) && $data['smtp_host']!==setting('smtp_host','') && !isset($data['smtp_pass'])) {
                $data['smtp_pass'] = '';
            }
            if (isset($data['sms_twilio_sid']) && !isset($data['sms_twilio_token'])) {
                throw new \DomainException('Enter the account token with a new Twilio SID.');
            }
            Setting::bulkUpdate($data,$group);
        } catch (\DomainException $e) {
            return $this->reply(['error'=>$e->getMessage()],422);
        } catch (\Throwable) {
            return $this->reply(['error'=>'Settings could not be saved.'],503);
        }
        audit_log('update_settings','settings',null,$group);
        return $this->reply(['message'=>'Settings saved.']);
    }

    public function test(Request $request): Response
    {
        if (!has_role('super_admin') || env('DEMO_MODE',false)) return $this->forbidden();
        $to = trim((string)$request->input('email'));
        if (!filter_var($to,FILTER_VALIDATE_EMAIL)) return $this->reply(['error'=>'Enter a valid email address.'],422);
        if (!setting('smtp_host') || !in_array(setting('smtp_encryption'),['tls','ssl'],true)) {
            return $this->reply(['error'=>'Save a secure SMTP configuration first.'],422);
        }
        if (DeskSession::limited('test-email:'.auth_id(),5)) return $this->reply(['error'=>'Please wait before sending another test.'],429);
        $ok = (new Mailer())->send($to,'Creatsify · SMTP test','<p>This test was sent from the Creatsify settings panel.</p>');
        audit_log('test_smtp','settings',null,$ok?'submitted':'unconfirmed');
        return $ok ? $this->reply(['message'=>'Test submitted. Check the recipient inbox.'])
            : $this->reply(['error'=>'Submission unconfirmed. Check SMTP settings and provider logs.'],422);
    }

    public function health(Request $request): Response
    {
        if (!has_role('super_admin')) return $this->forbidden();
        $wa = MessageChannel::ready('whatsapp');
        $meta = $wa && env('WHATSAPP_APP_SECRET') && env('WHATSAPP_VERIFY_TOKEN',setting('wa_verify_token'));
        $twilio = setting('sms_gateway','twilio')==='twilio';
        $callback = preg_match('~^https://[^?#]+/api/webhooks/twilio/sms$~D',(string)env('TWILIO_SMS_CALLBACK',''));
        $channels = [
            'email'=>['Email',setting('smtp_host') && setting('smtp_host')!=='localhost'?'SMTP configured':'Native mail selected','mail'],
            'whatsapp'=>['WhatsApp',$meta?'Callbacks configured':($wa?'Check verification keys':'Check credentials and cURL'),'whatsapp'],
            'sms'=>[$twilio?'Twilio SMS':'Regional SMS',!MessageChannel::ready('sms')?'Check credentials and cURL':($twilio && $callback?'Callbacks configured':'Outbound only'),'sms'],
            'ai'=>['Staff suggestions',ReplyDraft::enabled()?'AI rewrite available':'Local guide only',null],
        ];
        $activity = [];
        foreach (['sms'=>'sms_messages','whatsapp'=>'whatsapp_messages'] as $channel=>$table) {
            $row = db()->fetchOne("SELECT created_at,status FROM $table ORDER BY id DESC LIMIT 1");
            if ($row) $activity[$channel] = MessageChannel::label($row['status']).' · '.$row['created_at'];
        }
        return $this->reply(DeliveryQueue::overview()+compact('channels','activity')+['delivery'=>InboxChannels::health(),'ai'=>AiPolicy::read()]+['enabled'=>DeliveryQueue::enabled()]);
    }

    public function ai(Request $request): Response
    {
        if (!has_role('super_admin') || env('DEMO_MODE',false)) return $this->forbidden();
        try {
            AiPolicy::save($request->all());
            return $this->reply(['success'=>true]);
        } catch (\DomainException $e) {return $this->reply(['error'=>$e->getMessage()],422);}
    }

    public function control(Request $request,string $channel): Response
    {
        if (!has_role('super_admin') || env('DEMO_MODE',false)) return $this->forbidden();
        try {
            return $this->reply(['message'=>InboxChannels::change($channel,$request->all())]);
        } catch (\DomainException $e) {
            return $this->reply(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }

    public function resume(Request $request,string $id): Response
    {
        if (!has_role('super_admin') || env('DEMO_MODE',false)) return $this->forbidden();
        if (!DeliveryQueue::enabled() || !ctype_digit($id) || !DeliveryQueue::resume((int)$id)) {
            return $this->reply(['error'=>'This alert is not eligible to resume.'],409);
        }
        audit_log('resume_delivery','delivery_job',(int)$id,'Staff alert requeued');
        return $this->reply(['message'=>'Alert queued for the next worker run.']);
    }
}
