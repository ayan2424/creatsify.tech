<?php
declare(strict_types=1);
use App\Helpers\DeskAccess;
use App\Helpers\DeskMfa;
use App\Models\User;
require __DIR__.'/bootstrap.php';
require 'app/Helpers/DeskAccess.php';
require 'app/Helpers/DeskMfa.php';
require 'app/Models/User.php';
require 'app/Models/DeskSession.php';

$editor = DeskAccess::grants('editor','["*"]');
check(in_array('posts.edit',$editor['permissions'],true) && !isset($editor['scopes']['inquiries']),'Editor can edit articles but cannot read leads');
$admin = DeskAccess::grants('admin',null);
check(!array_intersect(array_keys($admin['scopes']),DeskAccess::RESTRICTED),'Admin cannot manage owner settings');
$custom = DeskAccess::grants('custom_role',json_encode([
    'permissions'=>['clients.view','roles.view','tickets.delete','clients.export','*','users.view','analytics.view'],
    'scopes'=>['clients'=>'assigned','tickets'=>'all','users'=>'all','roles'=>'all','analytics'=>'assigned'],
]));
check($custom===['permissions'=>['clients.view','clients.export'],'scopes'=>['clients'=>'assigned']],'Limit custom grants to supported actions and scope');
check(DeskAccess::grants('custom_role','{')['permissions']===[],'Malformed roles have no grants');
check(DeskMfa::base32('12345678901234567890')==='GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ','Manual authenticator setup encoding');
check(DeskMfa::step('12345678901234567890','287082',59)===1 && DeskMfa::step('12345678901234567890','287082',240)===null,'RFC 6238 abbreviated six-digit vector and expiry');
$pw = bin2hex(random_bytes(20));
$hash = User::hashPassword($pw);
check(User::verifyPassword($pw,$hash) && !User::needsRehash($hash),'Current password hashing policy verifies');
$older = password_hash($pw,PASSWORD_BCRYPT,['cost'=>5]);
check(User::verifyPassword($pw,$older) && User::needsRehash($older),'Older passwords upgrade after verification');
check(!User::validNewPassword('Admin123') && !User::validNewPassword(str_repeat('a',73)),'Reject weak and oversized credentials');
db()->query('CREATE TEMPORARY TABLE desk_mfa (user_id INT PRIMARY KEY,recovery TEXT)');
$code = bin2hex(random_bytes(10));
db()->insert('desk_mfa',['user_id'=>123,'recovery'=>json_encode([hash('sha256',$code)])]);
$consume = fn()=>DeskMfa::consume(db()->fetchOne('SELECT * FROM desk_mfa WHERE user_id=123'),$code);
check($consume() && !$consume(),'Recovery code works only once');
