<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\{DeskAccess,DeskRows};

final class Delivery
{
    private const SCHEMA=[
        'delivery_dependencies'=>'task_id INT NOT NULL, requires_id INT NOT NULL, UNIQUE KEY link(task_id,requires_id)',
        'delivery_time'=>'task_id INT NOT NULL, work_date DATE NOT NULL, minutes INT NOT NULL, description VARCHAR(300) NOT NULL,
            cost_minor BIGINT NULL, bill_minor BIGINT NULL, INDEX period(project_id,work_date), INDEX daily(user_id,work_date)',
        'delivery_retainers'=>'starts DATE NOT NULL, ends DATE NOT NULL, minutes INT NOT NULL, fee_minor BIGINT NOT NULL,
            INDEX period(project_id,starts,ends)',
        'delivery_files'=>"series CHAR(32) NOT NULL, revision INT NOT NULL, name VARCHAR(180) NOT NULL, bytes INT NOT NULL,
            digest CHAR(64) NOT NULL, content MEDIUMBLOB NOT NULL, decision VARCHAR(12) NOT NULL DEFAULT 'pending',
            feedback TEXT, reviewed_by INT, reviewed_at DATETIME, UNIQUE KEY version(project_id,series,revision)",
        'delivery_checks'=>'title VARCHAR(180) NOT NULL, due_date DATE, completed_by INT, completed_at DATETIME, revision INT NOT NULL DEFAULT 1',
        'delivery_comments'=>'file_id INT NULL, task_id INT NULL, body TEXT NOT NULL',
    ];

