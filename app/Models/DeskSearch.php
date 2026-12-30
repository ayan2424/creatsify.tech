<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\DeskRows;

final class DeskSearch
{
    private const SOURCES = [
        'clients'=>['Client','crm_clients','crm/clients',"COALESCE(NULLIF(company,''),name)",['company','name','email']],
        'agency-projects'=>['Delivery','agency_projects','agency-projects','title',['title','project_code']],
        'tickets'=>['Ticket','crm_tickets','crm/tickets','subject',['subject','ticket_number']],
        'notes'=>['Note','crm_notes','crm/notes','title',['title']],
        'inquiries'=>['Inquiry','inquiries','inquiries','name',['name','company','email','project_type']],
    ];

    /** Keep IDs in the signed-in session only. Every read re-applies current access and row scope. */
    public static function remember(string $section, int $id): void
    {
        if (!isset(self::SOURCES[$section]) || $id<1) return;
        $key='desk_recent_'.auth_id();
        $recent=session()->get($key,[]);
        session()->set($key,array_slice(["$section/$id"=>[$section,$id]]+$recent,0,6,true));
    }

    public static function find(string $term): array
    {
        $term=mb_substr(trim($term),0,90);
        if ($term!=='' && mb_strlen($term)<2) return [];
        $recent=$term==='' ? session()->get('desk_recent_'.auth_id(),[]) : [];
        $results=[];
        foreach (self::SOURCES as $section=>[$group,$table,$path,$label,$columns]) {
            if (!DeskRows::allowed($section)) continue;
            $params=[];
            $where=DeskRows::where($section);
            if ($term==='') {
                $matches=array_filter($recent,static fn($pair)=>$pair[0]===$section);
                if (!$matches) continue;
                $params=array_column($matches,1);
                $where.=' AND id IN ('.implode(',',array_fill(0,count($params),'?')).')';
            } else {
                $where.=' AND '.DeskPage::matchColumns($columns,$term,$params);
            }
            if ($section==='agency-projects') AgencyProject::ensureSchema();
            if ($section==='inquiries') {
                Inquiry::ensureColumnsExist();
                $where.=' AND archived_at IS NULL';
            }
            $limit=$term==='' ? 6 : 5;
            foreach (db()->fetchAll("SELECT id,$label AS label FROM $table WHERE $where ORDER BY id DESC LIMIT $limit",$params) as $row) {
                $id=(int)$row['id'];
                $results["$section/$id"]=['group'=>$group,'label'=>$row['label'],'href'=>"/admin/$path/$id"];
            }
        }
        if ($term==='') $results=array_filter(array_replace(array_fill_keys(array_keys($recent),null),$results));
        return array_values($results);
    }

    /** Daily creations, independent of the current backlog shown in each card. */
    public static function weeklyActivity(): array
    {
        $days = [];
        $today = new \DateTimeImmutable('today');
        for ($offset=6;$offset>=0;$offset--) {
            $days[$today->modify("-$offset days")->format('Y-m-d')] = 0;
        }
        $series = [];
        foreach (['inbox'=>'inquiries','ticket'=>'crm_tickets','tasks'=>'agency_project_tasks','clients'=>'crm_clients',
            'project'=>'agency_projects','discuss'=>'chat_sessions'] as $key=>$table) {
            $filter = $key==='inbox' ? ' AND archived_at IS NULL' : '';
            try {
                $rows = db()->fetchAll("SELECT DATE(created_at) day,COUNT(*) hits FROM $table
                    WHERE created_at>=? AND created_at<? $filter GROUP BY DATE(created_at)",
                    [array_key_first($days),$today->modify('+1 day')->format('Y-m-d')]);
                $series[$key] = array_values(array_replace($days,array_column($rows,'hits','day')));
            } catch (\PDOException) {
                error_log("Weekly totals unavailable for $key");
            }
        }
        return $series;
    }

    /** Sum concurrent allocations per person before checking the capacity limit. */
    public static function capacity(): array
    {
        $row = db()->fetchOne("SELECT COUNT(*) members, COALESCE(SUM(load_percent>100),0) overloaded
            FROM (SELECT m.team_member_id,SUM(m.allocation_percent) load_percent
            FROM agency_project_members m JOIN agency_projects p ON p.id=m.agency_project_id
            WHERE p.status='active' AND (m.assigned_at IS NULL OR m.assigned_at<=CURDATE())
              AND (m.unassigned_at IS NULL OR m.unassigned_at>CURDATE())
            GROUP BY m.team_member_id) workload");
        $row['blocked'] = db()->fetchValue("SELECT COUNT(*) FROM agency_project_tasks WHERE status='blocked'");
        return array_map('intval',$row);
    }

    public static function priorities(string $when, DeskPage $page): array
    {
        $sql = "FROM (
            SELECT 'Follow-up' AS kind, n.id, n.title, n.follow_up_date AS due,
              COALESCE(NULLIF(c.company,''),c.name,'CRM notes') AS context,
              IF(c.id IS NULL, '/admin/crm/notes', CONCAT('/admin/crm/clients/',c.id)) AS path
            FROM crm_notes n LEFT JOIN crm_clients c ON c.id=n.client_id
            WHERE n.type='follow_up' AND n.is_follow_up_done=0 AND n.follow_up_date<=?
            UNION ALL
            SELECT 'Task', t.id, t.title, t.due_date, p.title, CONCAT('/admin/agency-projects/',p.id)
            FROM agency_project_tasks t JOIN agency_projects p ON p.id=t.agency_project_id
            WHERE t.status<>'done' AND t.due_date<=?
        ) due_items";
        $today = date('Y-m-d');
        $params = [$today,$today];
        $overdue = (int)db()->fetchValue("SELECT COUNT(*) $sql WHERE due < ?",[...$params,$today]);
        $todayCount = (int)db()->fetchValue("SELECT COUNT(*) $sql WHERE due = ?",[...$params,$today]);
        if (in_array($when,['late','today'],true)) {
            $sql .= $when === 'late' ? ' WHERE due < ?' : ' WHERE due = ?';
            $params[] = $today;
        }
        $limit = $page->limit($sql,$params);
        $items = db()->fetchAll("SELECT * $sql ORDER BY due,kind,id $limit",$params);
        return compact('items','overdue','todayCount','when','page');
    }
}
