<?php
declare(strict_types=1);
use App\Models\{AgencyProject, Delivery, DeliveryFiles};

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/MemberPortfolio',
    'app/Models/TeamMember','app/Models/AgencyProject','app/Models/Delivery','app/Models/DeliveryFiles'] as $file) require "$file.php";

function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>$GLOBALS['role']]; }
function denied(callable $call,int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {
        check($e->getCode()===$code && !db()->inTransaction(),$title);
        return;
    }
    throw new RuntimeException($title);
}
$role='super_admin';
AgencyProject::ensureSchema();
Delivery::ensure();
foreach (['agency_projects','agency_project_members','agency_project_tasks','agency_project_milestones',
    'delivery_dependencies','delivery_time','delivery_files','delivery_retainers','delivery_checks','delivery_comments'] as $t) {
    db()->query("CREATE TEMPORARY TABLE temp_$t LIKE $t");
    db()->query("ALTER TABLE temp_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->query('CREATE TEMPORARY TABLE users (id INT PRIMARY KEY, name VARCHAR(40))');
db()->query('CREATE TEMPORARY TABLE team_members (id INT PRIMARY KEY, name VARCHAR(40), user_id INT, is_active INT)');
db()->query("INSERT INTO team_members VALUES (1,'Designer',11,1)");
db()->query("INSERT INTO users VALUES (11,'Designer')");
foreach (['member','finance','reader'] as $name) {
    $permissions=['agency-projects.view'];
    if ($name!=='reader') $permissions[]='agency-projects.edit';
    if ($name==='finance') $permissions[]='delivery-finance.view';
    db()->insert('roles',['slug'=>$name,'permissions'=>json_encode(['permissions'=>$permissions,
        'scopes'=>['agency-projects'=>$name==='finance'?'all':'assigned','delivery-finance'=>'assigned']])]);
}
foreach ([1,2] as $id) {
    db()->insert('agency_projects',['id'=>$id,'title'=>'Test','project_code'=>"PR-$id",'deal_value'=>'123.45']);
}
db()->insert('agency_project_members',['agency_project_id'=>1,'team_member_id'=>1,'delivery_role'=>'Designer']);
foreach ([1,2,3,4] as $task) AgencyProject::createTask(['id'=>$task,'agency_project_id'=>$task===4?2:1,
    'title'=>'Task '.$task,'due_date'=>$task===3?'2020-02-03':null]);

$role='member';
denied(fn()=>Delivery::read(2),404,'Project reads respect assignments');
denied(fn()=>Delivery::write(2,'comment',['body'=>'test']),404,'Project writes respect assignments');
denied(fn()=>Delivery::write(1,'dependency',['task'=>1,'requires'=>4]),404,'Deny cross-project dependencies');
$link=Delivery::write(1,'dependency',['task'=>2,'requires'=>1]);
Delivery::write(1,'dependency',['task'=>3,'requires'=>2]);
denied(fn()=>Delivery::write(1,'dependency',['task'=>1,'requires'=>3]),409,'Reject transitive cycles');
denied(fn()=>Delivery::write(1,'dependency',['task'=>1,'requires'=>1]),409,'Reject self dependency');
denied(fn()=>Delivery::write(1,'dependency',['task'=>2,'requires'=>1]),409,'Reject duplicate dependency');
denied(fn()=>AgencyProject::updateTaskStatus(1,2,'in_progress'),409,'Blocked task cannot start');
denied(fn()=>AgencyProject::updateTaskStatus(1,2,'done'),409,'Existing task path cannot skip prerequisites');
$summary=Delivery::read(1);
check($summary['late']===1 && count($summary['blocked'])===2,'Count overdue work and blocked tasks');
AgencyProject::updateTaskStatus(1,1,'done');
AgencyProject::updateTaskStatus(1,2,'done');
denied(fn()=>AgencyProject::updateTaskStatus(1,1,'todo'),409,'Reopen dependent work first');
AgencyProject::updateTaskStatus(1,3,'blocked');
denied(fn()=>AgencyProject::updateTaskStatus(1,3,'done'),409,'Explicitly unblock paused tasks');
AgencyProject::updateTaskStatus(1,3,'in_progress');
AgencyProject::updateTaskStatus(1,3,'done');
Delivery::write(1,'unlink',['item'=>$link]);
check(Delivery::read(1)['done']===3,'Release dependent work and update health');
$time=['task'=>2,'minutes'=>125,'date'=>'2026-01-01'];
$amounts=['cost'=>'20.08','bill'=>'30.99'];
denied(fn()=>Delivery::write(1,'time',$time+$amounts),403,'Block unauthorized cost input');
denied(fn()=>Delivery::write(1,'time',['task'=>4]+$time),404,'Reject time against unrelated tasks');
denied(fn()=>Delivery::write(1,'time',['date'=>'2024-02-30']+$time),0,'Validate calendar dates');
$item=Delivery::write(1,'time',$time);
denied(fn()=>Delivery::write(1,'time',['minutes'=>1440]+$time),0,'Reject daily time overflow');
denied(fn()=>Delivery::read(1,'retainers'),403,'Block private retainer lookup');
$role='super_admin';
denied(fn()=>Delivery::write(2,'time',['task'=>4,'minutes'=>1400]+$time),0,'A staff day cannot exceed 24 hours across projects');
$m=AgencyProject::createMilestone(['agency_project_id'=>2,'title'=>'Launch']);
$sub=AgencyProject::createTask(['agency_project_id'=>2,'title'=>'Deploy','milestone_id'=>$m]);
denied(fn()=>AgencyProject::updateMilestoneStatus(2,$m,'complete'),409,'Require milestone tasks to finish');
AgencyProject::updateTaskStatus(2,$sub,'done');
AgencyProject::updateMilestoneStatus(2,$m,'complete');
denied(fn()=>AgencyProject::updateTaskStatus(2,$sub,'todo'),409,'Do not reopen tasks within completed milestones');
denied(fn()=>AgencyProject::createTask(['agency_project_id'=>2,'title'=>'Another','milestone_id'=>$m]),409,'Block new work in completed milestones');
denied(fn()=>AgencyProject::createTask(['agency_project_id'=>1,'title'=>'Another','milestone_id'=>$m]),404,'Reject unrelated milestones');
check(Delivery::read(1)['finance']['margin']===null,'Hide incomplete margins until time is priced');
Delivery::write(1,'price',['item'=>$item]+$amounts);
denied(fn()=>Delivery::write(1,'price',['item'=>$item]+$amounts),409,'Forbid duplicate time pricing');
$period=['starts'=>'2026-01-01','ends'=>'2026-01-31','minutes'=>120,'fee'=>'200.00'];
Delivery::write(1,'retainer',$period);
denied(fn()=>Delivery::write(1,'retainer',['starts'=>'2025-12-31']+$period),0,'Reject overlapping retainers');
check((int)Delivery::read(1,'retainers')['history']['rows'][0]['used_minutes']===125,'Track service period usage including overage');
$role='finance';
$finance=Delivery::read(1)['finance'];
check(!$finance['edit'] && $finance['margin']===10337 && (int)$finance['billable']===3099,'Exact projected margin and read-only costs');
check(!isset(Delivery::read(2)['finance']),'Restrict costs separately from projects');
$role='member';
$history=Delivery::read(1,'time');
check(!isset($history['finance']) && !array_key_exists('cost_minor',$history['history']['rows'][0])
    && !array_key_exists('bill_minor',$history['history']['rows'][0]),'Strip costs and billable amounts from time entries');

denied(fn()=>DeliveryFiles::validate('../test.txt','data'),0,'Reject unsafe file names');
denied(fn()=>DeliveryFiles::validate('test.png','plain text'),0,'Verify file contents');
denied(fn()=>Delivery::write(1,'upload',[]),0,'Require real uploaded bytes');
$file=DeliveryFiles::validate('design.txt','Sample file');
foreach ([1,2] as $version) db()->insert('delivery_files',$file+['project_id'=>1,'user_id'=>11,'series'=>'sample','revision'=>$version]);
check(Delivery::read(1,'files')['reviews']===1,'Only latest revisions require approval');
check(DeliveryFiles::download(1,1)['content']==='Sample file','Private historical download');
denied(fn()=>DeliveryFiles::download(2,1),404,'Restrict downloads by assignment');
$role='super_admin';
denied(fn()=>DeliveryFiles::download(2,1),404,'Bind downloads to a specific project');
denied(fn()=>Delivery::write(1,'review',['file'=>1,'decision'=>'approved']),409,'Reject sign-off on superseded revisions');
denied(fn()=>Delivery::write(1,'review',['file'=>2,'decision'=>'changes']),0,'Require change request feedback');
denied(fn()=>AgencyProject::updateStatus(1,'delivered'),409,'Require file approval before delivery');
Delivery::write(1,'review',['file'=>2,'decision'=>'approved']);
denied(fn()=>Delivery::write(1,'review',['file'=>2,'decision'=>'approved']),409,'Reject duplicate decision');
Delivery::write(1,'comment',['file'=>2,'body'=>'Approved for handover']);
check(Delivery::read(1,'discussion')['history']['rows'][0]['revision']===2,'Discussion references the reviewed revision');
$check=Delivery::write(1,'handover',['title'=>'Release review']);
denied(fn()=>AgencyProject::updateStatus(1,'delivered'),409,'Require handover completion');
Delivery::write(1,'check',['item'=>$check,'revision'=>1,'done'=>1]);
denied(fn()=>Delivery::write(1,'check',['item'=>$check,'revision'=>1,'done'=>0]),409,'Reject stale handover actions');
AgencyProject::updateStatus(1,'delivered');
check(Delivery::read(1)['closed'],'Complete handover and mark project delivered');
denied(fn()=>AgencyProject::createTask(['agency_project_id'=>1,'title'=>'Late']),409,'Lock new work until project is reopened');
$role='reader';
denied(fn()=>Delivery::write(1,'comment',['body'=>'test']),403,'Read-only staff cannot add comments');
db()->query('UPDATE team_members SET is_active=0 WHERE id=1');
denied(fn()=>DeliveryFiles::download(1,1),404,'Revoke download access when team membership is lost');
