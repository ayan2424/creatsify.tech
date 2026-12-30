<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Portal\Overview;
Overview::read(0);
db()->beginTransaction();
try {
    $id=(int)db()->insert('crm_clients',['name'=>'Demo','email'=>bin2hex(random_bytes(6)).'@example.invalid']);
    check(!Overview::read($id)['projects'],'Empty overview');
    foreach (['One','Two','Other'] as $title) {
        $project=db()->insert('agency_projects',['client_id'=>$title==='Other'?null:$id,'title'=>$title,'project_code'=>bin2hex(random_bytes(6)),'scope_notes'=>'Internal']);
        db()->insert('agency_project_milestones',['agency_project_id'=>$project,'title'=>'Design','status'=>$title==='One'?'complete':'review']);
    }
    $data=Overview::read($id);
    check(count($data['projects'])===2 && count($data['milestones'])===1,'Only owned projects and upcoming milestones');
    check(!str_contains(json_encode($data),'Internal') && array_sum(array_column($data['projects'],'finished'))===1,'Progress without private notes');
} finally { db()->rollback(); }
