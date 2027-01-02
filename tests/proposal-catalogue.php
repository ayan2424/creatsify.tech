<?php
declare(strict_types=1);
use App\Models\{Proposal,ProposalTemplate,ProposalCatalogue as Catalogue};

require __DIR__.'/bootstrap.php';
foreach (['app/Helpers/DeskAccess','app/Helpers/DeskRows','app/Models/Role','app/Models/Proposal','app/Models/ProposalReview','app/Models/ProposalTemplate','app/Models/Project','app/Models/ProposalCatalogue'] as $file) require "$file.php";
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
    db()->query("CREATE TEMPORARY TABLE cat_$t LIKE $t");
    db()->query("ALTER TABLE cat_$t RENAME TO $t");
}
db()->query("CREATE TEMPORARY TABLE service_packages(id INT PRIMARY KEY,title VARCHAR(100),price VARCHAR(60),billing_unit VARCHAR(40),is_active INT)");
db()->query("CREATE TEMPORARY TABLE projects(id INT PRIMARY KEY,title VARCHAR(100),price VARCHAR(60),slug VARCHAR(100),status VARCHAR(30),is_software INT,promo_price VARCHAR(60),promo_until_utc VARCHAR(30),sale_mode VARCHAR(30))");
db()->insert('crm_clients',['id'=>1,'name'=>'Studio','assigned_to'=>11,'email'=>'private@example.invalid']);
foreach (['$1,500.50','$500+','PKR 25000','£390','€99.90','POA','1,000','$1,20','$599','$99','$20'] as $i=>$price) {
    db()->insert('service_packages',['id'=>$i+1,'title'=>'Package '.($i+1),'price'=>$price,'billing_unit'=>$i===8?'+':'month','is_active'=>$i===9?0:1]);
}
foreach (['direct','unavailable','inquiry','direct'] as $i=>$mode) {
    db()->insert('projects',['id'=>$i+1,'title'=>'Product '.($i+1),'slug'=>[0=>'cheetah-enterprise',2=>'cheetah-lite'][$i]??'product-'.$i,'price'=>'$59','status'=>$i===3?'draft':'For sale','is_software'=>1,'sale_mode'=>$mode,
        'promo_price'=>'$49','promo_until_utc'=>$i===2?'2001-01-01 10:00':'2099-01-01 10:00']);
}
$role='editor';
denied(fn()=>Catalogue::browse('','USD',1),403,'Require proposal author access');
$role='super_admin';
$items=Catalogue::browse('','USD',1)['rows'];
check(array_column($items,'catalogue')===['package:1','package:11','software:1','software:3'],'Exclude unavailable, inactive, draft, malformed and non-fixed prices');
check($items[0]['price']===150050 && $items[0]['description']==='Package 1 / month','Keep grouping, decimals and billing units');
check($items[2]['price']===4900 && $items[3]['price']===5900,'Apply current and expired promotions consistently');
check(Catalogue::browse('','PKR',1)['rows'][0]['price']===2500000 && Catalogue::browse('','GBP',1)['rows'][0]['price']===39000
    && Catalogue::browse('','EUR',1)['rows'][0]['price']===9990,'Match currency without conversion');
check(count(Catalogue::browse('Cheetah','USD',1)['rows'])===2 && !Catalogue::browse('%','USD',1)['rows'],'Search literal published titles');
$package=['catalogue'=>'package:1','description'=>'Package 1 / month','price'=>'1500.50','qty'=>2];
$product=['catalogue'=>'software:1','description'=>'Cheetah / license','price'=>'49','qty'=>1];
$draft=['title'=>'Launch','scope'=>'Shop','currency'=>'USD','lines'=>[$package,$product]];
$id=Proposal::save(1,$draft);
$tpl=ProposalTemplate::save($draft);
check(Proposal::read(1,$id)['total']===305000 && ProposalTemplate::read($tpl)['lines'][0]['catalogue']==='package:1','Snapshot linked lines in quotes and templates');
denied(fn()=>Proposal::save(1,['currency'=>'EUR']+$draft),409,'Reject mixed currency lines');
foreach (['price'=>'0','description'=>'Another product','catalogue'=>'software:2'] as $field=>$value) {
    denied(fn()=>Proposal::save(1,['lines'=>[[$field=>$value]+$product]]+$draft),409,"Revalidate $field");
}
denied(fn()=>Proposal::save(1,['lines'=>[['catalogue'=>'other:1']+$package]]+$draft),0,'Reject unknown sources');
db()->query("UPDATE projects SET slug='retired' WHERE id=1");
denied(fn()=>Proposal::save(1,$draft),409,'Retired offer fails locked recheck even at unchanged price');
check(Proposal::read(1,$id)['total']===305000,'Historical quote survives removal');
db()->query("UPDATE projects SET slug='cheetah-enterprise' WHERE id=1");
db()->query("UPDATE projects SET promo_until_utc='2000-01-01 00:00' WHERE id=1");
denied(fn()=>Proposal::save(1,$draft),409,'Reject expired promotional price during save');
db()->query("UPDATE service_packages SET price='$120' WHERE id=1");
denied(fn()=>ProposalTemplate::save($draft+['base'=>$tpl]),409,'Reject stale price when revising template');
check(Proposal::read(1,$id)['total']===305000 && ProposalTemplate::read($tpl)['latest'],'Preserve saved amounts and current template after rejected edit');
foreach (range(20,31) as $n) db()->insert('service_packages',['id'=>$n,'title'=>"Plan $n",'price'=>'$1','billing_unit'=>'project','is_active'=>1]);
check(Catalogue::browse('','USD',1)['more'] && count(Catalogue::browse('','USD',2)['rows'])===8 && !Catalogue::browse('','USD',2)['more'],'Paginate across both offer sources');
