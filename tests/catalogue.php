<?php
declare(strict_types=1);
use App\Models\Project;
use App\Helpers\{ChatGuide,CmsDocument};
require __DIR__.'/bootstrap.php';
require 'app/Models/Project.php';
require 'app/Helpers/ChatGuide.php';
require 'app/Helpers/CmsDocument.php';

$ddl = db()->fetchOne("SHOW CREATE TABLE projects")['Create Table'];
db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
Project::ensureColumnsExist();
$row = CmsDocument::validate('projects', [
    'title'=>'Cheetah Lite', 'is_software'=>1, 'status'=>'For sale', 'price'=>'PKR 25,000',
    'promo_price'=>'PKR 20,000', 'promo_until_utc'=>'2020-02-01 00:00',
]);
$id = Project::create($row);
$row = Project::findById($id);
check(Project::offer($row,1580515199)['price']==='PKR 20,000','Show promotion up to the expiry second');
check(Project::offer($row,1580515200)['price']==='PKR 25,000','Resume regular currency label at UTC expiry');
$snapshot = Project::offer($row);
Project::update($id,['price'=>'€60']);
check(str_contains(ChatGuide::answer('Cheetah Lite price?'),'€60'),'Fluffy reads the changed catalogue price');
check($snapshot['price']==='PKR 25,000' && count(Project::all())===1,'Leave historical snapshots alone and never seed on read');
Project::update($id,['status'=>'Unavailable']);
check(Project::offer(Project::findById($id))['price']===null,'Do not quote unavailable licenses');
try {
    CmsDocument::validate('projects',['title'=>'Example','promo_price'=>'$9']);
    throw new RuntimeException('Missing expiry accepted');
} catch (InvalidArgumentException) {
    check(true,'Reject incomplete promotions');
}
