<?php
declare(strict_types=1);
use App\Models\{Billing,BillingBook,Proposal,ProposalProject,ProposalReview,AgencyProject};
use App\Helpers\BillingPdf;

require __DIR__.'/bootstrap.php';
foreach (['Helpers/DeskAccess','Helpers/DeskRows','Helpers/BillingPdf','Models/Role','Models/Proposal',
    'Models/ProposalReview','Models/MemberPortfolio','Models/TeamMember','Models/AgencyProject',
    'Models/ProposalProject','Models/Billing','Models/BillingBook'] as $file) require "app/$file.php";

function auth_id(): int {return 11;}
function auth(): array {return ['id'=>11,'role'=>$GLOBALS['role']];}
function denied(callable $fn,int $code,string $case): void {
    try { $fn(); } catch (DomainException $e) {check($e->getCode()===$code,$case);return;}
    throw new RuntimeException($case);
}
function requestKey(): array {return ['nonce'=>bin2hex(random_bytes(16))];}
function entry(string $kind,string $amount='0',?int $payment=null): array {
    return ['kind'=>$kind,'amount'=>$amount,'currency'=>'USD','payment_id'=>$payment,'reference'=>'Test '.bin2hex(random_bytes(4))]+requestKey();
}

$role='super_admin';
Proposal::ensure();
AgencyProject::ensureSchema();
ProposalProject::ensure();
Billing::ensure();
foreach (['crm_clients','proposal_versions','proposal_reviews','agency_projects','agency_project_milestones',
    'proposal_projects','billing_invoices','billing_entries'] as $t) {
    db()->query("CREATE TEMPORARY TABLE test_$t LIKE $t");
    db()->query("ALTER TABLE test_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->insert('roles',['slug'=>'reader','permissions'=>json_encode([
    'permissions'=>['clients.view','billing.view'],'scopes'=>['clients'=>'all','billing'=>'assigned']])]);
