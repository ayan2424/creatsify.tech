<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\DeskPage;
use App\Models\Inquiry;

/** A single allowlist for tabular responses, filters, sorting and file exports. */
final class DeskRows
{
    private const LISTS = [
        'pipeline'=>['inquiries','name stage owner estimated_value currency follow_up probability score brief_score brief_summary source project_type company email revision owner_id loss_reason last_change status created_at','stage'],
        'inquiries'=>['inquiries','name company status project_type owner_id created_at email phone budget timeline inquiry_kind archived_at revision','status'],
        'clients'=>['crm_clients','name company stage email assigned_to created_at phone whatsapp city country source deal_value currency','stage'],
        'tickets'=>['crm_tickets','ticket_number subject client_name status priority due_date assigned_to category client_email created_at','status'],
        'notes'=>['crm_notes','title type author_name follow_up_date is_follow_up_done is_pinned client_id created_at','type'],
        'agency-projects'=>['agency_projects','title project_code status priority target_date project_type start_date delivered_at client_id deal_value currency','status'],
        'team'=>['team_members','name role_title email is_active sort_order skills slug phone created_at','is_active'],
        'projects'=>['projects','title category status featured client created_at slug price gumroad_url sort_order','status'],
        'services'=>['services','title slug is_active sort_order created_at short_description','is_active'],
        'packages'=>['service_packages','title category_track price is_active is_popular delivery_time billing_unit slug sort_order','is_active'],
        'posts'=>['posts','title category is_published published_at views_count author_id slug created_at','is_published'],
        'reviews'=>['client_reviews','client_name review_title rating status is_featured created_at company_name service_category client_email','status'],
        'media'=>['media','original_name mime_type file_size created_at path filename','mime_type'],
        'audit-logs'=>['audit_logs','action entity_type entity_id user_id created_at details','entity_type'],
        'users'=>['users','name role email status created_at phone','status'],
        'jobs'=>['studio_jobs','kind state due updated','state'],
        'campaigns'=>['studio_campaigns','subject segment state scheduled created_at body','state'],
        'newsletter'=>['studio_subscribers','email segment state requested confirmed unsubscribed','state'],
    ];

    private static function module(string $section): string
    {
        return match ($section) {
            'campaigns'=>'newsletter','pipeline'=>'inquiries',default=>$section,
        };
    }

    public static function allowed(string $section, string $action='view'): bool
    {
        return isset(self::LISTS[$section]) && DeskAccess::can((self::module($section)).'.'.$action);
    }

    public static function where(string $section): string
    {
        $uid = (int)auth_id();
        if (!$uid || !self::allowed($section)) return '1=0';
        $scope = DeskAccess::scope(self::module($section));
        if ($scope==='all') return '1=1';
        if ($scope!=='assigned') return '1=0';
        return match($section) {
            'pipeline','inquiries'=>"owner_id=$uid",
            'clients','tickets'=>"assigned_to=$uid",
            'notes'=>"client_id IN (SELECT id FROM crm_clients WHERE assigned_to=$uid)",
            'agency-projects'=>"id IN (SELECT m.agency_project_id FROM agency_project_members m
                JOIN team_members t ON t.id=m.team_member_id WHERE t.user_id=$uid AND t.is_active=1 AND m.unassigned_at IS NULL)",
            default=>'1=0',
        };
    }

    public readonly array $columns;
    public readonly string $facet;
    private string $from;
    private string $order;
    private array $params = [];

    private static function source(string $section): string
    {
        if ($section==='pipeline') return \App\Models\LeadPipeline::source();
        if ($section !== 'reviews') return '`'.self::LISTS[$section][0].'`';
        \App\Models\ClientReview::ensureTableExists();
        return "(SELECT id, client_name, review_title, rating, is_featured, created_at, company_name,
            service_category, client_email, CASE WHEN status='approved' AND (COALESCE(evidence_ref,'')='' OR is_verified=0)
            THEN 'pending' ELSE status END AS status FROM client_reviews) review_queue";
    }

    public function __construct(string $section, array $filters)
    {
        if (!self::allowed($section)) throw new \DomainException('List unavailable.');
        if ($section==='inquiries') Inquiry::ensureColumnsExist();
        if (in_array($section,['newsletter','campaigns','jobs'],true)) \App\Models\StudioJobs::ensure();
        [, $fields,$this->facet] = self::LISTS[$section];
        $this->columns = [...explode(' ',$fields),'id'];
        $where = [self::where($section)];
        $search = mb_substr(trim((string)($filters['q'] ?? '')),0,120);
        if ($search!=='') $where[] = DeskPage::matchColumns($this->columns,$search,$this->params);
        if ($section==='inquiries') {
            $where[] = !empty($filters['archive']) ? 'archived_at IS NOT NULL' : 'archived_at IS NULL';
        }
        if (($filters['facet'] ?? '')!=='') {
            $where[] = "$this->facet=:facet";
            $this->params['facet'] = (string)$filters['facet'];
        }
        if (isset($filters['ids'])) {
            $ids = array_map('intval',array_slice((array)$filters['ids'],0,100));
            $where[] = $ids ? 'id IN ('.implode(',',$ids).')' : '1=0';
        }
        $this->from = " FROM ".self::source($section)." WHERE ".implode(' AND ',$where);
        $column = in_array($filters['sort'] ?? '',$this->columns,true) ? $filters['sort'] : 'id';
        $dir = ($filters['dir'] ?? '')==='asc'?'ASC':'DESC';
        $this->order = " ORDER BY `$column` $dir".($column==='id'?'':', id DESC');
    }

    public function count(): int
    {
        return (int)db()->fetchValue('SELECT COUNT(*)'.$this->from,$this->params);
    }

    public function options(string $section): array
    {
        $table = self::source($section);
        $scope = self::where($section);
        return db()->query("SELECT DISTINCT `$this->facet` FROM $table WHERE $scope AND `$this->facet` IS NOT NULL ORDER BY 1 LIMIT 100")
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function rows(int $limit,int $offset=0): array
    {
        $columns = '`'.implode('`,`',$this->columns).'`';
        return db()->fetchAll('SELECT '.$columns.$this->from.$this->order." LIMIT $limit OFFSET $offset",$this->params);
    }

    public function stream(): \Generator
    {
        $offset = 0;
        do {
            $rows = $this->rows(500,$offset);
            yield from $rows;
            $offset += 500;
        } while (count($rows)===500);
    }
}