    public static function ensure(): void
    {
        static $ready=false;
        if ($ready) return;
        foreach (self::SCHEMA as $table=>$columns) {
            try {
                db()->query("SELECT 1 FROM $table LIMIT 0");
            } catch (\PDOException $e) {
                if ($e->getCode()!=='42S02') throw $e;
                db()->query("CREATE TABLE IF NOT EXISTS $table (
                    id INT AUTO_INCREMENT PRIMARY KEY, project_id INT NOT NULL,
                    user_id INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX by_project(project_id,id), $columns
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
        }
        $ready=true;
    }

    public static function project(int $id,bool $lock=false): array
    {
        if (!DeskAccess::can('agency-projects.'.($lock?'edit':'view'))) {
            throw new \DomainException('Project access required.',403);
        }
        $record=db()->fetchOne('SELECT id,client_id,status,deal_value,currency,target_date FROM agency_projects WHERE id=? AND '
            .DeskRows::where('agency-projects').($lock?' FOR UPDATE':''),[$id]);
        if (!$record) throw new \DomainException('Project unavailable.',404);
        return $record;
    }

    private static function finance(int $id,string $action='view'): bool
    {
        if (!DeskAccess::can('delivery-finance.'.$action)) return false;
        return DeskAccess::scope('delivery-finance')==='all' || (DeskAccess::scope('delivery-finance')==='assigned'
            && db()->fetchValue('SELECT m.id FROM agency_project_members m JOIN team_members t ON t.id=m.team_member_id
                WHERE m.agency_project_id=? AND t.user_id=? AND t.is_active=1 AND m.unassigned_at IS NULL',[$id,auth_id()]));
    }

    private static function text(mixed $value,int $max,bool $required=true): string
    {
        if (!is_string($value) || ($required && trim($value)==='') || mb_strlen($value)>$max) {
            throw new \DomainException("Check required fields and length (up to $max characters).");
        }
        return trim($value);
    }

    private static function number(mixed $value,int $max=2147483647,int $min=1): int
    {
        $value=filter_var($value,FILTER_VALIDATE_INT);
        if ($value===false || $value<$min || $value>$max) throw new \DomainException("Choose a whole number from $min to $max.");
        return $value;
    }

    private static function date(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D',$value,$m)
            || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) throw new \DomainException('Choose a valid date.');
        return $value;
    }

    private static function money(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D',$value,$m)) {
            throw new \DomainException('Use a non-negative amount with up to two decimal places.');
        }
        return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
    }

    private static function task(int $id,int $task): array
    {
        $row=db()->fetchOne('SELECT id,status,milestone_id FROM agency_project_tasks WHERE agency_project_id=? AND id=?',[$id,$task]);
        if (!$row) throw new \DomainException('Task unavailable.',404);
        return $row;
    }

    public static function requireOpenMilestone(int $project,int $milestone): void
    {
        if (!$milestone) return;
        $status=db()->fetchValue('SELECT status FROM agency_project_milestones WHERE agency_project_id=? AND id=?',[$project,$milestone]);
        if (!$status) throw new \DomainException('Milestone unavailable.',404);
        if ($status==='complete') throw new \DomainException('Reopen this milestone before adding or reopening tasks.',409);
    }

    private static function edges(int $id): array
    {
        return db()->fetchAll("SELECT d.id,d.task_id,d.requires_id, t.status<>'done' AS waiting FROM delivery_dependencies d
            JOIN agency_project_tasks t ON t.agency_project_id=d.project_id AND t.id=d.requires_id WHERE d.project_id=?",[$id]);
    }

    private static function dependency(int $id,int $task,int $requires): int
    {
        $current=self::task($id,$task);
        $other=self::task($id,$requires);
        if ($other['status']!=='done' && in_array($current['status'],['in_progress','done'],true)) {
            throw new \DomainException('Move this task back to To do before adding a blocker.',409);
        }
        $graph=[];
        foreach (self::edges($id) as $edge) {
            $graph[$edge['task_id']][]=(int)$edge['requires_id'];
        }
        if (in_array($requires,$graph[$task]??[],true)) throw new \DomainException('This link already exists.',409);
        $stack=[$requires];
        $seen=[];
        while ($stack) {
            $next=array_pop($stack);
            if ($next===$task) throw new \DomainException('These tasks would depend on each other.',409);
            if (isset($seen[$next])) continue;
            $seen[$next]=true;
            foreach ($graph[$next]??[] as $parent) $stack[]=$parent;
        }
        return (int)db()->insert('delivery_dependencies',['project_id'=>$id,'task_id'=>$task,'requires_id'=>$requires,'user_id'=>auth_id()]);
    }

    private static function taskStatus(int $id,int $task,string $status): int
    {
        $current=self::task($id,$task);
        if (!in_array($status,AgencyProject::TASK_STATUSES,true)) throw new \DomainException('Unknown task status.');
        if ($status!=='done') self::requireOpenMilestone($id,(int)$current['milestone_id']);
        if ($current['status']==='blocked' && $status==='done') {
            throw new \DomainException('Unblock this task before marking it done.',409);
        }
        if (in_array($status,['in_progress','done'],true)) {
            foreach (self::edges($id) as $edge) {
                if ((int)$edge['task_id']===$task && $edge['waiting']) throw new \DomainException('Finish the prerequisites first.',409);
            }
        }
        if ($current['status']==='done' && $status!=='done' && db()->fetchValue(
            "SELECT d.id FROM delivery_dependencies d JOIN agency_project_tasks t ON d.task_id=t.id AND t.agency_project_id=d.project_id
                WHERE d.project_id=? AND d.requires_id=? AND t.status IN ('done','in_progress') LIMIT 1",[$id,$task])) {
            throw new \DomainException('Reopen dependent tasks first.',409);
        }
        return db()->query('UPDATE agency_project_tasks SET status=?, completed_at=? WHERE agency_project_id=? AND id=?',
            [$status,$status==='done'?date('Y-m-d H:i:s'):null,$id,$task])->rowCount();
    }

    private static function projectStatus(int $id,string $status): int
    {
        if (!in_array($status,AgencyProject::STATUSES,true)) throw new \DomainException('Unknown project status.');
        if ($status==='delivered' && (DeliveryFiles::openCount($id)
            || db()->fetchValue("SELECT id FROM agency_project_tasks WHERE agency_project_id=? AND status<>'done' LIMIT 1",[$id])
            || db()->fetchValue("SELECT id FROM agency_project_milestones WHERE agency_project_id=? AND status<>'complete' LIMIT 1",[$id])
            || db()->fetchValue('SELECT id FROM delivery_checks WHERE project_id=? AND completed_by IS NULL LIMIT 1',[$id]))) {
            throw new \DomainException('Finish all tasks, milestones, file reviews and handover checks first.',409);
        }
        return db()->query('UPDATE agency_projects SET status=?, delivered_at=? WHERE id=?',
            [$status,$status==='delivered'?date('Y-m-d H:i:s'):null,$id])->rowCount();
    }

    private static function work(int $id,array $data,array $input): int
    {
        // Serialize daily totals across projects before the first consistent read.
        db()->fetchValue('SELECT id FROM users WHERE id=? FOR UPDATE',[auth_id()]);
        $task=self::number($input['task']??null);
        self::task($id,$task);
        $date=self::date($input['date']??null);
        $minutes=self::number($input['minutes']??null,1440);
        if ($date>date('Y-m-d')) throw new \DomainException('Choose today or an earlier date.');
        $used=db()->fetchValue('SELECT SUM(minutes) FROM delivery_time WHERE user_id=? AND work_date=?',
            [auth_id(),$date]);
        if ($used+$minutes>1440) throw new \DomainException('Total time exceeds 24 hours for that day.');
        $row=$data+['task_id'=>$task,'work_date'=>$date,'minutes'=>$minutes,
            'description'=>self::text($input['description']??'',300,false)];
        if (isset($input['cost']) || isset($input['bill'])) {
            if (!self::finance($id,'edit')) throw new \DomainException('Cost entry is restricted.',403);
            $row+=['cost_minor'=>self::money($input['cost']??''),'bill_minor'=>self::money($input['bill']??'')];
        }
        return (int)db()->insert('delivery_time',$row);
    }

    private static function retain(int $id,array $data,array $input): int
    {
        if (!self::finance($id,'edit')) throw new \DomainException('Retainer access is restricted.',403);
        $start=self::date($input['starts']??null);
        $end=self::date($input['ends']??null);
        if ($end<$start || db()->fetchValue('SELECT id FROM delivery_retainers WHERE project_id=? AND starts<=? AND ends>=?',[$id,$end,$start])) {
            throw new \DomainException('Choose a valid, non-overlapping service period.');
        }
        return (int)db()->insert('delivery_retainers',$data+['starts'=>$start,'ends'=>$end,
            'minutes'=>self::number($input['minutes']??null,10000000),'fee_minor'=>self::money($input['fee']??null)]);
    }

    private static function comment(int $id,array $data,array $input): int
    {
        $task=self::number($input['task']??0,min:0);
        $file=self::number($input['file']??0,min:0);
        if ($task) self::task($id,$task);
        if ($file && !db()->fetchValue('SELECT id FROM delivery_files WHERE project_id=? AND id=?',[$id,$file])) {
            throw new \DomainException('File unavailable.',404);
        }
        return (int)db()->insert('delivery_comments',$data+['task_id'=>$task?:null,'file_id'=>$file?:null,
            'body'=>self::text($input['body']??'',2000)]);
    }

    private static function check(int $id,array $input): int
    {
        $item=self::number($input['item']??null);
        $done=self::number($input['done']??null,1,0);
        $result=db()->query('UPDATE delivery_checks SET completed_by=?,completed_at=?,revision=revision+1 WHERE project_id=? AND id=? AND revision=?',
            [$done?auth_id():null,$done?date('Y-m-d H:i:s'):null,$id,$item,self::number($input['revision']??null)]);
        if (!$result->rowCount()) throw new \DomainException('Checklist changed. Refresh this project.',409);
        return $item;
    }

    /** Serialize all project changes with status transitions, including the existing record API. */
    public static function locked(int $id,callable $run,bool $allowClosed=false): int
    {
        self::ensure();
        db()->beginTransaction();
        try {
            $project=self::project($id,true);
            if (!$allowClosed && in_array($project['status'],['delivered','archived'],true)) {
                throw new \DomainException('Reopen the project before editing its delivery records.',409);
            }
            $result=$run($project);
            db()->commit();
            return $result;
        } catch (\Throwable $e) {
            db()->rollback();
            throw $e;
        }
    }

    public static function write(int $id,string $action,array $input,?array $upload=null): int
    {
        return self::locked($id,static function() use ($id,$action,$input,$upload) {
            $data=['project_id'=>$id,'user_id'=>auth_id()];
            $number=static fn(string $key)=>self::number($input[$key]??null);
            return match ($action) {
                'dependency'=>self::dependency($id,$number('task'),$number('requires')),
                'unlink'=>db()->query('DELETE FROM delivery_dependencies WHERE project_id=? AND id=?',[$id,$number('item')])->rowCount()
                    ? $number('item') : throw new \DomainException('Dependency no longer exists.',409),
                'time'=>self::work($id,$data,$input),
                'price'=>self::price($id,$input),
                'retainer'=>self::retain($id,$data,$input),
                'upload'=>DeliveryFiles::save($id,self::number($input['base']??0,min:0),$upload??[]),
                'review'=>DeliveryFiles::decide($id,$number('file'),self::text($input['decision']??'',12),
                    self::text($input['feedback']??'',2000,false)),
                'comment'=>self::comment($id,$data,$input),
                'handover'=>(int)db()->insert('delivery_checks',$data+['title'=>self::text($input['title']??'',180),
                    'due_date'=>($input['date']??'')===''?null:self::date($input['date'])]),
                'check'=>self::check($id,$input),
                'task-status'=>self::taskStatus($id,$number('task'),self::text($input['status']??'',30)),
                'project-status'=>self::projectStatus($id,self::text($input['status']??'',30)),
                default=>throw new \DomainException('Unknown action.',404),
            };
        },$action==='project-status' || $action==='comment' || $action==='price');
    }

    private static function price(int $id,array $input): int
    {
        if (!self::finance($id,'edit')) throw new \DomainException('Cost entry is restricted.',403);
        $item=self::number($input['item']??null);
        $result=db()->query('UPDATE delivery_time SET cost_minor=?,bill_minor=? WHERE id=? AND project_id=? AND cost_minor IS NULL',
            [self::money($input['cost']??''),self::money($input['bill']??''),$item,$id]);
        if (!$result->rowCount()) throw new \DomainException('Time entry unavailable or already priced.',409);
        return $item;
    }

    private static function totals(int $id,array $project): array
    {
        $totals=db()->fetchOne('SELECT COALESCE(SUM(cost_minor),0) cost,COALESCE(SUM(bill_minor),0) billable,
            COUNT(*)-COUNT(cost_minor) unpriced FROM delivery_time WHERE project_id=?',[$id]);
        $deal=self::money((string)$project['deal_value']);
        $totals['currency']=$project['currency'];
        $totals['margin']=$totals['unpriced'] || !$deal ? null : $deal-(int)$totals['cost'];
        $totals['deal']=$deal;
        $totals['edit']=self::finance($id,'edit');
        return $totals;
    }

    private static function history(int $id,string $section,int $page,bool $finance): array
    {
        $columns=$finance?',r.cost_minor,r.bill_minor':'';
        [$table,$fields,$joins]=match ($section) {
            'time'=>['delivery_time',"r.task_id,r.work_date,r.minutes,r.description $columns",''],
            'retainers'=> $finance ? ['delivery_retainers','r.starts,r.ends,r.minutes,r.fee_minor,
                (SELECT COALESCE(SUM(t.minutes),0) FROM delivery_time t WHERE t.project_id=r.project_id AND t.work_date BETWEEN r.starts AND r.ends) used_minutes','']
                : throw new \DomainException('Retainer access is restricted.',403),
            'files'=>['delivery_files',"r.name,r.revision,r.bytes,r.decision,r.feedback,r.reviewed_at,v.name reviewer,
                NOT EXISTS (SELECT 1 FROM delivery_files n WHERE n.project_id=r.project_id AND n.series=r.series AND n.revision>r.revision) latest",
                'LEFT JOIN users v ON v.id=r.reviewed_by'],
            'handover'=>['delivery_checks','r.title,r.due_date,r.completed_at,r.revision,v.name reviewer','LEFT JOIN users v ON v.id=r.completed_by'],
            'discussion'=>['delivery_comments','r.body,r.task_id,f.name,f.revision','LEFT JOIN delivery_files f ON f.id=r.file_id AND f.project_id=r.project_id'],
            default=>throw new \DomainException('Unknown delivery section.',404),
        };
        $count=(int)db()->fetchValue("SELECT COUNT(*) FROM $table WHERE project_id=?",[$id]);
        $pages=max(1,(int)ceil($count/8));
        $page=min(max($page,1),$pages);
        $offset=($page-1)*8;
        $rows=db()->fetchAll("SELECT r.id,r.created_at,u.name author,$fields FROM $table r
            LEFT JOIN users u ON u.id=r.user_id $joins WHERE r.project_id=? ORDER BY r.id DESC LIMIT 8 OFFSET $offset",[$id]);
        return compact('rows','pages','page','count');
    }

    public static function read(int $id,string $section='tasks',int $page=1): array
    {
        $project=self::project($id);
        $finance=self::finance($id);
        $tasks=db()->fetchAll('SELECT t.id,t.title,t.status,t.due_date,m.name assignee
            FROM agency_project_tasks t LEFT JOIN team_members m ON m.id=t.assigned_team_member_id
            WHERE t.agency_project_id=? ORDER BY t.due_date IS NULL,t.due_date,t.id',[$id]);
        $edges=self::edges($id);
        $blocked=[];
        foreach ($edges as $edge) if ($edge['waiting']) $blocked[$edge['task_id']]=true;
        $today=date('Y-m-d');
        $done=$late=0;
        foreach ($tasks as $task) {
            if ($task['status']==='done') { $done++; continue; }
            if ($task['status']==='blocked') $blocked[$task['id']]=true;
            if ($task['due_date'] && $task['due_date']<$today) $late++;
        }
        $checks=db()->fetchOne('SELECT COUNT(*) total,COUNT(completed_at) done,
            COUNT(CASE WHEN completed_at IS NULL AND due_date<? THEN 1 END) late FROM delivery_checks WHERE project_id=?',[$today,$id]);
        $late+=(int)$checks['late']+(int)db()->fetchValue("SELECT COUNT(*) FROM agency_project_milestones
            WHERE agency_project_id=? AND status<>'complete' AND due_date<?",[$id,$today]);
        $reviews=DeliveryFiles::openCount($id);
        $minutes=(int)db()->fetchValue('SELECT SUM(minutes) FROM delivery_time WHERE project_id=?',[$id]);
        $closed=in_array($project['status'],['delivered','archived'],true);
        $target=$project['target_date'];
        $health=match(true) {
            $closed=>ucfirst($project['status']),
            $late>0 || ($target && $target<$today)=>'Overdue',
            (bool)$blocked=>'Blocked',
            $project['status']==='on_hold'=>'On hold',
            $reviews>0=>'Review needed',
            default=>'On track',
        };
        $data=compact('tasks','edges','done','late','checks','reviews','minutes','closed','target','health','today');
        $data['blocked']=array_keys($blocked);
        if ($finance) $data['finance']=self::totals($id,$project);
        if ($section!=='tasks') $data['history']=self::history($id,$section,$page,$finance);
        return $data;
    }
}
