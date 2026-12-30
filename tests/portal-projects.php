<?php
declare(strict_types=1);
use App\Portal\Projects;
require __DIR__.'/bootstrap.php';
Projects::ensure();
$client=(int)db()->insert('crm_clients',['name'=>'Example','email'=>bin2hex(random_bytes(6)).'@example.invalid']);
$project=(int)db()->insert('agency_projects',['client_id'=>$client,'title'=>'Design','project_code'=>bin2hex(random_bytes(6))]);
$user=['id'=>1,'client_id'=>$client,'name'=>'Reviewer'];
function blocked(callable $fn,string $title): void {
    try { $fn(); } catch (DomainException) { check(true,$title);return; }
    throw new RuntimeException($title);
}
try {
    $payload=['project_id'=>$project,'user_id'=>1,'series'=>bin2hex(random_bytes(16)),'decision'=>'approved','name'=>'proof.txt','content'=>'Proof','bytes'=>5,'digest'=>hash('sha256','Proof')];
    $first=(int)db()->insert('delivery_files',$payload+['revision'=>1]);
    $last=(int)db()->insert('delivery_files',$payload+['revision'=>2]);
    blocked(fn()=>Projects::file($client,$first),'Staff approval alone is private');
    foreach ([$first,$last] as $file) db()->insert('portal_shares',['file_id'=>$file,'client_id'=>$client,'visible'=>1]);
    blocked(fn()=>Projects::file($client+1,$last),'Guessed file from another client');
    blocked(fn()=>Projects::read($client+1,$project),'Cross-client timeline');
    check(Projects::file($client,$first)['content']==='Proof','Revision bytes match');
    blocked(fn()=>Projects::respond($user,$project,'approved',$first,''),'Superseded revision cannot be approved');
    Projects::respond($user,$project,'approved',$last,'');
    blocked(fn()=>Projects::respond($user,$project,'revision',$last,'Edit'),'Decision is final');
    check(Projects::read($client,$project)['files'][0]['decision']==='approved','Approval bound to exact version');
    blocked(fn()=>Projects::respond($user,$project,'received',0,''),'No premature delivery acknowledgment');
    db()->query("UPDATE agency_projects SET status='delivered' WHERE id=?",[$project]);
    Projects::respond($user,$project,'received',0,'');
    blocked(fn()=>Projects::respond($user,$project,'received',0,''),'Delivery acknowledged once');
    db()->query('UPDATE portal_shares SET visible=0 WHERE file_id=?',[$last]);
    blocked(fn()=>Projects::file($client,$last),'Hidden file inaccessible');
} finally {
    db()->query('DELETE FROM delivery_files WHERE project_id=?',[$project]);
    db()->query('DELETE FROM agency_projects WHERE id=?',[$project]);
    db()->query('DELETE FROM crm_clients WHERE id=?',[$client]);
}
