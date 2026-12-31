<?php
declare(strict_types=1);
namespace App\Helpers;

use DomainException;

/** Read-only templates. Each lookup re-applies the desk permission and row filter. */
final class StaffDrafts
{
    private const TASKS=[
        'reply'=>['Ticket reply','tickets'],
        'summary'=>['Ticket summary','tickets'],
        'triage'=>['Lead triage','inquiries'],
        'proposal'=>['Proposal outline','inquiries'],
        'requirements'=>['Requirements','inquiries'],
        'tasks'=>['Task breakdown','agency-projects'],
        'meeting'=>['Meeting notes','notes'],
        'analytics'=>['Traffic summary','analytics'],
        'seo'=>['Search preview','posts'],
        'blog'=>['Blog outline','posts'],
        'next'=>['Next action','clients'],
    ];

    private const SOURCES=[
        'tickets'=>['crm_tickets','subject','description,status,priority'],
        'inquiries'=>['inquiries','project_type','message,budget,timeline,status'],
        'agency-projects'=>['agency_projects','title','summary,scope_notes,status,target_date'],
        'notes'=>['crm_notes','title','content,follow_up_date'],
        'posts'=>['posts','title','excerpt,category'],
        'clients'=>['crm_clients','name','stage,notes_summary'],
    ];

    public static function options(): array
    {
        $options=[];
        foreach(self::TASKS as $key=>[$label,$module]) {
            if (DeskAccess::can("$module.view")) $options[$key]=[$label,$module];
        }
        return $options;
    }

    private static function source(string $type): array
    {
        $module=self::options()[$type][1]??throw new DomainException('Draft unavailable.',403);
        if ($module==='analytics') return [];
        $where=DeskRows::where($module);
        if ($module==='inquiries') $where.=' AND archived_at IS NULL';
        return [...self::SOURCES[$module],$where];
    }

    public static function matches(string $type,string $q): array
    {
        $source=self::source($type);
        if (!$source) return [];
        [$table,$label,,$where]=$source;
        $term='%'.addcslashes(mb_substr(trim($q),0,80),'%_\\').'%';
        return db()->fetchAll("SELECT id,$label AS label FROM $table WHERE $where AND ($label LIKE ? OR id=?) ORDER BY id DESC LIMIT 25",[$term,(int)$q]);
    }

    public static function draft(string $type,int $id): string
    {
        $source=self::source($type);
        if (!$source) {
            $row=db()->fetchOne("SELECT COUNT(IF(visited_at>=NOW()-INTERVAL 7 DAY,1,NULL)) recent,
                COUNT(IF(visited_at<NOW()-INTERVAL 7 DAY,1,NULL)) prior FROM analytics_visits
                WHERE visited_at>=NOW()-INTERVAL 14 DAY AND visited_at<=NOW()");
            $delta=$row['recent']-$row['prior'];
            return "Recorded visits · last 7 days\n{$row['recent']} visits, compared with {$row['prior']} in the previous 7 days (".sprintf('%+d',$delta).").\nCheck acquisition sources and measurement consent before attributing the change.";
        }
        [$table,$label,$fields,$where]=$source;
        $row=db()->fetchOne("SELECT $label AS title,$fields FROM $table WHERE id=? AND $where",[$id]);
        if (!$row) throw new DomainException('Record unavailable.',403);
        $get=static fn(string $field)=>ReplyDraft::redact(trim((string)($row[$field]??'')))?:'To confirm';
        $title=$get('title');
        $message=$get('message');
        $budget=$get('budget');
        $timeline=$get('timeline');
        $missing=array_keys(array_filter(['scope'=>$message,'budget'=>$budget,'timing'=>$timeline],fn($v)=>$v==='To confirm'));
        $next=$missing?'Clarify '.implode(', ',$missing).' before estimating.':'Review scope and book a discovery call.';
        $scope=$get('scope_notes')==='To confirm'?$get('summary'):$get('scope_notes');
        return match($type) {
            'reply'=>"Thanks for contacting Creatsify about “$title”.\n\nCould you confirm what you expected and what happened instead? Please remove any passwords or personal details from screenshots.",
            'summary'=>"$title · {$get('status')} · {$get('priority')} priority\n\nReported issue\n{$get('description')}\n\nCheck the latest replies before confirming a resolution.",
            'triage'=>"$title · {$get('status')}\n".($missing?'Needs clarification':'Ready for review')."\nRequested budget · $budget\nPreferred timing · $timeline\n\n$message\n\n$next",
            'proposal'=>"Proposal outline · $title\n\nClient request\n$message\n\nProposed scope\nConfirm deliverables, exclusions and acceptance criteria.\n\nTiming requested · $timeline\nClient budget · $budget\n\nPricing and milestones require separate approval.",
            'requirements'=>"Requirements · $title\n$message\n\nConstraints\nBudget · $budget\nTarget · $timeline\n\nQuestions\nWho will use this? Which integrations are essential? What defines acceptance?",
            'tasks'=>"$title · {$get('status')}\nTarget · {$get('target_date')}\n\n1. Validate scope\n$scope\n2. Assign each deliverable and confirm dependencies.\n3. Implement the first deliverable and request review.\n4. Test against the approved scope and record sign-off.",
            'meeting'=>"Meeting notes · $title\n\nDiscussion\n{$get('content')}\n\nFollow-up · {$get('follow_up_date')}\nConfirm decisions and owners with participants.",
            'seo'=>mb_substr($title,0,60)."\n\nMeta description\n".mb_substr($get('excerpt'),0,155)."\n\nCheck search intent and preview truncation before publishing.",
            'blog'=>"$title\n{$get('excerpt')}\n\n1. What problem brings readers to this topic?\n2. Explain the approach with a verified example.\n3. Compare trade-offs and share a practical checklist.\n4. Close with a relevant next step.",
            'next'=>"$title · {$get('stage')}\n{$get('notes_summary')}\n\n".match($get('stage')){
                'contract_signed','active_client','retained'=>'Confirm the onboarding owner and kickoff agenda.',
                'churned'=>'Record the reason and check permission before any future follow-up.',
                default=>'Review recent correspondence and agree on one follow-up with the owner.',
            },
        };
    }
}
