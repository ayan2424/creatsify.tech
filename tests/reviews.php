<?php
declare(strict_types=1);
use App\Models\ClientReview as Reviews;
require __DIR__.'/bootstrap.php';
require 'app/Models/ClientReview.php';
$ddl = db()->fetchOne("SHOW CREATE TABLE client_reviews")['Create Table'];
db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
check(Reviews::stats()['total']===0 && Reviews::stats()['distribution'][5]['percent']===0,'Empty reviews remain empty');
$input = ['client_name'=>'Test','client_email'=>'test@example.invalid','status'=>'approved','rating'=>5,
    'review_title'=>'Test','review_text'=>'Sample','service_category'=>'Web Development','is_verified'=>1];
$ids=[];
for ($i=0;$i<8;$i++) $ids[]=Reviews::create($input);
check(Reviews::allApproved()===[] && count(Reviews::allAdmin())===8,'Quarantine legacy approvals without deleting them');
try {
    Reviews::updateStatus($ids[0],'approved',['evidence_ref'=>'case-1']);
    throw new RuntimeException('Accepted missing consent');
} catch (InvalidArgumentException) { check(true,'Require publication permission'); }
foreach ($ids as $id) Reviews::updateStatus($id,'approved',['evidence_ref'=>'case-'.$id,'consent'=>1]);
check(Reviews::stats()['average']==='5.0' && Reviews::stats()['total']===8,'Eight perfect reviews average five');
check(!array_intersect(['client_email','ip_address','evidence_ref'],array_keys(Reviews::allApproved()[0])),'Exclude private review data');
check(!Reviews::forProject('no-link'),'Never attribute unrelated reviews to a case study');
$id = Reviews::create(['rating'=>1]+$input);
Reviews::updateStatus($id,'approved',['evidence_ref'=>'order','consent'=>1,'photo_path'=>'/assets/uploads/test.jpg']);
check(Reviews::stats()['average']==='4.6' && Reviews::stats()['one_star']===1,'Include negative reviews in ratings');
Reviews::updateStatus($id,'pending');
check(Reviews::stats()['total']===8 && !Reviews::findById($id)['photo_path'],'Remove withdrawn content and photo');
foreach (['/storage/desk-exports/file.png','/assets/uploads/../private.jpg','https://example.invalid/avatar.png'] as $photo) {
    try {
        Reviews::updateStatus($id,'approved',['evidence_ref'=>'case','consent'=>1,'photo_path'=>$photo]);
        throw new RuntimeException('Unexpected public photo path');
    } catch (InvalidArgumentException) { check(true,'Keep review photos within the public upload paths'); }
}