foreach ([1,2] as $i) db()->insert('crm_clients',['id'=>$i,'assigned_to'=>10+$i,'name'=>'Test','email'=>'buyer@example.invalid']);
$draft=['title'=>'Design','due_date'=>'2099-01-31','amount'=>'10.10','tax'=>'5','currency'=>'USD'];
$role='reader';
check(BillingBook::browse(1)['rows']===[],'Show assigned client ledger');
denied(fn()=>BillingBook::browse(2),404,'Reject another assignment');
denied(fn()=>BillingBook::browse(1,1,true),403,'Guard statement access');
denied(fn()=>Billing::issue(1,$draft+requestKey()),403,'Guard invoice creation');
$role='super_admin';
denied(fn()=>Billing::issue(1,['due_date'=>'2027-02-30']+$draft+requestKey()),0,'Reject invalid dates');
denied(fn()=>Billing::issue(1,['amount'=>'1.001']+$draft+requestKey()),0,'Reject fractional minor units');
denied(fn()=>Billing::issue(1,$draft+requestKey(),fn()=>throw new DomainException('failed',409)),409,'Reject failed recurring cycle');
check(!BillingBook::browse(1)['rows'],'Rollback recurring invoice');
$manual=$draft+requestKey();
$id=Billing::issue(1,$manual);
denied(fn()=>Billing::issue(1,$manual),409,'Prevent repeat issue');
denied(fn()=>BillingBook::invoice(2,$id),404,'Match invoice to client');
$info=fn()=>BillingBook::invoice(1,$id);
check($info()['total_minor']===1061 && $info()['status']==='Pending','Round tax up once at half a cent');
denied(fn()=>Billing::post(1,$id,['currency'=>'EUR']+entry('payment','1')),409,'Refuse wrong currency');
$payment=entry('payment','5.50');
$paid=Billing::post(1,$id,$payment);
denied(fn()=>Billing::post(1,$id,$payment),409,'Prevent duplicate receipt');
denied(fn()=>Billing::post(1,$id,entry('credit','5.12')),409,'Prevent excess credit');
denied(fn()=>Billing::post(1,$id,entry('cancel')),409,'Prevent paid cancellation');
check($info()['balance_minor']===511 && $info()['status']==='Partially paid','Recognize partial payment');
Billing::post(1,$id,entry('payment','5.11'));
check($info()['status']==='Paid','Mark fully paid');
Billing::post(1,$id,entry('refund','2.10',$paid));
check($info()['balance_minor']===210,'Refund reopens balance');
denied(fn()=>Billing::post(1,$id,entry('refund','3.41',$paid)),409,'Cap cumulative refunds per payment');
Billing::post(1,$id,entry('expense','8.00'));
check($info()['balance_minor']===210,'Private expense does not change client balance');
denied(fn()=>Billing::post(1,$id,entry('reminder'),fn()=>false),503,'Report reminder failure');
Billing::post(1,$id,entry('reminder'),fn($email,$num,$due,$amount)=>$email==='buyer@example.invalid' && $amount==='USD 2.10');
denied(fn()=>Billing::post(1,$id,entry('reminder'),fn()=>true),429,'Throttle submitted reminders');
$credit=Billing::post(1,$id,entry('credit','2.10'));
check($info()['status']==='Settled with credit' && $info()['paid_minor']===851,'Separate credits and cash');
$eur=Billing::issue(1,['currency'=>'EUR','due_date'=>'2000-01-01']+$draft+requestKey());
check(BillingBook::invoice(1,$eur)['status']==='Overdue','Derive overdue status');
db()->beginTransaction();
$event=Billing::provider($eur,'payment',600,'EUR','provider:1');
Billing::provider($eur,'refund',100,'EUR','provider:2',$event);
denied(fn()=>Billing::provider($eur,'refund',100,'EUR','provider:2',$event),409,'Reject repeated provider reference');
db()->commit();
denied(fn()=>Billing::post(1,$eur,['currency'=>'EUR']+entry('refund','1',$event)),409,'Keep manual and provider refunds separate');
$statement=BillingBook::browse(1,1,true);
check($statement['totals']===[['currency'=>'EUR','due'=>'5.61','received'=>'5.00'],['currency'=>'USD','due'=>'0.00','received'=>'8.51']],'Balance refunds and currencies separately');
foreach ([[$info(),0],[$info(),$paid],[$statement,0]] as [$doc,$receipt]) {
    check(str_starts_with(BillingPdf::render($doc,$receipt),'%PDF-'),'Render branded invoice, receipt or statement');
}
denied(fn()=>BillingPdf::render($info(),$credit),404,'Never issue payment receipts for credits');
$cancel=Billing::issue(1,$draft+requestKey());
Billing::post(1,$cancel,entry('cancel'));
denied(fn()=>Billing::post(1,$cancel,entry('payment','1')),409,'Cancelled invoices remain closed');
check(BillingBook::invoice(1,$cancel)['balance_minor']===0,'Exclude cancelled balance');
$project=db()->insert('agency_projects',['client_id'=>1,'project_code'=>'TEST','title'=>'Store','currency'=>'USD']);
$m=db()->insert('agency_project_milestones',['agency_project_id'=>$project,'title'=>'Design','amount'=>'10.10']);
$stage=['project_id'=>$project,'milestone_id'=>$m]+$draft;
denied(fn()=>Billing::issue(2,$stage+requestKey()),404,'Project must belong to client');
denied(fn()=>Billing::issue(1,['amount'=>'1.00']+$stage+requestKey()),409,'Reject stale milestone amount');
Billing::issue(1,$stage+requestKey());
denied(fn()=>Billing::issue(1,$stage+requestKey()),409,'Bill a milestone once');
$v=Proposal::save(1,['scope'=>'Homepage','lines'=>[['description'=>'Brand','qty'=>1,'price'=>'20.50']]]+$draft);
$from=['version_id'=>$v]+$draft;
denied(fn()=>Billing::issue(1,$from+requestKey()),409,'Require accepted proposal');
$token=ProposalReview::manage(1,$v,'issue',0,1)['token'];
$deliver=function($email,$otp)use(&$code){$code=$otp;return true;};
ProposalReview::respond('code',compact('token'),$deliver);
$verified=ProposalReview::respond('verify',compact('token','code'),$deliver);
ProposalReview::respond('decide',['token'=>$token,'version'=>$v,'proof'=>$verified['proof'],'decision'=>'accepted',
    'name'=>'Client','confirmed'=>true],$deliver);
$issued=Billing::issue(1,$from+requestKey());
check(BillingBook::invoice(1,$issued)['total_minor']===2153,'Use approved amount and tax even if request differs');
denied(fn()=>Billing::issue(1,$from+requestKey()),409,'Block duplicate conversion');
