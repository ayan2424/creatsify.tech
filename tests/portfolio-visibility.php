<?php
declare(strict_types=1);
use App\Models\Project;
require __DIR__.'/bootstrap.php';
require 'app/Models/Project.php';

$ddl = db()->fetchOne("SHOW CREATE TABLE projects")['Create Table'];
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
foreach (['hidden','unavailable','inquiry'] as $mode) {
    Project::create(['title'=>'Project '.$mode, 'slug'=>$mode, 'is_software'=>1, 'status'=>'For sale',
        'category'=>'web-dev', 'sale_mode'=>$mode, 'price'=>'$15']);
}
check(!Project::findBySlug('hidden') && count(Project::readyMadeProducts())===2, 'Private work stays out of the store and direct links');
check(count(Project::portfolioWorks())===2 && count(Project::all())===2,'Hidden work stays out of listings');
$public=Project::offer(Project::findBySlug('unavailable'));
check(!$public['available'] && !$public['price'] && !$public['gumroad_url'],'Visible unavailable products have no checkout');
