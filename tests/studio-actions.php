<?php
declare(strict_types=1);
use App\Models\{AgencyProject,Billing,ChatSession,DeskPage,InboxWork,StudioActions};
require __DIR__.'/bootstrap.php';
require_once 'core/Request.php';
function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>$GLOBALS['role']]; }
function queue(string $as, string $when='2026-01-05 09:06'): array {
    $GLOBALS['role']=$as;
    $queue=StudioActions::queue(new DeskPage(new Core\Request()),new DateTimeImmutable($when));
    return array_column($queue['items'],null,'kind');
}
AgencyProject::ensureSchema();
ChatSession::ensure();
InboxWork::ensure();
Billing::ensure();
foreach ([
    'roles'=>'slug TEXT,permissions TEXT','users'=>'id INT,name TEXT',
    'crm_clients'=>'id INT,assigned_to INT','team_members'=>'id INT,name TEXT,user_id INT,is_active INT',
    'agency_projects'=>'id INT,status TEXT','agency_project_members'=>'agency_project_id INT,team_member_id INT,allocation_percent INT,assigned_at DATE,unassigned_at DATE',
    'agency_project_milestones'=>'id INT,agency_project_id INT,title TEXT,due_date DATE,status TEXT,completed_at DATETIME',
    'billing_invoices'=>'id INT,title TEXT,client_id INT,due_date DATE,total_minor INT,paid_minor INT,credit_minor INT,cancelled INT',
    'chat_sessions'=>'id INT,status TEXT,owner_id INT','chat_messages'=>'id INT,session_id INT,sender_type TEXT,created_at DATETIME',
    'inbox_work'=>'channel TEXT,thread TEXT,archived DATETIME'
] as $table=>$columns) db()->query("CREATE TEMPORARY TABLE $table ($columns)");
foreach (['staff'=>['chat','agency-projects'],'finance'=>['billing','clients']] as $role=>$modules) {
    db()->query("INSERT INTO roles VALUES (?,?)",[$role,json_encode(['permissions'=>array_map(fn($v)=>"$v.view",$modules),
        'scopes'=>array_fill_keys($modules,'assigned')])]);
}
db()->query("INSERT INTO users VALUES (11,'Ali'),(12,'Bo')");
db()->query("INSERT INTO team_members VALUES (3,'Ali',11,1)");
db()->query("INSERT INTO agency_projects VALUES (1,'active'),(2,'active'),(3,'active')");
db()->query("INSERT INTO agency_project_members VALUES (1,3,70,NULL,NULL),(2,3,40,NULL,NULL)");
db()->query("INSERT INTO agency_project_milestones VALUES (1,1,'Logo','2026-01-04','review',NULL),(2,3,'Other','2026-01-01','review',NULL)");
db()->query("INSERT INTO crm_clients VALUES (1,11),(2,12)");
db()->query("INSERT INTO billing_invoices VALUES (1,'Design',1,'2026-01-02',100,10,0,0),(2,'Other',2,'2026-01-01',100,0,0,0)");
db()->query("INSERT INTO chat_sessions VALUES (1,'handoff',11),(2,'handoff',12)");
db()->query("INSERT INTO chat_messages VALUES (1,1,'visitor','2026-01-02 16:50'),(2,1,'visitor','2026-01-03'),(3,2,'visitor','2026-01-01')");
$rows=queue('staff');
check(count($rows)===3 && !isset($rows['Invoice']) && $rows['Milestone']['title']==='Logo' && $rows['Capacity']['title']==='110% allocated','Assigned work only, no finance and one row per risk');
check($rows['Chat']['due']==='Jan 5, 2026 09:05' && $rows['Chat']['urgent'] && !queue('staff','2026-01-04')['Chat']['urgent'],'Repeated messages preserve first deadline across weekend');
check(count(queue('finance'))===1 && queue('finance')['Invoice']['title']==='Design','Billing and client assignment required');
check(count(queue('admin'))===4,'Full workspace includes all four kinds');
db()->query("UPDATE billing_invoices SET credit_minor=90 WHERE id=1");
db()->query("UPDATE agency_project_milestones SET status='complete'");
db()->query("UPDATE agency_project_members SET allocation_percent=50");
db()->query("INSERT INTO chat_messages VALUES(4,1,'admin','2026-01-05 09:07')");
check(!queue('staff') && !queue('finance'),'Replies, credits, completion and balanced work clear actions');
