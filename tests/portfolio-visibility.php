<?php
declare(strict_types=1);
use App\Models\Project;
require __DIR__.'/bootstrap.php';
require 'app/Models/Project.php';

$ddl = db()->fetchOne("SHOW CREATE TABLE projects")['Create Table'];
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
$ids = [];
foreach ([
    ['cheetah-enterprise', 0, 'For sale', 'unavailable'],
    ['cheetah-lite', 1, 'Delivered', 'inquiry'],
    ['cheezify', 0, 'For sale', 'direct'],
    ['restromaster-kds-interface', 1, 'Delivered', 'direct'],
    ['viddmate-video-suite', 1, 'For sale', 'direct'],
    ['unexpected', 1, 'For sale', 'direct'],
    ['client-case', 0, 'Delivered', 'inquiry'],
    ['draft-case', 0, 'draft', 'inquiry'],
] as [$slug,$software,$status,$mode]) {
    $ids[$slug] = Project::create(['title'=>$slug,'slug'=>$slug,'is_software'=>$software,'featured'=>1,
        'status'=>$status,'category'=>'web-dev','sale_mode'=>$mode,'price'=>'$15']);
}
check(count(Project::readyMadeProducts())===2 && Project::categoryCounts()['software']===2, 'Both current and legacy software markers are supported');
check(count(Project::portfolioWorks())===3 && count(Project::all())===3 && count(Project::getFeatured())===3
    && Project::findBySlug('client-case') && !Project::findBySlug('draft-case'), 'Keep unrelated work and hide drafts');
foreach (['cheezify','restromaster-kds-interface','viddmate-video-suite','unexpected'] as $slug) {
    $row = Project::findById($ids[$slug]);
    check($row && !Project::findBySlug($slug) && !Project::offer($row)['available'], "Keep history but reject new offers for $slug");
}
$public = Project::offer(Project::findBySlug('cheetah-enterprise'));
check($public['title']==='Cheetah' && !$public['available'] && !$public['price'] && !$public['gumroad_url'],'Visible unavailable products have no checkout');
Project::update($ids['cheetah-lite'],['sale_mode'=>'hidden']);
check(!Project::findBySlug('cheetah-lite') && count(Project::readyMadeProducts())===1,'CMS visibility still controls allowed editions');
