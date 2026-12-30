<?php
declare(strict_types=1);
namespace App\Portal;

use App\Models\{AgencyProject,Billing,Contract,Proposal};

final class Overview
{
    public static function read(int $client): array
    {
        AgencyProject::ensureSchema();
        Billing::ensure();
        Proposal::ensure();
        Contract::ensure();
        $projects=db()->fetchAll("SELECT id,title,status,target_date,
            (SELECT COUNT(*) FROM agency_project_milestones m WHERE m.agency_project_id=p.id) total,
            (SELECT COUNT(*) FROM agency_project_milestones m WHERE m.agency_project_id=p.id AND m.status='complete') finished
            FROM agency_projects p WHERE p.client_id=? AND p.status<>'archived' ORDER BY p.status='delivered',p.id DESC",[$client]);
        $milestones=db()->fetchAll("SELECT p.title AS project,m.title,m.due_date,m.status FROM agency_project_milestones m
            JOIN agency_projects p ON m.agency_project_id=p.id WHERE p.client_id=? AND p.status NOT IN ('archived','delivered')
            AND m.status<>'complete' ORDER BY m.due_date IS NULL,m.due_date,m.id LIMIT 5",[$client]);
        $balances=db()->fetchAll("SELECT currency,SUM(total_minor-paid_minor-credit_minor) AS balance,MIN(due_date) AS due
            FROM billing_invoices WHERE client_id=? AND cancelled=0 AND total_minor>paid_minor+credit_minor GROUP BY currency",[$client]);
        $tickets=db()->fetchAll('SELECT subject,status FROM crm_tickets WHERE client_id=? ORDER BY updated_at DESC LIMIT 4',[$client]);
        $messages=db()->fetchAll("SELECT t.subject,r.message FROM crm_ticket_replies r JOIN crm_tickets t ON t.id=r.ticket_id
            WHERE t.client_id=? AND r.is_internal_note=0 ORDER BY r.id DESC LIMIT 3",[$client]);
        $reviews=[];
        foreach (['proposal','contract'] as $type) {
            $rows=db()->fetchAll("SELECT v.title,v.revision,r.expires,'$type' AS kind FROM {$type}_versions v
                JOIN {$type}_reviews r ON r.version_id=v.id WHERE v.client_id=? AND r.state='pending' AND r.expires>? ORDER BY r.expires LIMIT 5",[$client,time()]);
            array_push($reviews,...$rows);
        }
        $files=Projects::recent($client);
        Support::ensure();
        $meetings=Support::meetings($client);
        return compact('projects','milestones','balances','tickets','messages','reviews','files','meetings');
    }
}
