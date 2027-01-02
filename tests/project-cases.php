<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\ProjectCase;

ProjectCase::ensure();
foreach (['projects','project_case_revisions'] as $table) {
    db()->query("CREATE TEMPORARY TABLE tmp_$table LIKE $table");
    db()->query("ALTER TABLE tmp_$table RENAME TO $table");
}
foreach ([1,2] as $id) {
    db()->insert('projects',['id'=>$id,'title'=>"Sample $id",'slug'=>"sample-$id",'category'=>'web-dev']);
    $story=array_fill_keys(array_keys(ProjectCase::LIMITS),"Sample $id")+['source_ref'=>'private'];
    ProjectCase::save($id,0,'draft',$story,false,1);
    check(!isset(ProjectCase::published()[$id]),'Draft excluded');
    foreach ([[1,false],[0,true]] as [$v,$permission]) {
        try {
            ProjectCase::save($id,$v,'publish',$story,$permission,1);
            throw new RuntimeException('Missing validation');
        } catch (InvalidArgumentException) { check(true,'Consent and revision guards'); }
    }
    ProjectCase::save($id,1,'publish',$story,true,1);
    ProjectCase::save($id,2,'draft',['problem'=>'Changed'],false,1);
    $public=ProjectCase::published()[$id];
    check($public['problem']==="Sample $id" && !isset($public['source_ref']),'Published version isolated');
}
check(count(ProjectCase::published())===2,'Two independent cases');
ProjectCase::save(1,3,'withdraw',[],false,1);
check(array_keys(ProjectCase::published())===[2],'Withdrawal immediate');
$previous=ProjectCase::history(1)[2];
ProjectCase::save(1,4,'draft',$previous['blocks'],false,1);
check(!isset(ProjectCase::published()[1]),'Restore cannot silently republish');
ProjectCase::save(1,5,'publish',$previous['blocks']+['source_ref'=>$previous['source_ref']],true,1);
check(ProjectCase::published()[1]['industry']==='Sample 1','Verified rollback');
