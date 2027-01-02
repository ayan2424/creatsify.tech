<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Controllers\Api\DeskCmsController;
use App\Models\SiteNotice;
require 'core/Request.php';
require 'core/Response.php';
function auth() {return ['role'=>$GLOBALS['role']];}
function has_role(string $role) {return auth()['role']===$role;}
function audit_log(...$args) {}
db()->query("CREATE TEMPORARY TABLE site_notice (id INT PRIMARY KEY, version INT DEFAULT 0, mode VARCHAR(20), message VARCHAR(180), starts BIGINT, expires BIGINT)");
$controller=new DeskCmsController();
function sendNotice(string $actor,int $version,array $notice): int {
    global $controller,$role;
    $role=$actor;
    $_POST=compact('notice','version')+['action'=>'notice'];
    return $controller->write(new Core\Request(),'sections')->getStatusCode();
}
$now=time();
$notice=['mode'=>'announcement','message'=>'Sample notice','starts'=>$now+50,'expires'=>$now+90];
check(sendNotice('',0,$notice)===403,'Guest blocked');
check(sendNotice('editor',0,$notice)===200,'Publisher can schedule');
check(SiteNotice::visible($now)===null && SiteNotice::visible($now+50)['message']==='Sample notice','No exposure before publication');
check(SiteNotice::visible($now+90)===null,'Expires at boundary');
check(sendNotice('editor',0,$notice)===409,'Stale save rejected');
$notice['mode']='maintenance';
check(sendNotice('editor',1,$notice)===403,'Only Super Admin can start maintenance');
check(sendNotice('super_admin',1,['expires'=>$now+90000]+$notice)===422,'Long outage blocked');
check(sendNotice('super_admin',1,$notice)===200,'Owner schedules maintenance');
check(sendNotice('editor',2,['mode'=>'off'])===403,'Owner schedule protected');
check(sendNotice('super_admin',2,['mode'=>'off'])===200 && SiteNotice::visible($now+60)===null,'Immediate reversal');
