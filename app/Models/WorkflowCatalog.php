<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\DeskAccess;
use DomainException;

/** The UI receives labels only. SQL fragments are fixed by the server. */
final class WorkflowCatalog
{
    // Title, permission module, source, eligibility, optional conditions, destination.
    private const EVENTS=[
        'assignment'=>['Unassigned inquiry','inquiries','inquiries',"owner_id IS NULL AND archived_at IS NULL AND status IN ('new','in_discussion')",
            ['New only'=>"status='new'"],'inquiries'],
        'followup'=>['Lead follow-up','inquiries','inquiries',"archived_at IS NULL AND status IN ('new','in_discussion')",
            ['In discussion'=>"status='in_discussion'",'Assigned'=>'owner_id IS NOT NULL'],'inquiries'],
        'unanswered'=>['Unanswered chat','chat','chat_sessions',"status='handoff' AND waiting_since IS NOT NULL AND owner_id IS NULL",
            ['Waiting 15 minutes'=>'waiting_since<=NOW()-INTERVAL 15 MINUTE'],'chat'],
        'expiry'=>['Proposal expiring','proposals','proposal_reviews',"state='pending' AND expires BETWEEN UNIX_TIMESTAMP() AND UNIX_TIMESTAMP()+604800",
            ['Within 24 hours'=>'expires<=UNIX_TIMESTAMP()+86400'],'clients'],
        'invoice'=>['Invoice balance due','billing','billing_invoices','cancelled=0 AND paid_minor+credit_minor<total_minor AND due_date<=CURDATE()+INTERVAL 7 DAY',
            ['Overdue'=>'due_date<CURDATE()'],'clients'],
        'deadline'=>['Task deadline','agency-projects','agency_project_tasks',"status<>'done' AND due_date<=CURDATE()+INTERVAL 7 DAY",
            ['Overdue'=>'due_date<CURDATE()','Blocked'=>"status='blocked'"],'agency-projects'],
        'milestone'=>['Milestone due','agency-projects','agency_project_milestones',"status<>'complete' AND due_date<=CURDATE()+INTERVAL 7 DAY",
            ['Overdue'=>'due_date<CURDATE()','In review'=>"status='review'"],'agency-projects'],
        'onboarding'=>['Client onboarding','clients','crm_clients',"stage IN ('contract_signed','active_client')",
            ['Contract signed'=>"stage='contract_signed'"],'clients'],
        'review'=>['Review moderation','reviews','client_reviews',"status='pending'",['Low rating'=>'rating<=3'],'reviews'],
        'delivery'=>['Request project feedback','agency-projects','agency_projects',"status='delivered'",
            ['Delivered this week'=>'delivered_at>=NOW()-INTERVAL 7 DAY'],'agency-projects'],
        'renewal'=>['Contract renewal','contracts','contract_versions',"renewal BETWEEN CURDATE() AND CURDATE()+INTERVAL 30 DAY
            AND EXISTS(SELECT 1 FROM contract_reviews r WHERE r.version_id=x.id AND r.state='accepted')
            AND NOT EXISTS(SELECT 1 FROM contract_versions n JOIN contract_reviews a ON a.version_id=n.id
            WHERE n.series=x.series AND n.revision>x.revision AND a.state='accepted')",
            ['Within 7 days'=>'renewal<=CURDATE()+INTERVAL 7 DAY'],'clients'],
        'escalation'=>['Ticket escalation','tickets','crm_tickets',"status IN ('open','in_progress') AND priority IN ('high','urgent')",
            ['Urgent only'=>"priority='urgent'",'Unassigned'=>'assigned_to IS NULL'],'crm/tickets'],
        'failure'=>['Payment failed','billing','payment_orders',"state='failed'",
            ['Live payments'=>"mode='live'"],'clients'],
        'welcome'=>['Confirmed signup','newsletter','studio_subscribers',"state='active' AND confirmed IS NOT NULL AND nonce IS NOT NULL",
            ['Studio updates'=>"segment='Studio updates'",'Product news'=>"segment='Product news'"],'newsletter'],
    ];

    public static function options(?array $access=null): array
    {
        $access??=DeskAccess::current();
        $result=[];
        foreach(self::EVENTS as $event=>[$title,$module,,,$filters]) {
            if (($access['scopes'][$module]??'')!=='all'||!in_array("$module.view",$access['permissions'],true)) continue;
            $actions=['notify'];
            if ($event==='assignment' && in_array('inquiries.assign',$access['permissions'],true)) $actions[]='assign';
            if ($event==='welcome' && in_array('newsletter.send',$access['permissions'],true)) $actions[]='welcome';
            $result[$event]=['title'=>$title,'actions'=>$actions,'filters'=>['All eligible',...array_keys($filters)]];
        }
        return $result;
    }

    public static function permitted(array $flow,?array $grants=null): bool
    {
        $item=self::options($grants)[$flow['event']]??null;
        return $item && in_array($flow['action'],$item['actions'],true) && in_array($flow['filter_name'],$item['filters'],true);
    }

    public static function approved(array $flow): bool
    {
        $actor=db()->fetchOne("SELECT u.role,r.permissions FROM users u LEFT JOIN roles r ON r.slug=u.role WHERE u.id=? AND u.status='active'",[$flow['approved_by']]);
        if (!$actor) return false;
        $access=DeskAccess::grants($actor['role'],$actor['permissions']);
        return in_array('automations.publish',$access['permissions'],true) && self::permitted($flow,$access);
    }

    public static function prepare(string $event): void
    {
        match($event){
            'assignment','followup'=>Inquiry::ensureColumnsExist(),
            'unanswered'=>ChatSession::ensure(),
            'expiry'=>Proposal::ensure(),
            'renewal'=>Contract::ensure(),
            'invoice'=>Billing::ensure(),
            'failure'=>\App\Payments\Orders::ensure(),
            'deadline','milestone','delivery'=>AgencyProject::ensureSchema(),
            'review'=>ClientReview::ensureTableExists(),
            default=>null,
        };
    }

    public static function source(array $flow): array
    {
        [,, $table,$criteria,$filters]=self::EVENTS[$flow['event']];
        $condition=$flow['filter_name']==='All eligible'?'1=1':($filters[$flow['filter_name']]??throw new DomainException('Unknown condition.'));
        return [$table,"($criteria) AND ($condition)"];
    }

    public static function notify(array $flow,int $id): void
    {
        [$title,,,,,$destination]=self::EVENTS[$flow['event']];
        db()->insert('notifications',['type'=>'automation','title'=>"$title #$id",'message'=>$flow['body'],'link'=>'/admin/'.$destination]);
    }
}
