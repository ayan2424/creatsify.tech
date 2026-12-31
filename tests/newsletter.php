<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\{StudioJobs as Jobs,Newsletter};
use App\Controllers\Api\InboxRelayController as Relay;
Jobs::ensure(true);
$key=random_bytes(32);
function signup(string $email): array {
    global $key;
    Jobs::request($email,'Studio updates');
    $s=db()->fetchOne('SELECT * FROM studio_subscribers WHERE email=?',[$email]);
    if (!Jobs::redeem(Jobs::token($s,'confirm',$key),'confirm',$key)) throw new RuntimeException('Confirmation failed');
    return $s;
}
for ($n=1;$n<=21;$n++) {
    $s=signup("subscriber$n@example.invalid");
    if ($n<21) Newsletter::setTags((int)$s['id'],'Client, Design, design');
}
check(Newsletter::profile(1)['tags']===['client','design'],'Normalize audience tags');
Newsletter::draft(['subject'=>'Design A','body'=>'This month','segment'=>'Studio updates'],'Design B','design');
check(Jobs::approve(1)===20,'Schedule only the selected tag and segment');
$jobs=db()->fetchAll("SELECT * FROM studio_jobs WHERE kind='campaign' ORDER BY recipient");
$subjects=[];
$send=function($to,$subject) use (&$subjects) {$subjects[]=$subject;return true;};
foreach ($jobs as $job) Jobs::delivery($job,$key,$send);
check(count(array_unique($subjects))===2 && count($subjects)===20,'Send each subscriber one stable A/B variant');
$s=db()->fetchOne('SELECT * FROM studio_subscribers WHERE id=1');
Jobs::redeem(Jobs::token($s,'unsubscribe',$key),'unsubscribe',$key);
check(Jobs::delivery($jobs[0],$key,$send)==='skipped','Opt-out after approval blocks delivery');
signup($s['email']);
check(Jobs::delivery($jobs[0],$key,$send)==='skipped','New consent cannot reactivate a previous campaign');
check(count(Newsletter::profile(1)['history'])===5,'Consent history survives resubscription');
Newsletter::setTags(2,'');
check(Jobs::delivery($jobs[1],$key,$send)==='skipped','Removed tag respected before send');
$id=(int)$jobs[2]['id'];
db()->query("UPDATE studio_jobs SET state='uncertain' WHERE id=?",[$id]);
try {Newsletter::reconcile($id,'retry');throw new RuntimeException('Unsafe retry');}
catch(DomainException){check(true,'Block retry before provider confirmation');}
Newsletter::reconcile($id,'failed');
Newsletter::reconcile($id,'retry');
check(db()->fetchValue('SELECT state FROM studio_jobs WHERE id=?',[$id])==='queued','Verified failure may be retried');
db()->query("UPDATE studio_jobs SET state='submitted' WHERE kind='campaign' AND recipient IN (4,5)");
foreach (['delivered','conversion','conversion','complaint','bounce'] as $i=>$type) {
    $n=$type==='bounce'?5:4;
    Relay::apply(['id'=>'e'.$i,'type'=>$type,'campaign'=>1,'email'=>"subscriber$n@example.invalid"]);
}
$report=Newsletter::report(1);
foreach (['delivered','conversions','complaints','bounces'] as $metric) {
    check(array_sum(array_column($report['results'],$metric))===1,'Unique provider metric '.$metric);
}
check(Jobs::delivery($jobs[3],$key,$send)==='skipped' && Jobs::delivery($jobs[4],$key,$send)==='skipped','Complaints and hard bounces suppress future marketing');
