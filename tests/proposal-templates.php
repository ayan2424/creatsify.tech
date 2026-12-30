<?php
declare(strict_types=1);
use App\Models\{Proposal,ProposalTemplate};

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/Proposal','app/Models/ProposalReview','app/Models/ProposalTemplate'] as $file) require "$file.php";
function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $call, int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {check($e->getCode()===$code,$title);return;}
    throw new RuntimeException($title);
}
$role='super_admin';
Proposal::ensure();
ProposalTemplate::ensure();
foreach (['crm_clients','proposal_versions','proposal_reviews','proposal_templates'] as $t) {
    db()->query("CREATE TEMPORARY TABLE draft_$t LIKE $t");
    db()->query("ALTER TABLE draft_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
$grants=['permissions'=>['clients.view','proposals.view','proposals.create'],'scopes'=>['clients'=>'assigned','proposals'=>'assigned','proposal-templates'=>'all']];
db()->query("INSERT INTO roles VALUES ('rep',?)",[json_encode($grants)]);
$grants['permissions'][]='proposal-templates.view';
db()->query("INSERT INTO roles VALUES ('reader',?)",[json_encode($grants)]);
foreach ([1,2] as $id) db()->insert('crm_clients',['id'=>$id,'name'=>'Studio','assigned_to'=>10+$id,'email'=>'private@example.invalid']);
$input=['title'=>'Web design','scope'=>'Design & code','currency'=>'USD','lines'=>[['description'=>'Website','price'=>'900.00','qty'=>1]]];
$one=ProposalTemplate::save($input+['client'=>['email'=>'private@example.invalid'],'source'=>'internal','author_id'=>5]);
check(!array_intersect(['client','source','author_id'],array_keys(ProposalTemplate::read($one))),'Keep private client and author fields out of team templates');
$role='rep';
denied(fn()=>ProposalTemplate::read($one),403,'Proposal access does not grant template access');
denied(fn()=>Proposal::save(1,$input+['template'=>$one]),403,'Deny unauthorized template references');
$role='reader';
denied(fn()=>ProposalTemplate::save($input),403,'Require template creation permission');
denied(fn()=>ProposalTemplate::save($input+['base'=>$one]),403,'Require template revision permission');
denied(fn()=>Proposal::save(2,$input+['template'=>$one]),404,'Template use still requires assigned client');
$draft=Proposal::save(1,$input+['template'=>$one]);
$role='super_admin';
$two=ProposalTemplate::save(['base'=>$one,'title'=>'New edition']+$input);
denied(fn()=>ProposalTemplate::save($input+['base'=>$one]),409,'Reject competing edits from the same template version');
denied(fn()=>Proposal::save(1,$input+['template'=>$one]),409,'Reject superseded template at draft creation');
check(ProposalTemplate::read($one)['title']==='Web design' && ProposalTemplate::read($two)['revision']===2,'Preserve previous terms and title');
check(Proposal::read(1,$draft)['template']['id']===$one,'Existing draft keeps original template ID');
$next=Proposal::save(1,$input+['base'=>$draft]);
check(Proposal::read(1,$next)['template']['revision']===1,'Draft revision keeps provenance');
check(count(ProposalTemplate::browse(1,'',false)['rows'])===1 && count(ProposalTemplate::browse(1,'',true)['rows'])===2,'List current or historical templates');
check(!ProposalTemplate::browse(1,'%',true)['rows'] && count(ProposalTemplate::browse(1,'edition',false)['rows'])===1,'Search literal template titles');
for ($i=0;$i<8;$i++) ProposalTemplate::save($input);
check(count(ProposalTemplate::browse(2,'',false)['rows'])===1,'Page current templates separately from history');
