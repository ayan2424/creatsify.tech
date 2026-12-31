<?php
declare(strict_types=1);
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Helpers\ChatGuide;
use App\Helpers\ReplyDraft;
require __DIR__.'/bootstrap.php';
foreach (['Models/ChatSession','Models/ChatMessage','Helpers/ReplyDraft','Helpers/ChatGuide'] as $file) require "app/$file.php";
foreach (['chat_sessions','chat_messages','services'] as $table) {
    $ddl = db()->fetchOne("SHOW CREATE TABLE $table")['Create Table'];
    db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
[$id,$notify] = ChatSession::receive('sample','Talk to a human','abc',true,'Waiting');
check($notify && !ChatSession::receive('sample','Talk to a human','abc',true,'Waiting')[1],'Notify once on visitor retry');
$alice = ['id'=>31,'name'=>'Alice','role'=>'admin'];
$bob = ['id'=>32,'name'=>'Bob','role'=>'admin'];
ChatSession::operate($id,$alice,'claim');
foreach (['claim','reply','release','close'] as $action) {
    try {
        ChatSession::operate($id,$bob,$action,'second');
        throw new RuntimeException('Owner conflict');
    } catch (DomainException) { check(true,"Reject competing $action"); }
}
ChatSession::receive('sample','Hi','def',false,'Should not send');
foreach ([1,2] as $retry) ChatSession::operate($id,$alice,'reply','Welcome','retry');
check(count(ChatMessage::forSession($id))===4,'No bot after takeover or duplicate agent reply');
check(ChatMessage::forSession($id,1)[0]['message']==='Welcome','Newest messages survive pagination');
ChatSession::operate($id,$alice,'release');
ChatSession::operate($id,$bob,'claim');
check(!ChatSession::rate('sample',4),'No early ratings');
ChatSession::operate($id,$bob,'close');
check(!ChatSession::rate('wrong',5) && ChatSession::rate('sample',4) && !ChatSession::rate('sample',2),'One private rating per resolved conversation');
try {
    ChatSession::receive('sample','Late','late',false,'Late');
    throw new RuntimeException('Should stay closed');
} catch (DomainException) { check(true,'Resolved transcript stays closed'); }
db()->insert('services',['title'=>'Websites','slug'=>'custom-web-development','short_description'=>'Published copy','is_active'=>1]);
$draft = ReplyDraft::suggest('I need a website, name@example.invalid',false);
check(str_contains($draft['text'],'Published copy') && !str_contains($draft['text'],'example.invalid'),'Local draft uses published copy only');
check(str_contains(ChatGuide::answer('How do I get support?'),'/support'),'Route support without requesting secrets');
check(str_contains(ChatGuide::answer('Can you guarantee a website timeline?'),'review'),'Do not invent a project deadline');
check(str_contains(ChatGuide::answer('I need holograms'),'/contact'),'Unknown service asks for scope');
$brief="Insaan se baat karni hai.\nWebsite for local shops\nPackage preference · Ask the team";
check(ChatGuide::wantsPerson($brief),'Roman Urdu handoff');
[$briefId,$alert]=ChatSession::receive('brief',$brief,'sample-request',true,'Queued');
check($alert && db()->fetchValue("SELECT message FROM chat_messages WHERE session_id=? AND sender_type='visitor'",[$briefId])===$brief,'Team receives the edited brief intact');
