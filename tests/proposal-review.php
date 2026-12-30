<?php
declare(strict_types=1);
use App\Models\{ProposalProject,Proposal,ProposalReview as Review,CrmClient};

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/Proposal','app/Models/ProposalReview','app/Models/MemberPortfolio','app/Models/TeamMember','app/Models/AgencyProject','app/Models/ProposalProject','app/Helpers/ProposalPdf','app/Models/CrmClient','app/Models/ClientWorkspace'] as $file) require "$file.php";
function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $call, int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {check($e->getCode()===$code,$title);return;}
    throw new RuntimeException($title);
}
$role='super_admin';
Proposal::ensure();
ProposalProject::ensure();
foreach (['crm_clients','proposal_versions','proposal_reviews','crm_notes','crm_tickets','agency_projects','proposal_projects','agency_project_members','team_members'] as $t) {
    db()->query("CREATE TEMPORARY TABLE draft_$t LIKE $t");
    db()->query("ALTER TABLE draft_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->query("INSERT INTO roles VALUES ('rep',?),('reader',?)",[
    json_encode(['permissions'=>['clients.view','clients.delete','proposals.view','proposals.create','proposals.edit'],
        'scopes'=>['clients'=>'all','proposals'=>'assigned']]),
    json_encode(['permissions'=>['clients.view'],'scopes'=>['clients'=>'all']])]);
foreach ([1,2] as $id) db()->insert('crm_clients',['id'=>$id,'name'=>'Old client','assigned_to'=>10+$id,'email'=>'test@example.invalid']);
$line=['description'=>'Design','price'=>'10.10','qty'=>2];
$draft=['title'=>'Portal <UX>','currency'=>'USD','scope'=>'Design & review','discount'=>'0.10','tax'=>'5','lines'=>[$line],'total'=>1];
$first=Proposal::save(1,$draft);
$role='rep';
denied(fn()=>Review::manage(1,$first,'issue',0,7),403,'Grant sharing separately from editing');
$role='super_admin';
denied(fn()=>Review::manage(2,$first,'issue',0,7),410,'Bind invitation to client and revision');
denied(fn()=>Review::manage(1,$first,'issue',0,0),0,'Validate expiry');
$link=Review::manage(1,$first,'issue',0,7);
$token=$link['token'];
$previous=$link['review']['id'];
$inbox=[];
$deliver=function ($to,$code) use (&$inbox) { $inbox=[$to,$code]; return true; };
function respond(string $action,string $token,array $body=[]): array {
    return Review::respond($action,compact('token')+$body,$GLOBALS['deliver']);
}
denied(fn()=>Review::manage(1,$first,'issue',0,7),409,'Reject stale replacement request');
denied(fn()=>respond('decide',$token),403,'No decision before verification');
check(respond('code',$token)===['sent'=>true] && $inbox[0]==='test@example.invalid','Only send to the saved client email without disclosing details');
check(!str_contains(json_encode(db()->fetchOne('SELECT * FROM proposal_reviews WHERE id=?',[$previous])),$token),'Keep raw link out of storage');
denied(fn()=>respond('code',$token),429,'Limit email frequency');
for ($i=0;$i<5;$i++) denied(fn()=>respond('verify',$token,['code'=>'000000']),422,'Reject incorrect code and persist the attempt');
denied(fn()=>respond('verify',$token,['code'=>$inbox[1]]),422,'Close a challenge after five failures');
$link=Review::manage(1,$first,'issue',$previous,1);
denied(fn()=>respond('code',$token),410,'A replacement invalidates the old link');
$token=$link['token'];
respond('code',$token);
$verified=respond('verify',$token,['code'=>$inbox[1]]);
check(!isset($verified['proposal']['client']['email']) && $verified['proposal']['total']===2111,'Only verified clients receive the correct version and amount');
denied(fn()=>respond('verify',$token,['code'=>$inbox[1]]),422,'Cannot reuse a verification code');
$decision=['proof'=>$verified['proof'],'version'=>$first,'decision'=>'accepted','confirmed'=>true,'name'=>'Client'];
denied(fn()=>respond('decide',$token,['version'=>9]+$decision),403,'Bind decision to verified version');
denied(fn()=>respond('decide',$token,['confirmed'=>false]+$decision),422,'Require explicit consent');
denied(fn()=>respond('decide',$token,['decision'=>'changes']+$decision),422,'Require change details');
$second=Proposal::save(1,['base'=>$first]+$draft);
denied(fn()=>respond('decide',$token,$decision),410,'Invalidate verified access after revision');
denied(fn()=>Review::manage(1,$first,'issue',$link['review']['id'],1),410,'Do not share superseded proposals');
$link=Review::manage(1,$second,'issue',0,1);
Review::manage(1,$second,'revoke',$link['review']['id'],0);
denied(fn()=>respond('code',$link['token']),410,'Revoke review access immediately');
$link=Review::manage(1,$second,'issue',$link['review']['id'],7);
CrmClient::update(1,['email'=>'new@example.invalid']);
denied(fn()=>Review::manage(1,$second,'issue',$link['review']['id'],7),409,'Do not issue to a stale snapshot address');
CrmClient::update(1,['email'=>'test@example.invalid']);
denied(fn()=>respond('code',$link['token']),410,'Restoring email never restores old access');
$link=Review::manage(1,$second,'issue',$link['review']['id'],1);
db()->query('UPDATE proposal_reviews SET expires=0 WHERE id=?',[$link['review']['id']]);
denied(fn()=>respond('code',$link['token']),410,'Reject expired link');
$link=Review::manage(1,$second,'issue',$link['review']['id'],1);
denied(fn()=>Review::respond('code',$link,fn()=>false),503,'Handle failed delivery');
check(!db()->fetchValue('SELECT code_digest FROM proposal_reviews WHERE id=?',[$link['review']['id']]),'Clear undelivered code');
foreach (['changes','declined','accepted'] as $state) {
    $id=Proposal::save(1,$draft);
    $token=Review::manage(1,$id,'issue',0,3)['token'];
    respond('code',$token);
    $v=respond('verify',$token,['code'=>$inbox[1]]);
    $input=['proof'=>$v['proof'],'version'=>$id,'decision'=>$state,'feedback'=>'Please confirm']+$decision;
    respond('decide',$token,$input);
    $versions[$state]=$id;
    $r=Review::status($id);
    check($r['state']===$state && $r['signer']==='Client' && $r['verified'] && $r['closed'],"Record $state and signer evidence");
    denied(fn()=>respond('decide',$token,$input),410,'Reject duplicate submission');
}
denied(fn()=>Proposal::save(1,['base'=>$id]+$draft),409,'Lock accepted version');
denied(fn()=>CrmClient::delete(1,$id),409,'Protect issued records from parent deletion');
check(Proposal::history(1,1)['rows'][0]['review_state']==='accepted','Show decision in staff history');

