<?php
declare(strict_types=1);
use App\Models\Inquiry;
use App\Models\CrmClient;
use Core\CsvResponse;
require __DIR__.'/bootstrap.php';
require 'app/Helpers/DeskAccess.php';
require 'app/Helpers/DeskRows.php';
require 'app/Models/Role.php';
foreach (['core/Response','core/CsvResponse','app/Models/DeskPage','app/Models/Inquiry','app/Models/CrmClient','app/Models/CrmNote'] as $f) require $f.'.php';
function auth_id(): int {return 1;}
function auth(): array {return ['id'=>1,'name'=>'Tester','role'=>$GLOBALS['role']??'admin'];}
foreach (['inquiries','users','crm_notes','crm_clients'] as $table) {
    $ddl = db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
db()->query('CREATE TEMPORARY TABLE inquiry_history (id INT AUTO_INCREMENT PRIMARY KEY,inquiry_id INT,revision INT,actor_id INT,description VARCHAR(200),UNIQUE(inquiry_id,revision))');
db()->query("INSERT INTO users (id,name,email,password,role) VALUES (1,'Test','a@example.invalid','x','admin'),(2,'Editor','b@example.invalid','x','editor')");
for ($n=1;$n<=102;$n++) Inquiry::create(['id'=>$n,'name'=>'Fixture '.$n,'message'=>'Test','email'=>$n.'@example.invalid','status'=>$n===102?'closed':'new','budget'=>'$1,000 - $2,000']);
$rows = iterator_to_array(Inquiry::export(['status'=>'new','search'=>'Fixture']));
check(count($rows)===101 && count(array_unique(array_column($rows,'id')))===101,'Export every matching inquiry across batch boundaries');
check(CsvResponse::safe(' =SUM(A1)')==="' =SUM(A1)",'Neutralize spreadsheet formulas');
check(Inquiry::change(1,0,'assign','2',1)==='invalid' && Inquiry::change(102,0,'assign','1',1)==='finished','Skip invalid role and finished record');
check(Inquiry::change(1,0,'assign','1',1)==='changed' && Inquiry::change(1,0,'assign','1',1)==='stale','Prevent stale bulk edits');
check(count(iterator_to_array(Inquiry::export(['owner'=>1])))===1,'Filter by owner across the export');
check(Inquiry::change(1,1,'status','converted',1)==='invalid','Require a CRM client to convert');
check(Inquiry::change(1,1,'archive','',1)==='changed' && !Inquiry::findById(1) && Inquiry::countByStatus()===100,'Hide archived records from counters and detail');
check(Inquiry::change(1,2,'restore','',1)==='changed' && Inquiry::countByStatus()===101,'Restore inquiry');
check(db()->fetchValue('SELECT COUNT(*) FROM inquiry_history')==3,'Record each change once');
$id = CrmClient::createFromInquiry(1);
check($id>0 && CrmClient::createFromInquiry(1)===$id && db()->fetchValue('SELECT COUNT(*) FROM crm_notes')==1,'Retry conversion without creating another lead or note');
check(Inquiry::findById(1)['status']==='converted' && (float)db()->fetchValue('SELECT deal_value FROM crm_clients')===0.0,'Do not concatenate a quoted budget range');
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40), permissions TEXT)');
db()->query("INSERT INTO roles VALUES ('sales_agent',?)",[json_encode(['permissions'=>['inquiries.view','inquiries.assign'],'scopes'=>['inquiries'=>'assigned']])]);
$role='sales_agent';
check(Inquiry::change(2,0,'assign','1',1)==='stale' && !Inquiry::findById(2)['owner_id'],'Deny a bulk change after assignment scope is lost');
