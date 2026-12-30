<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Helpers\ChatGuide;
use App\Helpers\NotificationDispatcher;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use Core\Request;
use Core\Response;

final class ChatController
{
    private function token(Request $request): string
    {
        $token = (string)($request->getHeader('X-Chat-Token') ?? $request->input('token',''));
        return preg_match('/^cs_[A-Za-z0-9_-]{14,61}$/D',$token) ? $token : '';
    }

    public function send(Request $request): Response
    {
        $token = $this->token($request);
        $message = trim((string)$request->input('message',''));
        $key = $request->input('request_id');
        if (!$token || $message==='' || mb_strlen($message)>1000 ||
            ($key!==null && !preg_match('/^[a-z0-9-]{16,64}$/iD',(string)$key))) {
            return Response::json(['success'=>false,'error'=>'Please send a message of up to 1,000 characters.'],422);
        }
        $history = array_filter(session()->get('chat_times',[]),fn($ts)=>time()-$ts<60);
        if (count($history)>=10) return Response::json(['success'=>false,'error'=>'Please wait a minute before sending again.'],429);
        session()->set('chat_times',[...$history,time()]);
        $human = ChatGuide::wantsPerson($message);
        $answer = $human ? 'Your request is in the team queue. Feel free to add details here.' : ChatGuide::answer($message);
        try {
            [$id,$notify] = ChatSession::receive($token,$message,$key,$human,$answer);
        } catch (\DomainException $e) {
            return $this->messages($request,409);
        }
        \App\Models\Traffic::record('chat');
        if ($notify) {
            \App\Models\Traffic::record('handoff');
            try {
                (new NotificationDispatcher())->dispatchChatHandoff(ChatSession::findById($id),$message);
            } catch (\Throwable) {
                error_log('Could not notify chat team');
            }
        }
        return $this->messages($request);
    }

    public function messages(Request $request, int $code=200): Response
    {
        $token = $this->token($request);
        if (!$token) return Response::json(['success'=>false],422);
        ChatSession::ensure();
        $row = db()->fetchOne('SELECT id,status,is_human_handoff,owner_id,rating FROM chat_sessions WHERE session_token=?',[$token]);
        $last = max(0,(int)$request->get('last_id',0));
        $messages = [];
        if ($row) {
            $messages = $last ? db()->fetchAll('SELECT * FROM chat_messages WHERE session_id=? AND id>? ORDER BY id LIMIT 100',[$row['id'],$last])
                              : ChatMessage::forSession((int)$row['id'],100);
        }
        $public = array_flip(['id','sender_type','message','created_at']);
        return Response::json(ChatSession::state($row)+[
            'success'=>$code===200,
            'messages'=>array_map(fn($m)=>array_intersect_key($m,$public),$messages),
        ],$code,['Cache-Control'=>'private, no-store']);
    }

    public function rate(Request $request): Response
    {
        $token = $this->token($request);
        $ok = $token && ChatSession::rate($token,(int)$request->input('rating',0));
        return Response::json(['success'=>$ok],$ok?200:409);
    }
}
