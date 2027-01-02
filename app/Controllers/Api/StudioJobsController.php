<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\DeskAccess;
use App\Models\BackupVault;
use App\Models\StudioJobs;
use App\Models\Newsletter;
use App\Models\Workflows;
use Core\Request;
use Core\Response;

final class StudioJobsController
{
    private const SEGMENTS = ['Studio updates','Product news'];

    private function json(array $data,int $status=200): Response
    {
        return Response::json($data,$status,['Cache-Control'=>'private, no-store']);
    }

    private function allowed(string $section,string $action='view'): bool
    {
        if (in_array($section,['jobs','backups'],true)) return has_role('super_admin');
        return in_array($section,['newsletter','automations'],true) && DeskAccess::can("$section.$action");
    }

    public function subscribe(Request $req): Response
    {
        if ($req->input('_hp_check')) return $this->json(['success'=>true]);
        $action = (string)$req->input('action','');
        StudioJobs::ensure();
        if (in_array($action,['confirm','unsubscribe'],true)) {
            $key = (string)env('NEWSLETTER_KEY');
            if (strlen($key)<32) return $this->json(['error'=>'Please try again later.'],503);
            $ok = StudioJobs::redeem((string)$req->input('token'),$action,$key);
            return $ok ? $this->json(['success'=>true]) : $this->json(['error'=>'This link is invalid, expired or already used.'],422);
        }
        if (!StudioJobs::ready()) return $this->json(['error'=>'Signups are temporarily paused.'],503);
        $email = strtolower(trim((string)$req->input('email')));
        $segment = (string)$req->input('segment','Studio updates');
        if ($action!=='subscribe' || $req->input('consent')!==true || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)
            || !in_array($segment,self::SEGMENTS,true)) return $this->json(['error'=>'Check your email address and consent.'],422);
        if (!StudioJobs::rate('ip:'.($_SERVER['REMOTE_ADDR'] ?? ''),30)) return $this->json(['error'=>'Please try again later.'],429);
        if (StudioJobs::rate('email:'.$email,2)) StudioJobs::request($email,$segment,$req->input('checklist')===true);
        return $this->json(['success'=>true]);
    }

    public function index(Request $req,string $section): Response
    {
        if (!$this->allowed($section)) return $this->json(['error'=>'Access denied.'],403);
        StudioJobs::ensure();
        $worker = db()->fetchOne('SELECT heartbeat,cadence,keep_count FROM studio_worker WHERE id=1');
        $data = match ($section) {
            'newsletter'=>[
                'ready'=>StudioJobs::ready(),
                'segments'=>self::SEGMENTS,
                'counts'=>db()->fetchAll("SELECT state,COUNT(*) total FROM studio_subscribers GROUP BY state"),
                'campaign'=>Newsletter::report((int)$req->get('campaign')),
                'profile'=>$req->get('subscriber')?Newsletter::profile((int)$req->get('subscriber')):null,
            ],
            'automations'=>[
                'flows'=>Workflows::overview(),
                'events'=>array_map(static fn($row)=>$row[0],StudioJobs::EVENTS),
                'rules'=>array_values(array_filter(db()->fetchAll("SELECT r.*,(SELECT COUNT(*) FROM studio_jobs j WHERE kind='reminder' AND source_id=r.id) runs FROM studio_rules r ORDER BY id DESC LIMIT 50"),fn($row)=>self::legacyVisible($row['event']))),
            ],
            'backups'=>['ready'=>BackupVault::ready(),'files'=>BackupVault::files()],
            'jobs'=>[
                'counts'=>db()->fetchAll('SELECT state,COUNT(*) total FROM studio_jobs GROUP BY state'),

            ],
        };
        return $this->json($data+['worker'=>$worker]);
    }

    private static function legacyVisible(string $event): bool
    {
        $module=match($event){
            'inquiry'=>'inquiries','ticket'=>'tickets','chat'=>'chat','task','project'=>'agency-projects',default=>null,
        };
        return $module && DeskAccess::can("$module.view") && DeskAccess::scope($module)==='all';
    }

    public function update(Request $req,string $section): Response
    {
        $action = (string)$req->input('action');
        $caps = [
            'newsletter'=>['draft'=>'create','approve'=>'send','cancel'=>'send','suppress'=>'edit','test'=>'send','tags'=>'edit','resolve'=>'send'],
            'automations'=>['createFlow'=>'create','simulate'=>'view','enable'=>'publish','disable'=>'publish','archive'=>'delete','retryFlow'=>'publish','toggle'=>'publish','preview'=>'view','delete'=>'delete'],
            'backups'=>['schedule'=>'edit','backup'=>'create'],
            'jobs'=>['retry'=>'edit'],
        ];
        $permission = $caps[$section][$action] ?? null;
        if (!$permission || !$this->allowed($section,$permission) || env('DEMO_MODE',false)) return $this->json(['error'=>'Action unavailable.'],403);
        StudioJobs::ensure();
        $id = (int)$req->input('id');
        try {
            $message = $this->change($req,$section,$action,$id);
        } catch (\DomainException $e) {
            return $this->json(['error'=>$e->getMessage()],422);
        }
        audit_log('studio_'.$action,$section,$id?:null);
        return $this->json(['message'=>$message]);
    }

    private function change(Request $req,string $section,string $action,int $id): string
    {
        if ($section==='automations' && in_array($action,['toggle','preview','delete'],true)
            && !self::legacyVisible((string)db()->fetchValue('SELECT event FROM studio_rules WHERE id=?',[$id]))) {
            throw new \DomainException('Reminder unavailable.');
        }
        switch ($action) {
            case 'draft':
                $subject = trim((string)$req->input('subject'));
                $body = trim((string)$req->input('body'));
                $segment = (string)$req->input('segment');
                $scheduled = trim((string)$req->input('scheduled'));
                if (!$subject || !$body || preg_match('/[<>\x00-\x1F]/',$subject) || mb_strlen($subject)>160 || mb_strlen($body)>12000
                    || !in_array($segment,['',...self::SEGMENTS],true)) throw new \DomainException('Check the subject, message and audience.');
                if ($scheduled!=='' && (strtotime($scheduled)===false || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z$/D',$scheduled)))
                    throw new \DomainException('Choose a valid send time.');
                Newsletter::draft(['subject'=>$subject,'body'=>$body,'segment'=>$segment,
                    'scheduled'=>$scheduled?gmdate('Y-m-d H:i:s',strtotime($scheduled)):null],(string)$req->input('alternate'),(string)$req->input('tag'));
                return 'Draft saved for review.';
            case 'tags':
                Newsletter::setTags($id,(string)$req->input('tags'));
                return 'Subscriber tags updated.';
            case 'resolve':
                return Newsletter::reconcile($id,(string)$req->input('decision'));
            case 'approve':
                if (!StudioJobs::ready()) throw new \DomainException('Enable newsletter delivery before approval.');
                return StudioJobs::approve($id).' recipients scheduled.';
            case 'cancel':
                db()->query("UPDATE studio_campaigns SET state='cancelled' WHERE id=? AND state='approved'",[$id]);
                db()->query("UPDATE studio_jobs SET state='skipped' WHERE kind='campaign' AND source_id=? AND state='queued'",[$id]);
                return 'Remaining deliveries cancelled.';
            case 'test':
                if (!StudioJobs::ready() || !StudioJobs::rate('test:'.auth_id(),10)) throw new \DomainException('Check delivery settings or try again later.');
                $c = db()->fetchOne('SELECT subject,body FROM studio_campaigns WHERE id=?',[$id]);
                if (!$c) throw new \DomainException('Draft not found.');
                if ($req->input('variant')==='B') {
                    $c['subject']=db()->fetchValue("SELECT alternate FROM studio_variants WHERE campaign=?",[$id]);
                    if (!$c['subject']) throw new \DomainException('Variant unavailable.');
                }
                $accepted = (new \App\Helpers\Mailer())->send(auth()['email'],'[Preview] '.$c['subject'],nl2br(htmlspecialchars($c['body'])));
                return $accepted?'Preview submitted to your account email.':'SMTP acceptance unconfirmed.';
            case 'suppress':
                Newsletter::suppress($id,'suppressed');
                return 'Address suppressed.';
            case 'createFlow':
            case 'simulate':
            case 'enable':
            case 'disable':
            case 'archive':
            case 'retryFlow':
                return Workflows::change($action,$id,$req->all());
            case 'toggle':
                db()->query('UPDATE studio_rules SET enabled=1-enabled WHERE id=?',[$id]);
                return 'Rule updated.';
            case 'preview':
                $rule = db()->fetchOne('SELECT * FROM studio_rules WHERE id=?',[$id]);
                if (!$rule) throw new \DomainException('Rule not found.');
                return StudioJobs::notify($rule,true).' matching records since rule creation. No reminders sent.';
            case 'delete':
                db()->query('DELETE FROM studio_rules WHERE id=?',[$id]);
                return 'Rule removed.';
            case 'schedule':
                $cadence = (string)$req->input('cadence');
                $keep = (int)$req->input('keep');
                if (!in_array($cadence,['off','daily','weekly','monthly'],true) || $keep<2 || $keep>90)
                    throw new \DomainException('Keep between 2 and 90 snapshots.');
                db()->query('UPDATE studio_worker SET cadence=?,keep_count=? WHERE id=1',[$cadence,$keep]);
                return 'Schedule updated.';
            case 'backup':
                if (!BackupVault::ready()) throw new \DomainException('Configure the backup directory and encryption key first.');
                StudioJobs::queue('backup','manual:'.gmdate('Y-m-d-H-i'));
                return 'Backup queued for the worker.';
            case 'retry':
                if (!db()->query("UPDATE studio_jobs SET state='queued',due=UTC_TIMESTAMP() WHERE id=? AND state='failed' AND kind='backup'",[$id])->rowCount()) {
                    throw new \DomainException('Only failed snapshots can be retried.');
                }
                return 'Retry queued.';
        }
        throw new \DomainException('Unknown action.');
    }

    public function download(Request $req,string $name): Response
    {
        if (!$this->allowed('backups') || env('DEMO_MODE',false)) return $this->json(['error'=>'Access denied.'],403);
        try {
            $path = BackupVault::path($name);
        } catch (\Throwable) {
            return $this->json(['error'=>'Archive unavailable.'],404);
        }
        audit_log('backup_download','backups',null,$name);
        return new class($path) extends Response {
            public function __construct(private string $file) {
                parent::__construct('',200,['Content-Type'=>'application/octet-stream','Cache-Control'=>'private, no-store',
                    'Content-Disposition'=>'attachment; filename="'.basename($file).'"']);
            }
            public function send(): void {
                parent::send();
                session_write_close();
                readfile($this->file);
            }
        };
    }
}