// Project conversion uses the same verified fixture and only temporary records.
$large=Proposal::save(1,['lines'=>[['description'=>'Large delivery','qty'=>1,'price'=>'9999999999.99']]]+$draft);
$token=Review::manage(1,$large,'issue',0,3)['token'];
respond('code',$token);
$v=respond('verify',$token,['code'=>$inbox[1]]);
respond('decide',$token,['proof'=>$v['proof'],'version'=>$large,'decision'=>'accepted']+$decision);
denied(fn()=>ProposalProject::convert(1,$large),422,'Never truncate an approved amount to fit the project column');
foreach (['designer'=>'assigned','manager'=>'all'] as $slug=>$scope) {
    db()->insert('roles',['slug'=>$slug,'permissions'=>json_encode([
        'permissions'=>['clients.view','proposals.view','proposals.edit','agency-projects.view','agency-projects.create'],
        'scopes'=>['clients'=>'assigned','proposals'=>'assigned','agency-projects'=>$scope]])]);
}
foreach (['rep','reader','designer'] as $role) {
    denied(fn()=>ProposalProject::convert(1,$id),403,"Deny project creation for $role");
}
$role='manager';
denied(fn()=>ProposalProject::convert(2,$id),404,'Enforce assigned client access');
$role='super_admin';
denied(fn()=>ProposalProject::convert(2,$id),410,'Reject another client’s revision');
denied(fn()=>ProposalProject::convert(1,$first),410,'Reject superseded revision for conversion');
foreach ([$second,$versions['changes'],$versions['declined']] as $v) {
    denied(fn()=>ProposalProject::convert(1,$v),409,'Require acceptance before conversion');
}
db()->query("UPDATE proposal_versions SET snapshot=CONCAT(snapshot,' ') WHERE id=?",[$id]);
denied(fn()=>ProposalProject::convert(1,$id),409,'Check the accepted snapshot digest again');
db()->query("UPDATE proposal_versions SET snapshot=RTRIM(snapshot) WHERE id=?",[$id]);
db()->query("UPDATE crm_clients SET email='changed@example.invalid' WHERE id=1");
denied(fn()=>ProposalProject::convert(1,$id),409,'Detect changed client email');
db()->query("UPDATE crm_clients SET email='test@example.invalid' WHERE id=1");
$role='manager';
check(ProposalProject::action(1,$id)===['can_convert'=>true],'Allow creation for authorized staff');
db()->query('ALTER TABLE proposal_projects ADD CONSTRAINT simulate_failure CHECK (created_by <> 11)');
try {
    ProposalProject::convert(1,$id);
    throw new RuntimeException('Expected simulated mapping failure');
} catch (PDOException $e) {
    check(str_contains($e->getMessage(),'simulate_failure') && !(int)db()->fetchValue('SELECT COUNT(*) FROM agency_projects'),
        'Roll back the whole project if linking fails');
}
db()->query('DROP TEMPORARY TABLE proposal_projects');
db()->query('CREATE TEMPORARY TABLE map_copy LIKE proposal_projects');
db()->query('ALTER TABLE map_copy RENAME TO proposal_projects');
$project=ProposalProject::convert(1,$id);
$row=db()->fetchOne('SELECT * FROM agency_projects WHERE id=?',[$project]);
check((int)$row['client_id']===1 && $row['title']===$draft['title'] && (int)$row['created_by']===11
    && $row['summary']===$draft['scope'] && str_contains($row['scope_notes'],'2 × Design'),'Copy client and accepted terms');
check($row['status']==='planning' && $row['deal_value']==='21.11' && $row['currency']==='USD','Preserve exact discounted, taxed value');
denied(fn()=>ProposalProject::convert(1,$id),409,'Prevent duplicate conversion');
check((int)db()->fetchValue('SELECT COUNT(*) FROM agency_projects')===1,'Keep a single project');
check(ProposalProject::action(1,$id)===['project_id'=>$project],'Open existing project');
$role='designer';
check(ProposalProject::action(1,$id)===[],'Hide links to projects outside assignment');
