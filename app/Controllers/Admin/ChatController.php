<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Helpers\ReplyDraft;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use Core\Request;
use Core\Response;

final class ChatController
{
    public function index(Request $request): Response
    {
        $closed = $request->get('view')==='closed';
        $sessions = ChatSession::allActiveWithUnread($closed);
        $id = (int)$request->get('session_id',$sessions[0]['id'] ?? 0);
        $active = $id ? ChatSession::findById($id) : null;
        $messages = $active ? ChatMessage::forSession($id,100) : [];
        $ai = ReplyDraft::enabled();
        return view('admin/chat/index',compact('closed','sessions','active','messages','ai')+['meta_title'=>'Live chat']);
    }

    public function action(Request $request): Response
    {
        $action = (string)$request->input('action');
        if (!in_array($action,['release','claim','close'],true)) return Response::json(['success'=>false],422);
        return $this->change($request,$action);
    }

    public function reply(Request $request): Response
    {
        return $this->change($request,'reply');
    }

    private function change(Request $request, string $action, ?int $id=null): Response
    {
        $text = trim((string)$request->input('message',''));
        $key = (string)$request->input('request_id','');
        if ($action==='reply' && ($text==='' || mb_strlen($text)>2000 || !preg_match('/^[a-z0-9-]{16,64}$/iD',$key))) {
            return Response::json(['success'=>false,'error'=>'Enter a reply of up to 2,000 characters.'],422);
        }
        try {
            ChatSession::operate($id ?? (int)$request->input('session_id'),auth(),$action,$text,$key);
            return Response::json(['success'=>true]);
        } catch (\DomainException $e) {
            return Response::json(['success'=>false,'error'=>$e->getMessage()],409);
        }
    }

    public function close(Request $request,string $id): Response
    {
        return $this->change($request,'close',(int)$id);
    }

    public function fetchMessages(Request $request): Response
    {
        $id = (int)$request->get('session_id',0);
        $row = ChatSession::findById($id);
        if (!$row) return Response::json(['success'=>false],404);
        $messages = db()->fetchAll("SELECT id,sender_type,sender_name,message,created_at FROM chat_messages
            WHERE session_id=? AND id>? ORDER BY id LIMIT 100",[$id,(int)$request->get('last_id',0)]);
        if ((int)$row['owner_id']===auth_id() && $messages) {
            db()->query("UPDATE chat_messages SET is_read=1 WHERE session_id=? AND id<=? AND sender_type='visitor' AND is_read=0",
                [$id,end($messages)['id']]);
        }
        return Response::json(['success'=>true,'messages'=>$messages,'owner'=>(int)$row['owner_id'],'status'=>$row['status']],
            200,['Cache-Control'=>'private, no-store']);
    }

    public function draft(Request $request): Response
    {
        $id = (int)$request->input('session_id');
        $last = (int)$request->input('last_id');
        $current = static fn()=>db()->fetchOne("SELECT m.message FROM chat_sessions s JOIN chat_messages m ON m.session_id=s.id
            WHERE s.id=? AND s.owner_id=? AND s.status='handoff' AND m.sender_type='visitor'
            AND (SELECT MAX(id) FROM chat_messages WHERE session_id=s.id)=? ORDER BY m.id DESC LIMIT 1",[$id,auth_id(),$last]);
        $question = $current();
        $conflict = ['success'=>false,'error'=>'Conversation changed. Check the latest messages.'];
        if (!$question) return Response::json($conflict,409);
        $rewrite = $request->input('rewrite')===true && ReplyDraft::enabled();
        if ($rewrite) {
            if (time()-session()->get('last_rewrite',0)<10) {
                return Response::json(['success'=>false,'error'=>'Wait ten seconds between AI drafts.'],429);
            }
            session()->set('last_rewrite',time());
        }
        $draft = ReplyDraft::suggest($question['message'],$rewrite);
        if (!$current()) return Response::json($conflict,409);
        return Response::json(['success'=>true]+$draft,200,['Cache-Control'=>'private, no-store']);
    }
}
