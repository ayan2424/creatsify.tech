<?php
declare(strict_types=1);
use App\Models\Proposal;

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/Proposal','app/Models/ProposalReview','app/Helpers/ProposalPdf','app/Models/CrmClient','app/Models/ClientWorkspace'] as $file) require "$file.php";
function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $call, int $code,string $title): void {
    try { $call(); } catch (DomainException $e) {check($e->getCode()===$code,$title);return;}
    throw new RuntimeException($title);
}
$role='super_admin';
Proposal::ensure();
foreach (['crm_clients','proposal_versions','proposal_reviews','crm_notes','crm_tickets','agency_projects'] as $t) {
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
$view=Proposal::read(1,$first);
check($view['subtotal']===2020 && $view['tax']===101 && $view['total']===2111,'Compute totals after discount with half-up rounding');
denied(fn()=>Proposal::save(1,['lines'=>[['price'=>'0.009']+$line]]+$draft),0,'Reject fractions of a minor unit');
denied(fn()=>Proposal::save(1,['tax'=>'100.01']+$draft),0,'Reject excessive tax');
denied(fn()=>Proposal::save(1,['discount'=>'1000']+$draft),0,'Reject excess discount');
denied(fn()=>Proposal::save(1,['currency'=>'JPY']+$draft),0,'Reject unsupported currency precision');
denied(fn()=>Proposal::save(1,['lines'=>[['price'=>'9999999999.00']+$line]]+$draft),0,'Bound arithmetic');
denied(fn()=>Proposal::read(2,$first),404,'Reject cross-client version reads');
denied(fn()=>Proposal::save(2,['base'=>$first]+$draft),404,'Reject cross-client revisions');
$role='reader';
denied(fn()=>Proposal::history(1,1),403,'Require separate proposal access');
$role='rep';
denied(fn()=>Proposal::history(2,1),404,'Check assignment even with access to all clients');
denied(fn()=>Proposal::read(1,$first,true),403,'Require export grant for PDFs');
db()->query("UPDATE crm_clients SET name='New client' WHERE id=1");
$second=Proposal::save(1,['base'=>$first,'discount'=>'1.00']+$draft);
denied(fn()=>Proposal::save(1,['base'=>$first]+$draft),409,'Reject stale revisions');
check(Proposal::read(1,$first)===$view && Proposal::read(1,$second)['client']['name']==='New client','Keep earlier client and price snapshots unchanged');
$history=Proposal::history(1,1);
check(count($history['rows'])===2 && $history['rows'][0]['latest'] && !$history['rows'][1]['latest'],'Mark only the newest version editable');
db()->query('UPDATE crm_clients SET assigned_to=12 WHERE id=1');
denied(fn()=>Proposal::read(1,$first),404,'Recheck access after reassignment');
$role='super_admin';
$pdf=App\Helpers\ProposalPdf::render($first,Proposal::read(1,$first,true));
check(str_starts_with($pdf,'%PDF-') && strlen($pdf)>1000,'Render a private PDF from a saved version');
$role='rep';
db()->query('UPDATE crm_clients SET assigned_to=11 WHERE id=1');
denied(fn()=>App\Models\CrmClient::delete(1,$second),403,'Protect linked drafts from unauthorized client deletion');
$role='super_admin';
denied(fn()=>App\Models\CrmClient::delete(1,$first),409,'Preserve drafts created after delete confirmation');
check(count(Proposal::history(1,1)['rows'])===2,'Keep both versions after a rejected deletion');
check(App\Models\CrmClient::delete(1,$second)===1 && !db()->fetchValue('SELECT COUNT(*) FROM proposal_versions'),'Confirm draft history removal with its client');
