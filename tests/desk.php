<?php
declare(strict_types=1);
use App\Models\DeskPage;
use App\Models\DeskSearch;
use App\Models\Inquiry;
require __DIR__.'/bootstrap.php';
require 'core/Request.php';
require 'app/Models/Inquiry.php';
require 'app/Models/DeskPage.php';
require 'app/Models/DeskSearch.php';
$_GET = ['page'=>'999','size'=>'10'];
$pager = new DeskPage(new Core\Request());
$ddl = db()->fetchOne("SHOW CREATE TABLE inquiries")['Create Table'];
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
for ($i=0;$i<12;$i++) db()->insert('inquiries',['name'=>'Section '.$i,'email'=>'example@example.invalid','message'=>'Sample']);
$rows = Inquiry::page(['status'=>'new','search'=>'Section'],$pager);
check(count($rows)===2 && $pager->page===2 && $pager->total===12,'Clamp pagination without dropping search');
check(!Inquiry::page(['status'=>'new','search'=>'%'],$pager),'Search escapes SQL wildcards');
db()->query("CREATE TEMPORARY TABLE crm_notes (id INT,client_id INT,title TEXT,type TEXT,is_follow_up_done INT,follow_up_date DATE)");
db()->query("CREATE TEMPORARY TABLE crm_clients (id INT, company TEXT,name TEXT)");
db()->query("CREATE TEMPORARY TABLE agency_project_tasks (id INT,agency_project_id INT,title TEXT,status TEXT,due_date DATE)");
db()->query("CREATE TEMPORARY TABLE agency_projects (id INT,title TEXT)");
db()->query("INSERT INTO agency_projects VALUES(1,'New app')");
db()->query("INSERT INTO agency_project_tasks VALUES (1,1,'Design','todo',?),(2,1,'Review','done',?)",[date('Y-m-d'),date('Y-m-d')]);
db()->query("INSERT INTO crm_notes VALUES(1,NULL,'Call','follow_up',0,?),(2,NULL,'Quote','follow_up',0,?)",[date('Y-m-d',strtotime('-1 day')),date('Y-m-d',strtotime('+1 day'))]);
$queue = DeskSearch::priorities('all',$pager);
check($queue['todayCount']===1 && $queue['overdue']===1 && count($queue['items'])===2,'Exclude complete and future records');
check(DeskSearch::priorities('late',$pager)['items'][0]['title']==='Call','Separate overdue work');
db()->query("UPDATE inquiries SET archived_at=NOW() WHERE name='Section 0'");
db()->query("CREATE TEMPORARY TABLE crm_tickets (id INT,created_at DATETIME)");
db()->query("CREATE TEMPORARY TABLE chat_sessions (id INT,created_at DATETIME)");
foreach (['crm_clients','agency_project_tasks','agency_projects'] as $table) {
    db()->query("ALTER TABLE $table ADD COLUMN created_at DATETIME");
}
db()->query('UPDATE inquiries SET created_at=?',[date('Y-m-d H:i:s')]);
$trends = DeskSearch::weeklyActivity();
check(count($trends['inbox'])===7 && $trends['inbox'][6]===11,'Weekly dashboard trends exclude archived inquiries');
check(array_sum($trends['ticket'])===0,'No invented activity for empty series');

db()->query("ALTER TABLE agency_projects ADD COLUMN status VARCHAR(32) DEFAULT 'active'");
db()->query("INSERT INTO agency_projects (id,title,status) VALUES (2,'App','active'),(3,'End','delivered')");
db()->query("CREATE TEMPORARY TABLE agency_project_members (agency_project_id INT,team_member_id INT,allocation_percent INT,assigned_at DATE,unassigned_at DATE)");
db()->query("INSERT INTO agency_project_members VALUES (1,1,65,NULL,NULL),(2,1,45,NULL,NULL),
    (2,2,100,NULL,NULL),(3,2,100,NULL,NULL),(1,3,100,NULL,CURDATE()),(2,4,100,CURDATE()+INTERVAL 1 DAY,NULL)");
check(DeskSearch::capacity()===['members'=>2,'overloaded'=>1,'blocked'=>0],'Count active allocations once per member and exclude expired or future work');
