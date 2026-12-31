<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Controllers\Admin\ChatController;
use App\Helpers\{DeskAccess, MessageChannel, ReplyDraft, SmsHelper, WhatsAppHelper};
use App\Models\{ChatSession,SmsMessage,RecordInbox,InboxWork,InboxDispatch,WhatsAppEvents};
use Core\{Request,Response};

final class DeskInboxController
{
    private function visible(string $channel): bool
    {
        if (isset(RecordInbox::MODULES[$channel])) return DeskAccess::can(RecordInbox::MODULES[$channel].'.view');
        return in_array($channel,['chat','sms','whatsapp'],true) && DeskAccess::can($channel.'.view');
    }

    private function denied(): Response
    {
        return Response::json(['error'=>'This conversation or action is unavailable.'],403);
    }

    private function chatScope(): string
    {
        return match(DeskAccess::scope('chat')) {
            'all'=>'1=1',
            'assigned'=>'s.owner_id='.(int)auth_id(),
            default=>'1=0',
        };
    }

    private function agents(): array
    {
        $rows = db()->fetchAll("SELECT u.id,u.name,u.role,r.permissions FROM users u LEFT JOIN roles r ON r.slug=u.role
            WHERE u.status='active' ORDER BY u.name");
        $agents = [];
        foreach ($rows as $row) {
            $access = DeskAccess::grants($row['role'],$row['permissions']);
            if (in_array('chat.send',$access['permissions'],true)) $agents[]=['id'=>(int)$row['id'],'name'=>$row['name']];
        }
        return $agents;
    }

    public function work(Request $request,string $channel): Response
    {
        try {
            $change=$request->getMethod()==='POST'?$request->all():null;
            $data=InboxWork::detail($channel,(string)$request->input('thread'),$change);
            return Response::json($data,200,['Cache-Control'=>'private, no-store']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }

    public function threads(Request $request,string $channel): Response
    {
        if (!$this->visible($channel)) return $this->denied();
        $page = max(1,min(100000,(int)$request->get('page',1)));
        $offset = ($page-1)*25;
        $term = trim(mb_substr((string)$request->get('q',''),0,90));
        $params = [];
        InboxWork::ensure();
        $archive=$request->get('archive')==='1';
        $search=$archive?' WHERE archived IS NOT NULL AND archived>=stamp':' WHERE (archived IS NULL OR archived<stamp)';
        if ($term!=='') {
            $pattern = '%'.addcslashes($term,'\\%_').'%';
            $search .= ' AND (title LIKE ? OR preview LIKE ? OR tags LIKE ?)';
            $params = [$pattern,$pattern,$pattern];
        }
        if (isset(RecordInbox::MODULES[$channel])) {
            $query=RecordInbox::query($channel);
            $order='stamp DESC,thread';
        } elseif ($channel==='chat') {
            ChatSession::ensure();
            $status = $request->get('view')==='closed'?"s.status='closed'":"s.status<>'closed'";
            $scope = $this->chatScope();
            $query = "SELECT CAST(s.id AS CHAR) thread, CONCAT(s.visitor_name,' #',s.id) title,
                (SELECT LEFT(m.message,120) FROM chat_messages m WHERE m.session_id=s.id ORDER BY m.id DESC LIMIT 1) preview,
                (SELECT COUNT(*) FROM chat_messages m WHERE m.session_id=s.id AND m.sender_type='visitor' AND m.is_read=0) unread,
                s.last_active_at stamp,s.status,s.owner_id,s.is_human_handoff,s.waiting_since
                FROM chat_sessions s WHERE $scope AND $status AND EXISTS(SELECT 1 FROM chat_messages m WHERE m.session_id=s.id)";
            $order = '(status=\'handoff\' AND owner_id IS NULL) DESC, waiting_since, stamp DESC, thread DESC';
        } else {
            $whatsapp = $channel==='whatsapp';
            $table = $whatsapp?'whatsapp_messages':'sms_messages';
            $number = $whatsapp?"CASE WHEN direction='inbound' THEN from_number ELSE to_number END":'phone_number';
            $contact = "TRIM(LEADING '+' FROM $number)";
            $query = "SELECT $contact thread, CONCAT('+',$contact) title, LEFT(message,120) preview,
                status,created_at stamp,0 unread FROM $table WHERE id IN (SELECT MAX(id) FROM $table GROUP BY $contact)";
            $order = 'stamp DESC,thread';
        }
        $query="SELECT h.*,w.priority,w.tags,w.archived,w.flag,w.read_at FROM ($query) h
            LEFT JOIN inbox_work w ON w.channel=? AND BINARY w.thread=h.thread";
        $threads = db()->fetchAll("SELECT * FROM ($query) history $search ORDER BY $order LIMIT 26 OFFSET $offset",[$channel,...$params]);
        $more = count($threads)>25;
        if ($more) array_pop($threads);
        foreach ($threads as &$item) {
            if ($item['flag'] || ($channel!=='chat' && ($item['read_at']??'')<$item['stamp'])) $item['unread']=max(1,$item['unread']);
            $item['label'] = $channel==='chat' ? ChatSession::state($item)['status'] : MessageChannel::label($item['status']);
            unset($item['status'],$item['is_human_handoff'],$item['owner_id']);
        }
        $ready = isset(RecordInbox::MODULES[$channel]) ? RecordInbox::ready($channel) : $channel==='chat' || MessageChannel::ready($channel);
        $templates=$channel==='whatsapp'?WhatsAppEvents::templates():[];
        return Response::json(compact('threads','more','ready','templates'));
    }

    public function messages(Request $request,string $channel): Response
    {
        if (!$this->visible($channel)) return $this->denied();
        $thread=(string)$request->get('thread','');
        $before=(int)$request->get('before',0);
        if (isset(RecordInbox::MODULES[$channel])) {
            try { return Response::json(RecordInbox::feed($channel,(int)$thread,$before)); }
            catch (\DomainException) { return $this->denied(); }
        }
        $meta = [];
        if ($channel==='chat') {
            ChatSession::ensure();
            $scope=$this->chatScope();
            $row=db()->fetchOne("SELECT s.id,s.visitor_name,s.status,s.owner_id,s.is_human_handoff,s.rating,u.name AS owner
                FROM chat_sessions s LEFT JOIN users u ON u.id=s.owner_id WHERE s.id=? AND $scope",[(int)$thread]);
            if (!$row) return $this->denied();
            $state=ChatSession::state($row)['status'];
            $meta=['title'=>$row['visitor_name'].' #'.$row['id'],'owner'=>$row['owner'],'ownerId'=>(int)$row['owner_id'],
                'rating'=>$row['rating'],'state'=>$state,'ai'=>ReplyDraft::enabled()];
            if (!$row['owner_id'] && $state!=='closed' && DeskAccess::can('chat.assign')) $meta['agents']=$this->agents();
            $sql="SELECT m.id,m.sender_type AS sender,m.sender_name AS label,m.message,m.created_at
                FROM chat_messages m JOIN chat_sessions s ON m.session_id=s.id WHERE m.session_id=? AND $scope";
            $params=[(int)$thread];
        } else {
            $phone=clean_phone_number($thread);
            if (!preg_match('/^[1-9]\d{6,14}$/D',$phone)) return Response::json(['error'=>'Use an international phone number.'],422);
            $meta=['title'=>'+'.$phone,'blocked'=>$channel==='sms' && SmsMessage::blocked('+'.$phone)];
            $params=[$phone,'+'.$phone];
            $table=$channel==='whatsapp'?'whatsapp_messages':'sms_messages';
            $where='phone_number IN (?,?)';
            if ($channel==='whatsapp') {
                $meta=WhatsAppEvents::policy($phone)+$meta;
                $where="((direction='inbound' AND from_number IN (?,?)) OR (direction='outbound' AND to_number IN (?,?)))";
                $params=[...$params,...$params];
            }
            $sql="SELECT m.id,IF(direction='outbound','admin','visitor') sender,status,message,created_at FROM $table m WHERE $where";
        }
        if ($before>0) {
            $sql.=' AND m.id<?';
            $params[]=$before;
        }
        $messages=db()->fetchAll($sql.' ORDER BY m.id DESC LIMIT 51',$params);
        $more=count($messages)>50;
        if ($more) array_pop($messages);
        if ($channel!=='chat') {
            foreach ($messages as &$message) $message['label']=MessageChannel::label($message['status']);
        }
        return Response::json(['messages'=>array_reverse($messages),'meta'=>$meta,'more'=>$more]);
    }

    public function action(Request $request): Response
    {
        if (!$this->visible('chat')) return $this->denied();
        $action=(string)$request->input('action');
        $id=(int)$request->input('session_id');
        $required=match($action) {
            'claim','release','assign'=>'chat.assign',
            'draft'=>'chat.send',
            'close'=>'chat.edit',
            'read'=>'chat.view',
            default=>'',
        };
        if (!DeskAccess::can($required)) return $this->denied();
        $session=ChatSession::findById($id);
        if (!$session || (DeskAccess::scope('chat')!=='all' && (int)$session['owner_id']!==auth_id())) return $this->denied();
        if ($action==='draft') return (new ChatController())->draft($request);
        if ($action==='read') {
            db()->query("UPDATE chat_messages m JOIN chat_sessions s ON s.id=m.session_id SET m.is_read=1
                WHERE m.session_id=? AND s.owner_id=? AND m.sender_type='visitor' AND m.id<=? AND m.is_read=0",
                [$id,auth_id(),(int)$request->input('last_id')]);
            return Response::json(['success'=>true]);
        }
        if ($action==='assign') {
            $owner=(int)$request->input('owner');
            if (DeskAccess::scope('chat')!=='all' || !in_array($owner,array_column($this->agents(),'id'),true)) return $this->denied();
            $updated=db()->query("UPDATE chat_sessions SET owner_id=?,status='handoff',is_human_handoff=1,waiting_since=NULL
                WHERE id=? AND status<>'closed' AND owner_id IS NULL",[$owner,$id])->rowCount();
            if (!$updated) return Response::json(['error'=>'Conversation already assigned or resolved.'],409);
            audit_log('chat_assigned','chat',$id,['owner'=>$owner]);
            return Response::json(['success'=>true]);
        }
        return (new ChatController())->action($request);
    }

    public function send(Request $request,string $channel): Response
    {
        if (isset(RecordInbox::MODULES[$channel])) {
            $permission=RecordInbox::MODULES[$channel].($channel==='portal'?'.edit':'.send');
            if (!$this->visible($channel) || !DeskAccess::can($permission)) return $this->denied();
            try {
                if ($channel==='email') {
                    $id=(int)$request->input('session_id');
                    $text=trim((string)$request->input('message'));
                    $to=RecordInbox::record('email',$id)['contact'];
                    if (!$text || mb_strlen($text)>3000 || !RecordInbox::ready('email') || !filter_var($to,FILTER_VALIDATE_EMAIL)) {
                        throw new \DomainException('Check message, SMTP setup and recipient.');
                    }
                    InboxDispatch::run('email',$to,$text,(string)$request->input('request_id'),static function() use($id,$text,$to) {
                        RecordInbox::send('email',$id,$text,null,$to);
                        return ['success'=>true];
                    });
                    return Response::json(['success'=>true]);
                }
                RecordInbox::send($channel,(int)$request->input('session_id'),trim((string)$request->input('message')),$request->file('upload'));
                return Response::json(['success'=>true]);
            } catch (\DomainException $e) {
                return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
            }
        }
        if (!$this->visible($channel) || !DeskAccess::can($channel.'.send')) return $this->denied();
        if ($channel==='chat') return (new ChatController())->reply($request);
        $to=clean_phone_number((string)$request->input('phone'));
        $text=trim((string)$request->input('message'));
        $template=$channel==='whatsapp'?(string)$request->input('template',''):'';
        if ($channel==='whatsapp' && preg_match('/^[1-9]\d{6,14}$/D',$to)) {
            $policy=WhatsAppEvents::policy($to);
            if ($policy['blocked']) return Response::json(['error'=>'Recipient opted out.'],409);
            if ($template!=='' || !$policy['windowOpen']) {
                if (!in_array($template,WhatsAppEvents::templates(),true)) return Response::json(['error'=>'Choose an approved Meta template.'],409);
                $text='[Template] '.$template;
            }
        }
        if (!preg_match('/^[1-9]\d{6,14}$/D',$to) || $text==='' || mb_strlen($text)>($channel==='sms'?1600:4096)) {
            return Response::json(['error'=>'Check the phone number and message length.'],422);
        }
        if (!MessageChannel::ready($channel)) return Response::json(['error'=>'Complete sender setup first.'],409);
        if ($channel==='sms' && SmsMessage::blocked('+'.$to)) return Response::json(['error'=>'Recipient opted out.'],409);
        try {
            InboxDispatch::run($channel,$to,$text,(string)$request->input('request_id'),
                static fn()=>$channel==='sms' ? (new SmsHelper())->sendSms('+'.$to,$text) : (new WhatsAppHelper())->sendMessage($to,$text,$template));
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
        return Response::json(['success'=>true]);
    }
}
