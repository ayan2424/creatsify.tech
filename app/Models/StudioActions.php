<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};
use DateTimeImmutable;

/** Computed on read. One row per unresolved source, no notification side effects. */
final class StudioActions
{
    public static function replyDue(DateTimeImmutable $start): DateTimeImmutable
    {
        if ($start->format('H')>=17) $start=$start->modify('tomorrow');
        if ($start->format('N')>5) $start=$start->modify('next Monday');
        if ($start->format('H')<9) $start=$start->setTime(9,0);
        $end=$start->setTime(17,0);
        $due=$start->modify('+15 minutes');
        if ($due<=$end) return $due;
        return $end->modify('next weekday')->setTime(9,0)
            ->modify('+'.($due->getTimestamp()-$end->getTimestamp()).' seconds');
    }

    public static function queue(DeskPage $page, DateTimeImmutable $now): array
    {
        $uid=(int)auth_id();
        $today=$now->format('Y-m-d');
        $parts=[];
        if (DeskAccess::can('billing.view') && DeskAccess::can('clients.view')) {
            Billing::ensure();
            $where=DeskRows::where('clients');
            if (DeskAccess::scope('billing')==='assigned') $where.=" AND assigned_to=$uid";
            $parts[]="SELECT 'Invoice' kind,i.id,i.title,u.name owner,i.due_date stamp,
                CONCAT('/admin/crm/clients/',c.id) path
                FROM billing_invoices i JOIN (SELECT id,assigned_to FROM crm_clients WHERE $where) c ON c.id=i.client_id
                LEFT JOIN users u ON u.id=c.assigned_to WHERE i.cancelled=0 AND i.due_date<'$today'
                AND i.total_minor>i.paid_minor+i.credit_minor";
        }
        if (DeskAccess::can('agency-projects.view')) {
            AgencyProject::ensureSchema();
            $scope=DeskRows::where('agency-projects');
            $projects="(SELECT id,status FROM agency_projects WHERE $scope)";
            $current="t.is_active=1 AND (m.assigned_at IS NULL OR m.assigned_at<='$today')
                AND (m.unassigned_at IS NULL OR m.unassigned_at>'$today')";
            $parts[]="SELECT 'Milestone',d.id,d.title,
                (SELECT t.name FROM agency_project_members m JOIN team_members t ON t.id=m.team_member_id
                    WHERE m.agency_project_id=p.id AND $current ORDER BY m.allocation_percent DESC,t.id LIMIT 1),
                d.due_date,CONCAT('/admin/agency-projects/',p.id)
                FROM agency_project_milestones d JOIN $projects p ON p.id=d.agency_project_id
                WHERE p.status IN ('active','planning') AND d.status<>'complete'
                AND d.completed_at IS NULL AND d.due_date<'$today'";
            $parts[]="SELECT 'Capacity',t.id,CONCAT(SUM(m.allocation_percent),'% allocated'),t.name,
                '$today','/admin/agency-projects'
                FROM agency_project_members m JOIN team_members t ON t.id=m.team_member_id
                JOIN $projects p ON p.id=m.agency_project_id
                WHERE p.status='active' AND $current GROUP BY t.id,t.name HAVING SUM(m.allocation_percent)>100";
        }
        if (DeskAccess::can('chat.view')) {
            ChatSession::ensure();
            InboxWork::ensure();
            $where=DeskAccess::scope('chat')==='assigned'?" AND s.owner_id=$uid":'';
            $parts[]="SELECT 'Chat',s.id,CONCAT('Visitor #',s.id),u.name,MIN(v.created_at),
                CONCAT('/admin/chat?session_id=',s.id)
                FROM chat_sessions s JOIN chat_messages v ON v.session_id=s.id AND v.sender_type='visitor'
                LEFT JOIN users u ON u.id=s.owner_id
                WHERE s.status='handoff' $where
                AND NOT EXISTS(SELECT 1 FROM inbox_work w WHERE w.channel='chat' AND w.thread=CAST(s.id AS CHAR) AND w.archived IS NOT NULL)
                AND NOT EXISTS(SELECT 1 FROM chat_messages a WHERE a.session_id=s.id AND a.sender_type='admin' AND a.id>v.id)
                GROUP BY s.id,u.name";
        }
        if (!$parts) throw new \DomainException('Workspace access required.',403);
        // Name the derived columns independently of which modules are permitted.
        $from="FROM (SELECT '' kind,0 id,'' title,'' owner,NULL stamp,'' path WHERE 0 UNION ALL "
            .implode(' UNION ALL ',$parts).') pending';
        $limit=$page->limit($from,[]);
        $rows=db()->fetchAll("SELECT * $from ORDER BY stamp,kind,id $limit");
        foreach ($rows as &$row) {
            $chat=$row['kind']==='Chat';
            $due=new DateTimeImmutable($row['stamp'],$now->getTimezone());
            if ($chat) $due=self::replyDue($due);
            $row['due']=$due->format($chat?'M j, Y H:i':'M j, Y');
            $row['urgent']=$chat ? $now>=$due : ($row['kind']==='Capacity' || !$row['owner'] || $due->modify('+1 weekday')->format('Y-m-d')<$today);
            unset($row['stamp']);
        }
        return ['items'=>$rows,'page'=>$page,'zone'=>$now->getTimezone()->getName()];
    }
}
