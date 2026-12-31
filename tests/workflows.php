<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\{StudioJobs,WorkflowCatalog,Workflows,WorkflowWorker as Worker};
function auth_id(): int {return 81;}
function auth(): array {return ['id'=>81,'role'=>'admin'];}
StudioJobs::ensure(true);
foreach (['users','roles','notifications','inquiries','inquiry_history'] as $name){
    db()->query("CREATE TEMPORARY TABLE tmp_$name LIKE $name");
    db()->query("ALTER TABLE tmp_$name RENAME TO $name");
}
foreach([81,82] as $id) db()->insert('users',['name'=>"Test $id",'id'=>$id,'role'=>'admin','status'=>'active','password'=>'disabled','email'=>"$id@example.invalid"]);
db()->insert('inquiries',['name'=>'Demo','email'=>'fixture@example.invalid','message'=>'Test','project_type'=>'Site','status'=>'new']);
$record=(int)db()->fetchValue('SELECT id FROM inquiries');
$input=['event'=>'assignment','minutes'=>15,'effect'=>'notify','filter_name'=>'New only','body'=>'Check the inbox'];
check(WorkflowCatalog::options(['permissions'=>['inquiries.view'],'scopes'=>['inquiries'=>'assigned']])===[],'No global workflows for assigned-only access');
foreach (WorkflowCatalog::options() as $event=>$info) {
    foreach($info['filters'] as $filter) {
        [$source,$where]=WorkflowCatalog::source(['event'=>$event,'filter_name'=>$filter]);
        db()->query("SELECT id FROM $source x WHERE $where LIMIT 0");
    }
    check(true,"Trigger and filter schema · $event");
}
check(str_starts_with(Workflows::change('simulate',0,$input),'1 record matches')&&!db()->fetchValue('SELECT COUNT(*) FROM studio_runs'),'No jobs in dry run');
function activate(array $input): int {
    Workflows::change('createFlow',0,$input);
    $id=(int)db()->fetchValue('SELECT MAX(id) FROM studio_flows');
    Worker::discover($id);
    check(!db()->fetchValue('SELECT COUNT(*) FROM studio_runs WHERE flow_id=?',[$id]),'New rules paused');
    Workflows::change('enable',$id,[]);
    Worker::discover($id);
    return $id;
}
function job(int $flow): array {return db()->fetchOne('SELECT * FROM studio_runs WHERE flow_id=?',[$flow]);}
function run(int $flow): string {
    Worker::process($flow,(int)job($flow)['id']);
    return job($flow)['state'];
}
$id=activate($input);
Worker::discover($id);
check(run($id)==='queued' && db()->fetchValue('SELECT COUNT(*) FROM studio_runs')==1,'Replay does not duplicate delayed jobs');
Workflows::change('disable',$id,[]);
db()->query('UPDATE studio_runs SET due=UTC_TIMESTAMP()');
check(run($id)==='cancelled' && !db()->fetchValue('SELECT COUNT(*) FROM notifications'),'Pause cancels delayed action before execution');
$input['minutes']=0;
$id=activate($input);
check(run($id)==='completed' && run($id)==='completed' && db()->fetchValue('SELECT COUNT(*) FROM notifications')==1,'Only one alert on repeated execution');
$id=activate($input);
db()->query("UPDATE inquiries SET status='closed'");
check(run($id)==='skipped','Recheck record condition before action');
db()->query("UPDATE inquiries SET status='new'");
$id=activate(['effect'=>'assign','owner'=>82]+$input);
db()->query("UPDATE users SET status='inactive' WHERE id=82");
check(run($id)==='failed','Do not assign to disabled account');
db()->query("UPDATE users SET status='active' WHERE id=82");
Workflows::change('retryFlow',(int)job($id)['id'],[]);
check(run($id)==='completed' && db()->fetchValue('SELECT owner_id FROM inquiries')==82 && db()->fetchValue('SELECT COUNT(*) FROM inquiry_history')==1,'Retry honors assignment history and revision');
db()->query("INSERT INTO studio_flows(event,filter_name,action,enabled,approved_by,minutes,activated,body)
    VALUES('welcome','All eligible','welcome',1,81,0,UTC_TIMESTAMP()-INTERVAL 1 DAY,'Welcome')");
$id=(int)db()->fetchValue('SELECT MAX(id) FROM studio_flows');
db()->query("INSERT INTO studio_subscribers(email,state,nonce,confirmed) VALUES('a@example.invalid','active','sample',UTC_TIMESTAMP()),
    ('b@example.invalid','active','old',UTC_TIMESTAMP()-INTERVAL 3 DAY)");
Worker::discover($id);
check(db()->fetchValue('SELECT COUNT(*) FROM studio_runs WHERE flow_id=?',[$id])==1,'No retroactive welcome blast');
db()->query("UPDATE studio_subscribers SET state='unsubscribed'");
check(run($id)==='skipped','Unsubscribe cancels pending welcome');
db()->query("UPDATE inquiries SET owner_id=NULL");
$id=activate($input);
db()->query("UPDATE users SET role='editor' WHERE id=81");
check(run($id)==='cancelled','Recheck publisher authority at execution');
db()->query("UPDATE studio_runs SET state='sending',updated=UTC_TIMESTAMP()-INTERVAL 3 HOUR WHERE flow_id=?",[$id]);
db()->query("UPDATE studio_flows SET enabled=0");
Worker::tick();
check(job($id)['state']==='uncertain','Quarantine interrupted provider request');
try{Workflows::change('retryFlow',(int)job($id)['id'],[]);throw new RuntimeException('Unsafe replay');}
catch(DomainException){check(true,'No automatic retry after an uncertain send');}
