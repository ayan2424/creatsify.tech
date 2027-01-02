<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class LeadPipeline
{
    public const STAGES = [
        'new'=>'New inquiry','qualified'=>'Qualified','discovery'=>'Discovery','proposal'=>'Proposal',
        'negotiation'=>'Negotiation','won'=>'Won','active'=>'Active','retained'=>'Retained','lost'=>'Lost',
        'review'=>'Needs review',
    ];

    public static function ensure(): void
    {
        Inquiry::ensureColumnsExist();
        try {
            db()->query('SELECT 1 FROM lead_details,lead_settings,lead_links LIMIT 0');
        } catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS lead_details (
                inquiry_id INT PRIMARY KEY, stage VARCHAR(20) NOT NULL, source VARCHAR(80) NOT NULL,
                score TINYINT UNSIGNED NULL, probability TINYINT UNSIGNED NULL,
                estimated_value DECIMAL(14,2) NULL,currency CHAR(3) NOT NULL, follow_up DATE NULL,
                loss_reason VARCHAR(240) NULL, updated_at DATETIME NOT NULL,
                INDEX(stage,follow_up)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS lead_settings (
                id INT PRIMARY KEY, version INT NOT NULL, labels TEXT NOT NULL, stale_days INT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            db()->query("CREATE TABLE IF NOT EXISTS lead_links (
                duplicate_id INT PRIMARY KEY, primary_id INT NOT NULL, archived_revision INT NOT NULL,
                INDEX(primary_id)
            ) ENGINE=InnoDB");
        }
    }

    public static function settings(): array
    {
        $row=db()->fetchOne('SELECT * FROM lead_settings WHERE id=1');
        return $row ? ['labels'=>json_decode($row['labels'],true),'version'=>(int)$row['version'],'days'=>(int)$row['stale_days']]
            : ['labels'=>self::STAGES,'version'=>0,'days'=>7];
    }

    public static function configure(array $input): void
    {
        if (!DeskAccess::can('settings.edit')) throw new \DomainException('Only the owner can configure stages.',403);
        $labels=$input['labels']??null;
        $days=filter_var($input['days']??null,FILTER_VALIDATE_INT);
        if (!is_array($labels) || count($labels)!==count(self::STAGES) || array_diff_key(self::STAGES,$labels) || $days<1 || $days>90) {
            throw new \DomainException('Include all stages and choose 1–90 days.');
        }
        foreach ($labels as $k=>$label) {
            if (!is_string($label) || trim($label)==='' || mb_strlen($label)>32) throw new \DomainException('Use stage names of 1–32 characters.');
            $labels[$k]=trim($label);
        }
        if (count(array_unique(array_map('mb_strtolower',$labels)))!==count($labels)) throw new \DomainException('Use distinct stage names.');
        db()->query("INSERT IGNORE INTO lead_settings VALUES (1,0,?,7)",[json_encode(self::STAGES)]);
        $changed=db()->query("UPDATE lead_settings SET labels=?, stale_days=?,version=version+1 WHERE id=1 AND version=?",
            [json_encode($labels),$days,(int)($input['version']??-1)]);
        if (!$changed->rowCount()) throw new \DomainException('Stage settings changed. Reload and retry.',409);
    }

    /** Legacy conversions are transfers to CRM. No sales outcome is inferred. */
    public static function source(): string
    {
        self::ensure();
        // Completeness only. A budget range carries the same weight at any price.
        $open="i.status NOT IN ('converted','closed') AND COALESCE(d.stage,'new') NOT IN ('won','active','retained','lost')";
        $service="LOWER(TRIM(COALESCE(i.project_type,''))) NOT IN ('','other','general','unknown','not sure')";
        $budget="COALESCE(i.budget,'') REGEXP '[1-9]'";
        $timeline="LOWER(TRIM(COALESCE(i.timeline,''))) NOT IN ('','unknown','not sure','tbd','n/a')";
        return "(SELECT i.id,i.name,i.company,i.email,i.project_type,i.created_at,i.owner_id,i.revision,i.status,
            IF($open,IF($service,40,0)+IF($budget,30,0)+IF($timeline,30,0),NULL) brief_score,
            IF($open,CONCAT(IF($service,'Service +40','Service missing'),
                IF($budget,' · Budget +30',' · Budget open'),IF($timeline,' · Timeline +30',' · Timeline open')),NULL) brief_summary,
            u.name owner,COALESCE(d.stage,CASE i.status WHEN 'new' THEN 'new' WHEN 'in_discussion' THEN 'discovery' ELSE 'review' END) stage,
            COALESCE(d.source,'Website') source,d.score,d.probability,d.estimated_value,COALESCE(d.currency,'USD') currency,
            d.follow_up,d.loss_reason,COALESCE(d.updated_at,i.created_at) last_change
            FROM inquiries i LEFT JOIN lead_details d ON d.inquiry_id=i.id LEFT JOIN users u ON u.id=i.owner_id
            WHERE i.archived_at IS NULL) leads";
    }

    public static function board(string $search, string $lane, int $page, bool $due): array
    {
        $source=self::source();
        $settings=self::settings();
        $where=DeskRows::where('inquiries');
        $args=[];
        if (trim($search)!=='') $where.=' AND '.DeskPage::matchColumns(['name','company','email','project_type','source','owner'],mb_substr($search,0,90),$args);
        $days=$settings['days'];
        $reminder="(stage NOT IN ('won','lost','active','retained') AND
            (follow_up<=CURDATE() OR (follow_up IS NULL AND last_change<NOW()-INTERVAL $days DAY)))";
        if ($due) $where.=" AND $reminder";
        if ($lane!=='') {
            $args['lane']=$lane;
            $where.=' AND stage=:lane';
        }
        $start=min(1000000,max(0,$page-1))*12;
        $end=$start+12;
        $rows=db()->fetchAll("SELECT * FROM (SELECT leads.*,IF($reminder,1,0) attention,
            ROW_NUMBER() OVER (PARTITION BY stage ORDER BY IF($reminder,1,0) DESC,follow_up IS NULL,follow_up,id DESC) position_in_stage,
            COUNT(*) OVER (PARTITION BY stage) stage_total FROM $source WHERE $where) ranked
            WHERE position_in_stage>$start AND position_in_stage<=$end ORDER BY stage,position_in_stage",$args);
        return ['leads'=>$rows,'settings'=>$settings,'owners'=>DeskAccess::can('inquiries.assign')?Inquiry::owners():[]];
    }

    private static function percent(mixed $value): ?int
    {
        if ($value===null || $value==='') return null;
        $parsed=filter_var($value,FILTER_VALIDATE_INT);
        if ($parsed===false || $parsed<0 || $parsed>100) throw new \DomainException('Score and probability must be whole numbers between 0 and 100.');
        return $parsed;
    }

    public static function validate(array $input): array
    {
        $stage=$input['stage']??'';
        if (!is_string($stage) || !isset(self::STAGES[$stage])) throw new \DomainException('Choose a valid stage.');
        $loss=trim((string)($input['loss_reason']??''));
        $source=trim((string)($input['source']??''));
        if ($stage==='lost' && !$loss) throw new \DomainException('Record a reason for losing this deal.');
        if (mb_strlen($loss)>240 || !$source || mb_strlen($source)>80) throw new \DomainException('Check the source and loss reason.');
        $amount=trim((string)($input['estimated_value']??''));
        $currency=strtoupper(trim((string)($input['currency']??'')));
        if (!preg_match('/^[A-Z]{3}$/D',$currency) || ($amount!=='' && !preg_match('/^\d{1,12}(\.\d{1,2})?$/D',$amount))) {
            throw new \DomainException('Use a three-letter currency and up to two decimal places.');
        }
        $date=(string)($input['follow_up']??'');
        if ($date!=='' && (!preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$date) || !checkdate((int)substr($date,5,2),(int)substr($date,8),(int)substr($date,0,4)))) {
            throw new \DomainException('Choose a valid follow-up date.');
        }
        $probability=match ($stage) {
            'won','retained','active'=>100,'lost'=>0,default=>self::percent($input['probability']??null),
        };
        return [$stage,$source,self::percent($input['score']??null),$probability,$amount===''?null:$amount,
            $currency,$date?:null,$stage==='lost'?$loss:null];
    }

    private static function lock(int $id,int $revision): array
    {
        $row=db()->fetchOne('SELECT * FROM inquiries WHERE id=? AND archived_at IS NULL AND '.DeskRows::where('inquiries').' FOR UPDATE',[$id]);
        if (!$row) throw new \DomainException('Lead unavailable.',403);
        if ((int)$row['revision']!==$revision) throw new \DomainException('This lead changed. Reload before saving.',409);
        return $row;
    }

    public static function save(array $input): void
    {
        if (!DeskAccess::can('inquiries.edit')) throw new \DomainException('Editing requires permission.',403);
        $fields=self::validate($input);
        $id=(int)($input['id']??0);
        db()->beginTransaction();
        try {
            $row=self::lock($id,(int)($input['revision']??-1));
            $owner=(int)($input['owner_id']??$row['owner_id']);
            if ($owner!==(int)$row['owner_id']) {
                if (!DeskAccess::can('inquiries.assign')) throw new \DomainException('Owner assignment requires permission.',403);
                if ($owner && !in_array($owner,array_column(Inquiry::owners(),'id'),true)) throw new \DomainException('Select an active owner.');
            }
            db()->query("INSERT INTO lead_details (inquiry_id,stage,source,score,probability,estimated_value,currency,follow_up,loss_reason,updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE stage=VALUES(stage),source=VALUES(source),score=VALUES(score),
                probability=VALUES(probability),estimated_value=VALUES(estimated_value),currency=VALUES(currency),follow_up=VALUES(follow_up),
                loss_reason=VALUES(loss_reason),updated_at=NOW()",[$id,...$fields]);
            Inquiry::saveChange($row,['owner_id'=>$owner?:null],'Pipeline · '.self::settings()['labels'][$fields[0]].
                ($owner!==(int)$row['owner_id']?' · Owner #'.$owner:''),auth_id());
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function review(int $id): array
    {
        if (!DeskAccess::can('settings.edit')) throw new \DomainException('Owner review required.',403);
        $rows=db()->fetchAll("SELECT id,name,email,company,project_type,message,revision,created_at,status FROM inquiries
            WHERE email=(SELECT email FROM inquiries WHERE id=? AND archived_at IS NULL)
            AND email<>'' AND archived_at IS NULL ORDER BY id=? DESC,id DESC LIMIT 12",[$id,$id]);
        foreach ($rows as &$item) {
            $item['events']=db()->fetchAll('SELECT description,created_at FROM inquiry_history WHERE inquiry_id=? ORDER BY revision DESC LIMIT 10',[$item['id']]);
        }
        return $rows;
    }

    public static function merge(array $input): void
    {
        if (!DeskAccess::can('settings.edit') || ($input['confirmed']??false)!==true) throw new \DomainException('Owner review required.',403);
        $id=(int)($input['id']??0);
        $other=(int)($input['duplicate']??0);
        if (!$id || !$other || $other===$id) throw new \DomainException('Choose two different leads.');
        $versions=[$id=>(int)($input['revision']??-1),$other=>(int)($input['duplicate_revision']??-1)];
        ksort($versions);
        db()->beginTransaction();
        try {
            foreach ($versions as $key=>$rev) $rows[$key]=self::lock($key,$rev);
            if (!trim($rows[$id]['email']) || strcasecmp($rows[$id]['email'],$rows[$other]['email'])!==0 ||
                $rows[$other]['status']==='converted' ||
                db()->fetchValue('SELECT 1 FROM crm_clients WHERE inquiry_id=? LIMIT 1',[$other]) ||
                db()->fetchValue('SELECT 1 FROM lead_links l JOIN inquiries i ON i.id=l.duplicate_id AND i.revision=l.archived_revision WHERE l.primary_id=? LIMIT 1',[$other])) {
                throw new \DomainException('Keep linked leads as primary and merge only matching addresses.');
            }
            Inquiry::saveChange($rows[$other],['archived_at'=>date('Y-m-d H:i:s')],"Merged into inquiry #$id",auth_id());
            Inquiry::saveChange($rows[$id],[],"Merged duplicate #$other",auth_id());
            db()->query('INSERT INTO lead_links VALUES(?,?,?) ON DUPLICATE KEY UPDATE primary_id=VALUES(primary_id),archived_revision=VALUES(archived_revision)',
                [$other,$id,$versions[$other]+1]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function timeline(int $id): array
    {
        self::ensure();
        $scope=DeskRows::where('inquiries');
        return db()->fetchAll("SELECT h.inquiry_id,h.description,h.created_at,u.name FROM inquiry_history h
            JOIN (SELECT id FROM inquiries WHERE $scope) allowed ON allowed.id=h.inquiry_id
            LEFT JOIN users u ON u.id=h.actor_id WHERE h.inquiry_id=? OR h.inquiry_id IN
            (SELECT l.duplicate_id FROM lead_links l JOIN inquiries i ON i.id=l.duplicate_id
             WHERE l.primary_id=? AND i.archived_at IS NOT NULL AND i.revision=l.archived_revision)
            ORDER BY h.created_at DESC,h.id DESC LIMIT 100",[$id,$id]);
    }
}
