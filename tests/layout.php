<?php
declare(strict_types=1);
use App\Models\HomeLayout;
require __DIR__.'/bootstrap.php';
require 'app/Models/Section.php';
require 'app/Models/HomeLayout.php';
$ddl = db()->fetchOne("SHOW CREATE TABLE sections")['Create Table'];
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
db()->query("CREATE TEMPORARY TABLE homepage_revisions (id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(16), layout_json LONGTEXT)");
$initial = HomeLayout::current();
$input = array_column($initial, null, 'key');
$input['hero']['title'] = 'A new heading';
unset($input['reviews']['active']);
HomeLayout::save($input, false, 0);
check(HomeLayout::current() === $initial, 'Draft is private');
HomeLayout::save($input, true, 2);
check(HomeLayout::current()[0]['title'] === 'A new heading' && !HomeLayout::current()[7]['active'], 'Publish heading and hide section');
try {
    HomeLayout::save($input,true,2);
    throw new RuntimeException('Stale publish');
} catch (InvalidArgumentException) { check(true,'Reject stale changes'); }
$previous = json_decode(HomeLayout::history()[2]['layout_json'],true);
HomeLayout::save(array_column($previous,null,'key'),true,3);
check(HomeLayout::current() === $initial, 'Restore previous layout');
check(array_keys($input) === ['hero','marquee_tech','services','work','products','workflow','packages','reviews','plan','contact'], 'Default studio journey puts software immediately after work');
$due=time()+3600;
HomeLayout::save($input,false,4,$due);
check(!HomeLayout::publishDue($due-1) && HomeLayout::current()===$initial,'Scheduled revision stays private before its deadline');
check(HomeLayout::publishDue($due) && HomeLayout::current()[0]['title']==='A new heading','Worker publishes at deadline');
check(!HomeLayout::publishDue($due+1),'Worker cannot replay publication');
HomeLayout::save(array_column($initial,null,'key'),true,6);
check(HomeLayout::current()===$initial,'Roll back a scheduled release');
HomeLayout::save($input,false,7,$due);
HomeLayout::save($input,false,8);
check(!HomeLayout::publishDue($due) && HomeLayout::current()===$initial,'New draft cancels pending publication');
