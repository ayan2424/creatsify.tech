<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Helpers\StaffDrafts;
function auth_id(): int {return 44;}
function auth(): array {return ['id'=>44,'role'=>'triage_agent'];}
db()->query("CREATE TEMPORARY TABLE roles(slug VARCHAR(40),permissions TEXT)");
db()->insert('roles',['slug'=>'triage_agent','permissions'=>json_encode(['permissions'=>['inquiries.view'],'scopes'=>['inquiries'=>'assigned']])]);
db()->query("CREATE TEMPORARY TABLE inquiries(id INT,owner_id INT,project_type TEXT,message TEXT,status TEXT,budget TEXT,timeline TEXT,archived_at DATETIME)");
db()->query("INSERT INTO inquiries VALUES(1,44,'Online shop','Help with a catalogue. mail@example.invalid','new',NULL,NULL,NULL),
(2,55,'Other company','Confidential','new',NULL,NULL,NULL),(3,44,'Old','Archived','new',NULL,NULL,NOW())");
check(count(StaffDrafts::matches('triage',''))===1,'Only assigned, active leads listed');
$before=db()->fetchAll('SELECT * FROM inquiries');
check(str_contains(StaffDrafts::draft('triage',1),'budget, timing'),'Report missing requirements');
check(!str_contains(StaffDrafts::draft('proposal',1),'mail@example.invalid'),'Mask lead contact data');
check(db()->fetchAll('SELECT * FROM inquiries')===$before,'Draft leaves lead records unchanged');
foreach([['triage',2],['proposal',3],['analytics',0],['send',1],['publish',1],['payment',1]] as [$type,$id]) {
    try {StaffDrafts::draft($type,$id);throw new RuntimeException('Should deny');}
    catch(DomainException $e){check($e->getCode()===403,"No unauthorized $type or dispatch");}
}
