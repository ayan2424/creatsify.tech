<?php
declare(strict_types=1);
use App\Controllers\Api\DeskInboxController;
use App\Models\ChatSession;
use Core\Request;

require __DIR__.'/bootstrap.php';
foreach (['core/Request','core/Response','app/Helpers/DeskAccess','app/Models/Role','app/Models/ChatMessage',
    'app/Models/ChatSession','app/Controllers/Admin/ChatController','app/Controllers/Api/DeskInboxController'] as $file) {
    require "$file.php";
}
function auth_id(): int { return 54; }
function auth(): array {return ['id'=>54,'name'=>'Support agent','role'=>'inbox_test'];}
foreach (['chat_sessions','chat_messages','users','roles'] as $table) {
    $ddl=db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE',$ddl));
}
db()->insert('roles',['slug'=>'inbox_test','name'=>'Test agent','permissions'=>json_encode([
    'permissions'=>['chat.view','chat.send'],'scopes'=>['chat'=>'assigned'],
])]);
[$own]=ChatSession::receive('one','Hello','first',true,'Please wait.');
[$other]=ChatSession::receive('two','Hello','second',true,'Please wait.');
ChatSession::operate($own,auth(),'claim');
ChatSession::operate($other,['id'=>55,'role'=>'admin'],'claim');
$desk=new DeskInboxController();
$data=$desk->threads(new Request(),'chat')->getContent();
check(count(json_decode($data,true)['threads'])===1 && !str_contains($data,'session_token'),'Only assigned chat threads returned without visitor tokens');
$_GET=['thread'=>$other];
check($desk->messages(new Request(),'chat')->getStatusCode()===403,'Deny transcript for a different agent');
$_POST=['session_id'=>$other,'message'=>'Test','request_id'=>'1234567890abcdef'];
check($desk->send(new Request(),'chat')->getStatusCode()===409,'Prevent cross-agent reply');
$_POST['session_id']=$own;
check($desk->send(new Request(),'chat')->getStatusCode()===200,'Authorized agent can reply');
$_POST['action']='close';
check($desk->action(new Request())->getStatusCode()===403,'Resolution requires edit permission');
check($desk->threads(new Request(),'sms')->getStatusCode()===403,'Chat access grants no SMS access');
